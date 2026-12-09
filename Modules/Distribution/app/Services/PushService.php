<?php

declare(strict_types=1);

namespace Modules\Distribution\Services;

use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Modules\Articles\Models\Article;
use Modules\Distribution\Channels\PostResult;
use Modules\Distribution\Contracts\PushSender;
use Modules\Distribution\Models\PushSubscription;
use Modules\Distribution\Repositories\Contracts\PushSubscriptionRepositoryInterface;
use Modules\Sites\Services\SiteSettingsService;
use RuntimeException;

/**
 * Breaking news alerts by web push on the current site: browsers subscribe with the button in the
 * theme's footer, and each "Developing" article that goes live is sent to all of them. Browsers the
 * push service no longer knows (404/410) are dropped.
 */
class PushService
{
    /** Browsers sent to per batch. */
    public const BATCH = 500;

    public function __construct(
        protected PushSubscriptionRepositoryInterface $subscriptions,
        protected PushSender $sender,
        protected SiteSettingsService $settings,
    ) {
    }

    /** The platform has VAPID keys (Integrations › Channels › Web push). */
    public function hasKeys(): bool
    {
        return filled(config('distribution.push.public_key')) && filled(config('distribution.push.private_key'));
    }

    /** The public VAPID key for the theme's button; null when the site has web push off. */
    public function publicKey(): ?string
    {
        return $this->hasKeys() && (bool) $this->settings->get('distribution.push_enabled') ? (string) config('distribution.push.public_key') : null;
    }

    /**
     * Saves a browser's subscription (the JSON of PushSubscription.toJSON() in the browser).
     *
     * @param  array<string, mixed>  $input
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function subscribe(array $input): PushSubscription
    {
        if ($this->publicKey() === null) {
            throw new RuntimeException('Web push is off on this site.');
        }

        $data = Validator::make($input, [
            'endpoint' => ['required', 'string', 'max:2000', 'url:https'],
            'keys.p256dh' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9_\-+\/=]+$/'],
            'keys.auth' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9_\-+\/=]+$/'],
            'contentEncoding' => ['nullable', 'in:aesgcm,aes128gcm'],
        ])->validate();

        return $this->subscriptions->saveByEndpoint(
            $data['endpoint'],
            $data['keys']['p256dh'],
            $data['keys']['auth'],
            $data['contentEncoding'] ?? 'aes128gcm',
        );
    }

    public function unsubscribe(string $endpoint): bool
    {
        return $endpoint !== '' && $this->subscriptions->deleteByEndpoint($endpoint);
    }

    public function count(): int
    {
        return $this->subscriptions->total();
    }

    /**
     * Sends the article to every subscribed browser of the site.
     *
     * @throws RuntimeException when nothing could be delivered and something failed
     */
    public function notify(Article $article, string $url): PostResult
    {
        if (! $this->hasKeys()) {
            throw new RuntimeException(__('distribution.check.push_no_keys'));
        }

        $payload = (string) json_encode([
            'title' => Str::limit($article->title, 120),
            'body' => Str::limit((string) ($article->excerpt ?: tenant('name')), 180),
            'url' => $url,
            'tag' => 'article-'.$article->id,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $sent = 0;
        $failed = 0;
        $error = null;
        $batch = [];

        foreach ($this->subscriptions->everyone() as $subscription) {
            $batch[] = $subscription;

            if (count($batch) >= self::BATCH) {
                [$sent, $failed, $error] = $this->sendBatch($batch, $payload, $sent, $failed, $error);
                $batch = [];
            }
        }

        if ($batch !== []) {
            [$sent, $failed, $error] = $this->sendBatch($batch, $payload, $sent, $failed, $error);
        }

        if ($sent === 0 && $failed > 0) {
            throw new RuntimeException("No browser got the alert ({$failed} failed): ".$error);
        }

        return new PostResult(recipients: $sent);
    }

    /**
     * @param  list<PushSubscription>  $batch
     * @return array{0: int, 1: int, 2: string|null}
     */
    protected function sendBatch(array $batch, string $payload, int $sent, int $failed, ?string $error): array
    {
        $result = $this->sender->send($batch, $payload);

        $this->subscriptions->deleteIds($result['expired']);
        $this->subscriptions->markSent($result['sent']);

        return [$sent + count($result['sent']), $failed + $result['failed'], $result['error'] ?? $error];
    }
}
