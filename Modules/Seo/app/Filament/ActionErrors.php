<?php

declare(strict_types=1);

namespace Modules\Seo\Filament;

use Closure;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Validation\ValidationException;

/**
 * Modal actions that call a service: a rule the service enforces (ValidationException) is shown
 * as a notification and the modal stays open, so the admin can fix the input.
 */
final class ActionErrors
{
    public static function run(Action $action, Closure $callback): mixed
    {
        try {
            return $callback();
        } catch (ValidationException $e) {
            Notification::make()
                ->danger()
                ->title(__('seo.action_errors.not_saved'))
                ->body((string) collect($e->errors())->flatten()->first())
                ->send();

            $action->halt();

            return null;
        }
    }
}
