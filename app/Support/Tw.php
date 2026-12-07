<?php

namespace App\Support;

use TailwindMerge\TailwindMerge;

/**
 * Tailwind class merging (like `cn()` / tailwind-merge in the React apps): later classes win conflicts.
 */
final class Tw
{
    public static function merge(?string ...$classes): string
    {
        return TailwindMerge::instance()->merge(...array_map(fn (?string $class) => (string) $class, $classes));
    }
}
