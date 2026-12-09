<?php

declare(strict_types=1);

namespace Modules\Integrations\Support;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Illuminate\Support\Str;
use Modules\Integrations\Enums\IntegrationGroup;

/**
 * One outside service the platform talks to. Its values are entered on the page of its group
 * (one tab per integration), saved encrypted in the central database and applied to Laravel's
 * config on every request (toConfig()), so the code that uses the service only reads config().
 *
 * A new service = one subclass, listed in config('integrations.list').
 */
abstract class Integration
{
    /** Unique key, also the form state path: letters and underscores ("ai_groq"). */
    abstract public function key(): string;

    abstract public function label(): string;

    abstract public function group(): IntegrationGroup;

    /**
     * The form fields. $saved holds the saved values (secrets included) for placeholders;
     * the form itself never receives a saved secret.
     *
     * @param  array<string, mixed>  $saved
     * @return array<Component|TextInput>
     */
    abstract public function fields(array $saved): array;

    /**
     * Laravel config keys this service sets, from its values (defaults merged in).
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    abstract public function toConfig(array $values): array;

    /** @param  array<string, mixed>  $values  Everything the service needs is filled in. */
    abstract public function isConfigured(array $values): bool;

    /**
     * Checks the values against the real service. Exceptions are caught by the caller.
     *
     * @param  array<string, mixed>  $values
     */
    abstract public function test(array $values): TestResult;

    public function description(): ?string
    {
        return null;
    }

    /** @return array<string, mixed> values used until something is saved */
    public function defaults(): array
    {
        return [];
    }

    /** @return list<string> fields that hold keys or passwords: never shown, kept when left empty */
    public function secrets(): array
    {
        return [];
    }

    /** @param  array<string, mixed>  $values  Set up but switched off (not used by the platform). */
    public function isOff(array $values): bool
    {
        return false;
    }

    /**
     * A password field that never shows the saved value: the placeholder tells whether one is
     * saved (with its last 4 characters) and leaving it empty keeps it.
     *
     * @param  array<string, mixed>  $saved
     */
    protected function secret(string $name, string $label, array $saved): TextInput
    {
        $current = (string) ($saved[$name] ?? '');

        return TextInput::make($name)
            ->label($label)
            ->password()
            ->revealable()
            ->autocomplete('new-password')
            ->maxLength(500)
            ->placeholder($current === '' ? __('integrations.common.not_set') : __('integrations.common.saved_secret', ['last' => Str::substr($current, -4)]));
    }

    /**
     * A list from a form value (TagsInput array or comma separated text): trimmed, no empties.
     *
     * @return list<string>
     */
    protected static function list(mixed $value): array
    {
        $items = is_array($value) ? $value : explode(',', (string) $value);

        return array_values(array_filter(array_map(static fn (mixed $item): string => trim((string) $item), $items), static fn (string $item): bool => $item !== ''));
    }

    protected static function filled(mixed $value): bool
    {
        return trim((string) $value) !== '';
    }
}
