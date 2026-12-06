<?php

declare(strict_types=1);

namespace Modules\Core\Filament;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Nwidart\Modules\Facades\Module;

/**
 * Registers the Filament resources, pages and widgets of every enabled module,
 * so a module plugs into the admin panel without editing the panel provider.
 *
 * Expected layout inside a module: app/Filament/{Resources,Pages,Widgets}.
 */
class ModulesPlugin implements Plugin
{
    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return 'mediaverse-modules';
    }

    public function register(Panel $panel): void
    {
        foreach (Module::allEnabled() as $module) {
            $path = $module->getPath().'/app/Filament';
            $namespace = 'Modules\\'.$module->getStudlyName().'\\Filament';

            if (is_dir("{$path}/Resources")) {
                $panel->discoverResources(in: "{$path}/Resources", for: "{$namespace}\\Resources");
            }

            if (is_dir("{$path}/Pages")) {
                $panel->discoverPages(in: "{$path}/Pages", for: "{$namespace}\\Pages");
            }

            if (is_dir("{$path}/Widgets")) {
                $panel->discoverWidgets(in: "{$path}/Widgets", for: "{$namespace}\\Widgets");
            }
        }
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
