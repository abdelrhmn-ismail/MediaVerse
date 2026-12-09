<?php

declare(strict_types=1);

namespace Modules\Newsroom\Console;

use Illuminate\Console\Command;
use Modules\Newsroom\Services\TelegramService;
use Throwable;

/**
 * php artisan newsroom:telegram
 * Carries out the Approve / Reject buttons pressed on Telegram (every minute).
 */
class TelegramCommand extends Command
{
    protected $signature = 'newsroom:telegram';

    protected $description = 'Read the buttons pressed in the Telegram bot and carry them out';

    public function handle(TelegramService $telegram): int
    {
        if (! $telegram->isConfigured()) {
            return self::SUCCESS;
        }

        try {
            $handled = $telegram->poll();
        } catch (Throwable $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        if ($handled > 0) {
            $this->components->info("{$handled} button(s) handled");
        }

        return self::SUCCESS;
    }
}
