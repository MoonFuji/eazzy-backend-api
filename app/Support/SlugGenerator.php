<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SlugGenerator
{
    public static function generate(
        string $table,
        string $value,
        string $column = 'slug',
        ?Closure $scope = null,
        ?int $ignoreId = null,
        string $idColumn = 'id'
    ): string
    {
        $baseSlug = Str::slug($value);
        $slug = $baseSlug;
        $suffix = 1;

        while (self::exists($table, $column, $slug, $scope, $ignoreId, $idColumn)) {
            $slug = $baseSlug.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    private static function exists(
        string $table,
        string $column,
        string $slug,
        ?Closure $scope,
        ?int $ignoreId,
        string $idColumn
    ): bool {
        $query = DB::table($table)->where($column, $slug);

        if ($ignoreId !== null) {
            $query->where($idColumn, '!=', $ignoreId);
        }

        if ($scope !== null) {
            $scope($query);
        }

        return $query->exists();
    }
}
