<?php

namespace App\Support;

use App\Models\Branch;

/** The branch the visitor chose (kept in their session). */
final class CurrentBranch
{
    public static function get(): ?Branch
    {
        $slug = session('branch');

        return $slug ? Branch::where('slug', $slug)->first() : null;
    }

    public static function set(string $slug): ?Branch
    {
        $branch = Branch::where('slug', $slug)->first();
        if ($branch) {
            session(['branch' => $branch->slug]);
        }

        return $branch;
    }
}
