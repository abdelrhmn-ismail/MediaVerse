<?php

declare(strict_types=1);

namespace Modules\Distribution\Services;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Modules\Articles\Models\Article;
use Modules\Articles\Repositories\Contracts\ArticleRepositoryInterface;
use Modules\Distribution\Channels\BlueskyPoster;
use Modules\Distribution\Channels\FacebookPoster;
use Modules\Distribution\Channels\PostResult;
use Modules\Distribution\Channels\SocialPost;
use Modules\Distribution\Channels\TelegramPoster;
use Modules\Distribution\Contracts\ChannelPoster;
use Modules\Distribution\Enums\Channel;
use Modules\Distribution\Enums\PostStatus;
use Modules\Distribution\Jobs\DistributeArticle;
use Modules\Distribution\Models\DistributionPost;
use Modules\Distribution\Repositories\Contracts\DistributionPostRepositoryInterface;
use Modules\Sites\Services\SiteSettingsService;
use Throwable;

/**
 * Posts the current site's new live articles to its channels: Telegram channel, Bluesky account,
 * Facebook page (all new articles, or only "Developing" ones), and web push for "Developing"
 * articles. Each article goes to each channel once (distribution_posts); sending is queued and a
 * failure is kept on the post ("Post again" in the admin), never thrown at the article's save.
 *
 * Settings are the site's "distribution" group (Settings › Distribution). The Bluesky app password
 * and the Facebook page token are stored encrypted there and never sent back to the form.
 */
class DistributionService
{
    /** Settings that hold passwords or tokens: encrypted, never shown, kept when left empty. */
    public const SECRETS = ['bluesky_password', 'facebook_token'];

    public const TEMPLATE = "{title}\n\n{excerpt}";

    public function __construct(
        protected DistributionPostRepositoryInterface $posts,
        protected ArticleRepositoryInterface $articles,
        protected SiteSettingsService $siteSettings,
        protected PushService $push,
    ) {
    }

    // ----- Settings -----

    /** @return array<string, mixed> the "distribution" settings, secrets decrypted ('' when unreadable) */
    public function settings(): array
    {
        $settings = (array) $this->siteSettings->get('distribution', []);

        foreach (self::SECRETS as $secret) {
            $settings[$secret] = $this->decrypt($settings[$secret] ?? null);
        }

        return $settings;
    }

    /** @return array<string, mixed> what the settings form shows: no secrets */
    public function formState(): array
    {
        $state = (array) $this->siteSettings->get('distribution', []);

        foreach (self::SECRETS as $secret) {
            $state[$secret] = null;
        }

        return $state;
    }

    public function hasSecret(string $name): bool
    {
        return filled($this->settings()[$name] ?? null);
    }

    /**
     * Saves the form. An empty password or token keeps the saved one; a new one is encrypted.
     *
     * @param  array<string, mixed>  $input
     */
    public function saveSettings(array $input): void
    {
        $stored = (array) $this->siteSettings->get('distribution', []);
        $values = array_replace($stored, $input);

        foreach (self::SECRETS as $secret) {
            $new = trim((string) ($input[$secret] ?? ''));
            $values[$secret] = $new === '' ? ($stored[$secret] ?? null) : Crypt::encryptString($new);
        }

        $values['telegram_channel'] = $this->cleanChannel($values['telegram_channel'] ?? null);
        $values['bluesky_handle'] = filled($values['bluesky_handle'] ?? null) ? ltrim(trim((string) $values['bluesky_handle']), '@') : null;

        $this->siteSettings->save(['distribution' => $values]);
    }

    /** A channel is switched on and has what it needs. */
    public function isReady(Channel $channel, ?array $settings = null): bool
    {
        $settings ??= $this->settings();

        if (! (bool) ($settings[$channel->value.'_enabled'] ?? false)) {
            return false;
        }

        return match ($channel) {
            Channel::Telegram => filled($settings['telegram_channel'] ?? null) && filled(config('newsroom.telegram.token')),
            Channel::Bluesky => filled($settings['bluesky_handle'] ?? null) && filled($settings['bluesky_password'] ?? null),
            Channel::Facebook => filled($settings['facebook_page_id'] ?? null) && filled($settings['facebook_token'] ?? null),
            Channel::Push => $this->push->hasKeys(),
        };
    }

    /**
     * Checks a channel's credentials without posting (Settings › Distribution › Check).
     *
     * @return string what was found (account, page or channel name; subscribers for web push)
     *
     * @throws Throwable when the channel refuses
     */
    public function check(Channel $channel): string
    {
        $settings = $this->settings();

        if ($channel === Channel::Push) {
            if (! $this->push->hasKeys()) {
                throw new \RuntimeException(__('distribution.check.push_no_keys'));
            }

            return trans_choice('distribution.check.push_ok', $this->push->count(), ['count' => $this->push->count()]);
        }

        try {
            return $this->poster($channel)->verify($settings);
        } catch (Throwable $e) {
            throw new \RuntimeException($this->clean($e->getMessage(), $settings), 0, $e);
        }
    }

    // ----- Posting -----

    /**
     * Called after every article save (listener). When the article has just gone live, or a live
     * article has just become "Developing", a pending post is made for each channel that wants it
     * and the sending is queued.
     */
    public function articleSaved(Article $article): void
    {
        if (! $article->isLive()) {
            return;
        }

        $wentLive = $article->wasRecentlyCreated || $article->wasChanged(['status', 'published_at']);
        $becameBreaking = $article->wasChanged('is_breaking') && $article->is_breaking;

        if (! $wentLive && ! $becameBreaking) {
            return;
        }

        // An old article published again (or imported) is not news any more.
        if ($article->published_at->lt(now()->subHours((int) config('distribution.max_age_hours', 12)))) {
            return;
        }

        $settings = $this->settings();
        $queued = false;

        foreach (Channel::cases() as $channel) {
            if ($this->wants($channel, $article, $settings)) {
                $queued = $this->posts->createPending((int) $article->id, $channel) !== null || $queued;
            }
        }

        if ($queued) {
            DistributeArticle::dispatch((int) $article->id)->afterCommit();
        }
    }

    /**
     * Sends the pending posts of one article (the queued job, "Post again", distribution:send).
     *
     * @return int posts sent
     */
    public function send(int $articleId): int
    {
        $article = $this->articles->find($articleId);
        $settings = $this->settings();
        $sent = 0;

        foreach ($this->posts->pendingForArticle($articleId) as $post) {
            if (! $this->posts->claim($post)) {
                continue;
            }

            try {
                if (! $article instanceof Article || ! $article->isLive()) {
                    throw new \RuntimeException('The article is not live any more.');
                }

                if (! $this->isReady($post->channel, $settings)) {
                    throw new \RuntimeException('The channel is switched off or not set up (Settings › Distribution).');
                }

                $result = $this->deliver($post->channel, $article, $settings);

                $this->posts->update($post, [
                    'status' => PostStatus::Sent,
                    'external_id' => $result->externalId !== null ? Str::limit($result->externalId, 250, '') : null,
                    'external_url' => $result->externalUrl,
                    'recipients' => $result->recipients,
                    'error' => null,
                    'posted_at' => now(),
                ]);
                $sent++;
            } catch (Throwable $e) {
                $error = Str::limit($this->clean($e->getMessage(), $settings), 1000);
                $this->posts->update($post, ['status' => PostStatus::Failed, 'error' => $error]);
                Log::warning("Distribution: article {$articleId} not posted to {$post->channel->value}: {$error}");
            }
        }

        return $sent;
    }

    /**
     * Posts a live article again to every channel that is set up, web push left out (a rule:
     * "post it again when it takes off").
     *
     * @return int channels it was queued for
     */
    public function postAgain(Article $article): int
    {
        if (! $article->isLive()) {
            return 0;
        }

        $settings = $this->settings();
        $queued = 0;

        foreach (Channel::cases() as $channel) {
            if ($channel !== Channel::Push && $this->isReady($channel, $settings) && $this->posts->requeue((int) $article->id, $channel)) {
                $queued++;
            }
        }

        if ($queued > 0) {
            DistributeArticle::dispatch((int) $article->id)->afterCommit();
        }

        return $queued;
    }

    /** "Post again" in the admin: the post goes back to pending and is sent in the queue. */
    public function retry(DistributionPost $post): void
    {
        if ($post->status === PostStatus::Sending) {
            return; // being sent right now
        }

        $this->posts->update($post, ['status' => PostStatus::Pending, 'error' => null]);

        DistributeArticle::dispatch((int) $post->article_id);
    }

    /**
     * Posts still waiting 5 minutes on (their queued job was lost) are sent now (distribution:send).
     *
     * @return int posts sent
     */
    public function sendWaiting(): int
    {
        $sent = 0;

        foreach ($this->posts->articlesWaitingSince(now()->subMinutes(5), now()->subMinutes(30)) as $articleId) {
            $sent += $this->send((int) $articleId);
        }

        return $sent;
    }

    /** @return array<string, int> posts by status value */
    public function counts(): array
    {
        return $this->posts->countsByStatus();
    }

    /**
     * The post text from the site's template (English, like the articles): {title}, {excerpt},
     * {url}, {category}, {site}.
     */
    public function message(Article $article, ?array $settings = null): string
    {
        $settings ??= $this->settings();
        $template = trim((string) ($settings['template'] ?? '')) ?: self::TEMPLATE;

        $text = strtr($template, [
            '{title}' => $article->title,
            '{excerpt}' => (string) $article->excerpt,
            '{url}' => $this->articleUrl($article),
            '{category}' => (string) $article->category?->name,
            '{site}' => (string) tenant('name'),
        ]);

        return trim((string) preg_replace("/\n{3,}/", "\n\n", str_replace("\r", '', $text)));
    }

    protected function wants(Channel $channel, Article $article, array $settings): bool
    {
        if (! $this->isReady($channel, $settings)) {
            return false;
        }

        if ($channel->breakingOnly() || ($settings['articles'] ?? 'all') === 'breaking') {
            return (bool) $article->is_breaking;
        }

        return true;
    }

    protected function deliver(Channel $channel, Article $article, array $settings): PostResult
    {
        $url = $this->articleUrl($article);

        if ($channel === Channel::Push) {
            return $this->push->notify($article, $url);
        }

        return $this->poster($channel)->post(new SocialPost(
            text: $this->message($article, $settings),
            url: $url,
            title: $article->title,
            description: (string) ($article->excerpt ?? ''),
            imageUrl: $this->absolute($article->imageUrl()),
        ), $settings);
    }

    protected function poster(Channel $channel): ChannelPoster
    {
        return app(match ($channel) {
            Channel::Telegram => TelegramPoster::class,
            Channel::Bluesky => BlueskyPoster::class,
            Channel::Facebook => FacebookPoster::class,
            Channel::Push => throw new \LogicException('Web push has no poster.'),
        });
    }

    protected function articleUrl(Article $article): string
    {
        return (string) (tenant()?->url($article->url()) ?? url($article->url()));
    }

    protected function absolute(?string $url): ?string
    {
        if ($url === null || $url === '' || preg_match('#^https?://#i', $url)) {
            return $url ?: null;
        }

        return tenant()?->url($url);
    }

    /** "@name", "https://t.me/name" or "-100…": stored as "@name" or the numeric id. */
    protected function cleanChannel(mixed $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        if (preg_match('#^(?:https?://)?t\.me/([A-Za-z0-9_]+)/?$#', $value, $match)) {
            return '@'.$match[1];
        }

        return preg_match('/^-?\d+$/', $value) ? $value : '@'.ltrim($value, '@');
    }

    protected function decrypt(mixed $value): string
    {
        if (! is_string($value) || $value === '') {
            return '';
        }

        try {
            return Crypt::decryptString($value);
        } catch (Throwable) {
            return ''; // encrypted with another APP_KEY: has to be entered again
        }
    }

    /** An error message without any password or token in it (the bot token is part of Telegram's URL). */
    protected function clean(string $message, array $settings): string
    {
        $secrets = [...array_map(fn (string $s): string => (string) ($settings[$s] ?? ''), self::SECRETS), (string) config('newsroom.telegram.token')];

        foreach ($secrets as $secret) {
            if (strlen($secret) >= 4) {
                $message = str_replace($secret, '••••', $message);
            }
        }

        return trim($message) ?: 'Unknown error';
    }
}
