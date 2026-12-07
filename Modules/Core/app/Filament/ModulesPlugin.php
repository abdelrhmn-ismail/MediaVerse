<?php

declare(strict_types=1);

namespace Modules\Core\Filament;

use Filament\Contracts\Plugin;
use Filament\Pages\Page;
use Filament\Panel;
use Filament\Resources\Resource;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\File;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use Nwidart\Modules\Facades\Module;
use ReflectionClass;

/**
 * Registers the Filament resources, pages and widgets of every enabled module, so a module
 * plugs into the admin without editing a panel provider.
 *
 * Expected layout inside a module: app/Filament/{Resources,Pages,Widgets}.
 *
 * Two panels share the modules:
 * - site():     one site's dashboard: resources and pages that use RequiresSelectedSite;
 * - platform(): the platform admin: everything else (sites, admin users, all-sites pages).
 * Widgets are registered on both (pages pick the ones they show).
 */
class ModulesPlugin implements Plugin
{
    protected bool $site = false;

    public static function make(): static
    {
        return app(static::class);
    }

    public function site(): static
    {
        $this->site = true;

        return $this;
    }

    public function platform(): static
    {
        $this->site = false;

        return $this;
    }

    public function getId(): string
    {
        return 'mediaverse-modules';
    }

    public function register(Panel $panel): void
    {
        $resources = [];
        $pages = [];
        $widgets = [];

        foreach (Module::allEnabled() as $module) {
            $path = $module->getPath().'/app/Filament';
            $namespace = 'Modules\\'.$module->getStudlyName().'\\Filament';

            $resources = [...$resources, ...$this->classes("{$path}/Resources", "{$namespace}\\Resources", Resource::class)];
            $pages = [...$pages, ...$this->classes("{$path}/Pages", "{$namespace}\\Pages", Page::class)];
            $widgets = [...$widgets, ...$this->classes("{$path}/Widgets", "{$namespace}\\Widgets", Widget::class)];
        }

        $panel
            ->resources(array_values(array_filter($resources, $this->belongsHere(...))))
            ->pages(array_values(array_filter($pages, $this->belongsHere(...))))
            ->widgets($widgets);
    }

    public function boot(Panel $panel): void
    {
        //
    }

    /** Site screens use RequiresSelectedSite; the rest belongs to the platform admin. */
    protected function belongsHere(string $class): bool
    {
        return in_array(RequiresSelectedSite::class, class_uses_recursive($class), true) === $this->site;
    }

    /**
     * Concrete classes under $directory that extend $base.
     *
     * @param  class-string  $base
     * @return list<class-string>
     */
    protected function classes(string $directory, string $namespace, string $base): array
    {
        if (! is_dir($directory)) {
            return [];
        }

        $classes = [];

        foreach (File::allFiles($directory) as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $class = $namespace.'\\'.str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname());

            if (class_exists($class) && is_subclass_of($class, $base) && ! (new ReflectionClass($class))->isAbstract()) {
                $classes[] = $class;
            }
        }

        return $classes;
    }
}
