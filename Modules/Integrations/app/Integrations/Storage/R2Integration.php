<?php

declare(strict_types=1);

namespace Modules\Integrations\Integrations\Storage;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Core\Enums\MediaFolder;
use Modules\Core\Support\SiteMedia;
use Modules\Integrations\Enums\IntegrationGroup;
use Modules\Integrations\Support\Integration;
use Modules\Integrations\Support\TestResult;
use RuntimeException;
use Throwable;

/**
 * Cloudflare R2 bucket for site media (the "r2" disk in config/filesystems.php), and the switch
 * that makes it the media disk (config('media.disk')).
 */
class R2Integration extends Integration
{
    public function key(): string
    {
        return 'storage_r2';
    }

    public function label(): string
    {
        return 'Cloudflare R2';
    }

    public function group(): IntegrationGroup
    {
        return IntegrationGroup::Storage;
    }

    public function description(): string
    {
        return __('integrations.r2_integration.description');
    }

    public function defaults(): array
    {
        return [
            'use_for_media' => false,
            'access_key_id' => null,
            'secret_access_key' => null,
            'bucket' => null,
            'endpoint' => null,
            'public_url' => null,
        ];
    }

    public function secrets(): array
    {
        return ['access_key_id', 'secret_access_key'];
    }

    public function fields(array $saved): array
    {
        return [
            Toggle::make('use_for_media')
                ->label(__('integrations.r2_integration.save_site_media_r2'))
                ->helperText(__('integrations.r2_integration.off_files_stay_server_fine_while')),
            Grid::make(2)->schema([
                $this->secret('access_key_id', __('integrations.common.access_key_id'), $saved),
                $this->secret('secret_access_key', __('integrations.common.secret_access_key'), $saved),
                TextInput::make('bucket')->label(__('integrations.r2_integration.bucket'))->maxLength(100)->placeholder(__('integrations.r2_integration.media_verse')),
                TextInput::make('endpoint')
                    ->label(__('integrations.r2_integration.s3_endpoint'))
                    ->url()->maxLength(255)
                    ->placeholder(__('integrations.r2_integration.https_account_id_r2_cloudflarestorage_com')),
            ]),
            TextInput::make('public_url')
                ->label(__('integrations.r2_integration.public_address'))
                ->url()->maxLength(255)
                ->placeholder('https://media.example.com')
                ->helperText(__('integrations.r2_integration.where_visitors_load_files_bucket_s')),
        ];
    }

    public function toConfig(array $values): array
    {
        return [
            'filesystems.disks.r2.key' => $values['access_key_id'] ?: null,
            'filesystems.disks.r2.secret' => $values['secret_access_key'] ?: null,
            'filesystems.disks.r2.bucket' => $values['bucket'] ?: null,
            'filesystems.disks.r2.endpoint' => $values['endpoint'] ?: null,
            'filesystems.disks.r2.url' => $values['public_url'] ? rtrim((string) $values['public_url'], '/') : null,
            'media.disk' => ($values['use_for_media'] ?? false) && $this->isConfigured($values) ? 'r2' : 'public',
        ];
    }

    public function isConfigured(array $values): bool
    {
        foreach (['access_key_id', 'secret_access_key', 'bucket', 'endpoint', 'public_url'] as $field) {
            if (! self::filled($values[$field] ?? null)) {
                return false;
            }
        }

        return true;
    }

    public function isOff(array $values): bool
    {
        return ! ($values['use_for_media'] ?? false);
    }

    public function test(array $values): TestResult
    {
        $config = $this->toConfig($values);
        $disk = Storage::build(array_merge((array) config('filesystems.disks.r2', []), [
            'key' => $config['filesystems.disks.r2.key'],
            'secret' => $config['filesystems.disks.r2.secret'],
            'bucket' => $config['filesystems.disks.r2.bucket'],
            'endpoint' => $config['filesystems.disks.r2.endpoint'],
            'url' => $config['filesystems.disks.r2.url'],
            'throw' => true,
        ]));

        $path = SiteMedia::directory(MediaFolder::Platform).'/health-check/'.Str::lower(Str::random(12)).'.txt';
        $contents = 'MediaVerse integration test '.now()->toIso8601String();

        try {
            SiteMedia::put($path, $contents, 'text/plain', $disk);

            if ($disk->get($path) !== $contents) {
                throw new RuntimeException(__('integrations.r2_integration.mismatch'));
            }

            $public = Http::timeout(15)->get($config['filesystems.disks.r2.url'].'/'.$path);
        } finally {
            try {
                $disk->delete($path);
            } catch (Throwable) {
                // The write failed; nothing to delete.
            }
        }

        return $public->successful()
            ? TestResult::ok(__('integrations.r2_integration.test_ok'))
            : TestResult::fail(__('integrations.r2_integration.public_failed', ['status' => $public->status()]));
    }
}
