<?php

declare(strict_types=1);

namespace Modules\Integrations\Services;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Modules\Integrations\Enums\IntegrationGroup;
use Modules\Integrations\Enums\IntegrationStatus;
use Modules\Integrations\Models\IntegrationSetting;
use Modules\Integrations\Repositories\Contracts\IntegrationSettingRepositoryInterface;
use Modules\Integrations\Support\Integration;
use Modules\Integrations\Support\TestResult;
use Throwable;

/**
 * Saves, tests and applies the outside services' settings. Values live encrypted in the central
 * database; apply() copies them into Laravel's config at the start of every request.
 */
class IntegrationService
{
    /** @var array<string, Integration>|null */
    protected ?array $integrations = null;

    /** @var array<string, IntegrationSetting>|null */
    protected ?array $rows = null;

    public function __construct(protected IntegrationSettingRepositoryInterface $settings)
    {
    }

    /** @return array<string, Integration> by key, in menu order */
    public function all(): array
    {
        if ($this->integrations === null) {
            $this->integrations = [];

            foreach ((array) config('integrations.list', []) as $class) {
                $integration = app($class);
                $this->integrations[$integration->key()] = $integration;
            }
        }

        return $this->integrations;
    }

    /** @return array<string, Integration> */
    public function inGroup(IntegrationGroup $group): array
    {
        return array_filter($this->all(), static fn (Integration $integration): bool => $integration->group() === $group);
    }

    public function get(string $key): Integration
    {
        return $this->all()[$key] ?? throw new InvalidArgumentException("Unknown integration [{$key}].");
    }

    /**
     * Copies every saved integration into config. Runs before the app boots; does nothing when the
     * database or the table is not there yet (fresh install, during migrations).
     */
    public function apply(): void
    {
        try {
            $rows = $this->rows(fresh: true);
        } catch (Throwable) {
            return;
        }

        foreach ($rows as $key => $row) {
            if (isset($this->all()[$key])) {
                $this->applyOne($this->get($key));
            }
        }
    }

    /** @return array<string, mixed> the saved values only (secrets included); [] if they cannot be read */
    public function saved(string $key): array
    {
        $row = $this->rows()[$key] ?? null;

        if ($row === null) {
            return [];
        }

        try {
            return (array) ($row->values ?? []);
        } catch (Throwable) {
            // Encrypted with another APP_KEY: the values have to be entered again.
            return [];
        }
    }

    /** @return array<string, mixed> defaults with the saved values on top */
    public function values(string $key): array
    {
        return array_replace($this->get($key)->defaults(), $this->saved($key));
    }

    /** @return array<string, mixed> what the form shows: the values without the secrets */
    public function formState(string $key): array
    {
        $values = $this->values($key);

        foreach ($this->get($key)->secrets() as $secret) {
            $values[$secret] = null;
        }

        return $values;
    }

    /**
     * Saves the form values of one integration. An empty secret keeps the saved one.
     * A change marks the integration as not tested.
     *
     * @param  array<string, mixed>  $input
     */
    public function save(string $key, array $input, ?int $adminId = null): bool
    {
        $integration = $this->get($key);
        $old = $this->values($key);
        $new = array_replace($old, array_intersect_key($input, $integration->defaults()));

        foreach ($integration->secrets() as $secret) {
            $value = trim((string) ($input[$secret] ?? ''));
            $new[$secret] = $value === '' ? ($old[$secret] ?? null) : $value;
        }

        $row = $this->rows()[$key] ?? null;

        if ($new == $old && $row !== null) {
            return false;
        }

        if ($row === null && $new == $integration->defaults()) {
            return false;
        }

        $row ??= $this->settings->findOrNew($key);
        $row->fill([
            'values' => $new,
            'updated_by' => $adminId,
            'last_tested_at' => null,
            'last_test_ok' => null,
            'last_test_message' => null,
        ])->save();

        $this->rows[$key] = $row;
        $this->applyOne($integration);

        return true;
    }

    /** Removes everything saved for one integration (keys included). */
    public function clear(string $key): void
    {
        $row = $this->rows()[$key] ?? null;

        if ($row !== null) {
            $this->settings->delete($row);
            unset($this->rows[$key]);
        }

        foreach ($this->get($key)->toConfig($this->get($key)->defaults()) as $config => $value) {
            config()->set($config, $value);
        }
    }

    /** Tests the saved values against the real service and keeps the result. */
    public function test(string $key): TestResult
    {
        $integration = $this->get($key);
        $values = $this->values($key);

        if (! $integration->isConfigured($values)) {
            $result = TestResult::fail('Fill in the missing fields and save first.');
        } else {
            try {
                $result = $integration->test($values);
            } catch (Throwable $e) {
                $result = TestResult::fail($this->errorMessage($e, $values, $integration));
            }
        }

        $row = $this->rows()[$key] ?? $this->settings->findOrNew($key);
        $row->forceFill([
            'last_tested_at' => now(),
            'last_test_ok' => $result->ok,
            'last_test_message' => Str::limit($result->message, 490),
        ])->save();
        $this->rows[$key] = $row;

        return $result;
    }

    public function status(string $key): IntegrationStatus
    {
        $integration = $this->get($key);
        $values = $this->values($key);
        $row = $this->rows()[$key] ?? null;

        return match (true) {
            $integration->isOff($values) => IntegrationStatus::Off,
            ! $integration->isConfigured($values) => IntegrationStatus::NotSet,
            $row?->last_test_ok === null => IntegrationStatus::NotTested,
            $row->last_test_ok => IntegrationStatus::Connected,
            default => IntegrationStatus::Failing,
        };
    }

    /** @return array{tested_at: \Carbon\CarbonInterface|null, message: string|null} */
    public function lastTest(string $key): array
    {
        $row = $this->rows()[$key] ?? null;

        return ['tested_at' => $row?->last_tested_at, 'message' => $row?->last_test_message];
    }

    /**
     * Status of every integration, for the overview.
     *
     * @return list<array{integration: Integration, status: IntegrationStatus, tested_at: \Carbon\CarbonInterface|null, message: string|null}>
     */
    public function overview(): array
    {
        $list = [];

        foreach ($this->all() as $key => $integration) {
            $list[] = ['integration' => $integration, 'status' => $this->status($key), ...$this->lastTest($key)];
        }

        return $list;
    }

    /** Lets running queue workers restart, so they pick up the new keys. */
    public function restartWorkers(): void
    {
        try {
            Artisan::call('queue:restart');
        } catch (Throwable) {
            // No cache store yet: nothing is running either.
        }
    }

    protected function applyOne(Integration $integration): void
    {
        foreach ($integration->toConfig($this->values($integration->key())) as $config => $value) {
            config()->set($config, $value);
        }
    }

    /** @return array<string, IntegrationSetting> */
    protected function rows(bool $fresh = false): array
    {
        if ($fresh || $this->rows === null) {
            $this->rows = $this->settings->allByKey();
        }

        return $this->rows;
    }

    /**
     * The error of a failed test, without any saved secret in it.
     *
     * @param  array<string, mixed>  $values
     */
    protected function errorMessage(Throwable $e, array $values, Integration $integration): string
    {
        $message = trim($e->getMessage()) ?: class_basename($e);

        foreach ($integration->secrets() as $secret) {
            $value = (string) ($values[$secret] ?? '');

            if (strlen($value) >= 4) {
                $message = str_replace($value, '••••', $message);
            }
        }

        return Str::limit($message, 400);
    }
}
