<?php

declare(strict_types=1);

namespace Modules\Distribution\Channels;

use Illuminate\Support\Str;
use Modules\Distribution\Contracts\ChannelPoster;
use Modules\Newsroom\Services\TelegramService;
use RuntimeException;

/**
 * The site's Telegram channel (free Bot API). Uses the platform's bot (Integrations › Telegram);
 * each site names its channel ("@financechannel" or a -100… id) and the bot must be an admin of it.
 * Plain text: Telegram shows the link preview of the article.
 */
class TelegramPoster implements ChannelPoster
{
    public function __construct(protected TelegramService $telegram)
    {
    }

    public function post(SocialPost $post, array $settings): PostResult
    {
        $this->ensureBot();

        $result = (array) $this->telegram->call('sendMessage', [
            'chat_id' => $this->chat($settings),
            'text' => Str::limit($post->textWithUrl(), 4000),
        ])->json('result', []);

        $id = isset($result['message_id']) ? (string) $result['message_id'] : null;
        $username = $result['chat']['username'] ?? null;

        return new PostResult($id, $id !== null && $username ? "https://t.me/{$username}/{$id}" : null);
    }

    public function verify(array $settings): string
    {
        $this->ensureBot();
        $chat = $this->chat($settings);

        $title = (string) ($this->telegram->call('getChat', ['chat_id' => $chat])->json('result.title') ?? $chat);
        $bot = (array) $this->telegram->call('getMe')->json('result', []);
        $status = (string) $this->telegram->call('getChatMember', ['chat_id' => $chat, 'user_id' => $bot['id'] ?? 0])->json('result.status');

        if (! in_array($status, ['administrator', 'creator'], true)) {
            throw new RuntimeException(__('distribution.check.telegram_not_admin', ['bot' => '@'.($bot['username'] ?? 'bot'), 'channel' => $title]));
        }

        return __('distribution.check.telegram_ok', ['bot' => '@'.($bot['username'] ?? 'bot'), 'channel' => $title]);
    }

    protected function ensureBot(): void
    {
        if (blank(config('newsroom.telegram.token'))) {
            throw new RuntimeException(__('distribution.check.telegram_no_bot'));
        }
    }

    /** @param  array<string, mixed>  $settings */
    protected function chat(array $settings): string
    {
        $chat = trim((string) ($settings['telegram_channel'] ?? ''));

        if ($chat === '') {
            throw new RuntimeException(__('distribution.check.telegram_no_channel'));
        }

        return $chat;
    }
}
