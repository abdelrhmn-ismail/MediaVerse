<?php

declare(strict_types=1);

namespace Modules\Core\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Symfony\Component\Finder\SplFileInfo;

/**
 * Checks the admin translations (resources/lang/{locale}/*.php):
 *  - every language has exactly the keys of the default language (English),
 *  - each translation keeps the same :placeholders,
 *  - every literal key used in code (__('file.key'), trans_choice('file.key', ...)) exists,
 *  - admin code (Filament classes) has no English text left in labels, headings, ... .
 *
 * Reads files only; no database.
 */
class TranslationCheckService
{
    /** Filament methods whose text argument must be a translation, not a literal. */
    protected const TEXT_METHODS = 'label|pluralLabel|modelLabel|heading|subheading|description|placeholder|helperText|hint|title|body|tooltip|emptyStateHeading|emptyStateDescription|modalHeading|modalDescription|modalSubmitActionLabel|successNotificationTitle|trueLabel|falseLabel';

    /**
     * @return array{missing: array<string, list<string>>, extra: array<string, list<string>>, placeholders: array<string, list<string>>, unknown: list<string>, literals: list<string>}
     */
    public function check(): array
    {
        $default = (string) config('app.fallback_locale', 'en');
        $base = $this->flatten($default);
        $result = ['missing' => [], 'extra' => [], 'placeholders' => [], 'unknown' => [], 'literals' => []];

        foreach (array_keys((array) config('admin-locales', [])) as $locale) {
            if ($locale === $default) {
                continue;
            }

            $other = $this->flatten((string) $locale);
            $result['missing'][$locale] = array_values(array_diff(array_keys($base), array_keys($other)));
            $result['extra'][$locale] = array_values(array_diff(array_keys($other), array_keys($base)));
            $result['placeholders'][$locale] = array_values(array_filter(
                array_keys(array_intersect_key($base, $other)),
                fn (string $key): bool => $this->placeholders($base[$key]) !== $this->placeholders($other[$key]),
            ));
        }

        [$result['unknown'], $result['literals']] = $this->scanCode(array_keys($base), $this->files($default));

        return $result;
    }

    public function hasProblems(array $result): bool
    {
        foreach (['missing', 'extra', 'placeholders'] as $part) {
            foreach ($result[$part] as $keys) {
                if ($keys !== []) {
                    return true;
                }
            }
        }

        return $result['unknown'] !== [] || $result['literals'] !== [];
    }

    /** @return array<string, string> "file.key.sub" => text */
    protected function flatten(string $locale): array
    {
        $keys = [];

        foreach ($this->paths($locale) as $path) {
            $file = basename($path, '.php');

            foreach (Arr::dot((array) require $path) as $key => $text) {
                // validation.custom holds Laravel's example only; each language fills it as needed.
                if (is_string($text) && ! ($file === 'validation' && str_starts_with($key, 'custom.'))) {
                    $keys["{$file}.{$key}"] = $text;
                }
            }
        }

        return $keys;
    }

    /** @return list<string> names of the default language's files ("articles", "seo", ...) */
    protected function files(string $locale): array
    {
        return array_values(array_unique(array_map(fn (string $path): string => basename($path, '.php'), $this->paths($locale))));
    }

    /**
     * Translation files of a language: Laravel's own (validation, auth, ...) first, then the app's.
     *
     * @return list<string>
     */
    protected function paths(string $locale): array
    {
        return array_merge(
            File::glob(base_path("vendor/laravel/framework/src/Illuminate/Translation/lang/{$locale}").'/*.php'),
            File::glob(lang_path($locale).'/*.php'),
        );
    }

    /** @return list<string> sorted ":name" placeholders of a text */
    protected function placeholders(string $text): array
    {
        preg_match_all('/:([a-z_]+)/i', $text, $m);
        $names = array_values(array_unique($m[1]));
        sort($names);

        return $names;
    }

    /**
     * @param  list<string>  $known  every key of the default language
     * @param  list<string>  $files  translation file names
     * @return array{0: list<string>, 1: list<string>} [unknown keys "path:line key", literal texts "path:line text"]
     */
    protected function scanCode(array $known, array $files): array
    {
        $known = array_flip($known);
        $prefix = implode('|', array_map('preg_quote', $files));
        $unknown = [];
        $literals = [];

        foreach ($this->codeFiles() as $file) {
            $relative = str_replace(base_path().'/', '', $file->getPathname());
            $isAdmin = str_contains($relative, '/Filament/') || str_contains($relative, 'resources/views/filament');

            foreach (preg_split('/\R/', $file->getContents()) ?: [] as $index => $line) {
                preg_match_all("/(?:__|trans_choice|@lang)\\(\\s*'((?:{$prefix})\\.[a-z0-9_.]+)'\\s*[,)]/i", $line, $m);

                foreach ($m[1] as $key) {
                    // A key that points to a group (e.g. "fields") is not a text; only full keys are checked.
                    if (! isset($known[$key]) && ! $this->isGroup($key, $known)) {
                        $unknown[] = $relative.':'.($index + 1).' '.$key;
                    }
                }

                if ($isAdmin && preg_match("/->(?:".self::TEXT_METHODS.")\\(\\s*'([A-Z][^']*[a-z][^']*)'/", $line, $text) === 1) {
                    $literals[] = $relative.':'.($index + 1).' '.$text[1];
                }
            }
        }

        return [$unknown, $literals];
    }

    /** @param  array<string, int>  $known */
    protected function isGroup(string $key, array $known): bool
    {
        foreach (array_keys($known) as $candidate) {
            if (str_starts_with($candidate, $key.'.')) {
                return true;
            }
        }

        return false;
    }

    /** @return iterable<SplFileInfo> PHP and Blade files of the app and the modules */
    protected function codeFiles(): iterable
    {
        foreach ([app_path(), base_path('Modules'), resource_path('views')] as $dir) {
            foreach (File::allFiles($dir) as $file) {
                $path = $file->getPathname();

                if (str_ends_with($path, '.php') && ! str_contains($path, '/tests/') && ! str_contains($path, '/vendor/') && ! str_contains($path, '/database/')) {
                    yield $file;
                }
            }
        }
    }
}
