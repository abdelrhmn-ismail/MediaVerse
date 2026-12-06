<?php

declare(strict_types=1);

namespace Modules\Core\Support;

use Closure;
use Illuminate\Support\Str;

/**
 * Builds unique, URL-friendly slugs. The caller supplies the "already taken?" check
 * (from its repository), so this class never touches the database itself.
 */
class Slugger
{
    /**
     * @param  Closure(string): bool  $exists
     */
    public static function unique(string $text, Closure $exists, int $maxLength = 120): string
    {
        $base = Str::limit(Str::slug($text), $maxLength, '') ?: 'item';
        $base = rtrim($base, '-');
        $slug = $base;

        for ($i = 2; $exists($slug); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
