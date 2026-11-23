<?php

namespace SolutionForest\FilamentTree\Support;

use Illuminate\Contracts\Support\Arrayable;

class Utils
{
    public static function orderColumnName(): string
    {
        return self::stringConfig('filament-tree.column_name.order', 'order');
    }

    public static function parentColumnName(): string
    {
        return self::stringConfig('filament-tree.column_name.parent', 'parent_id');
    }

    /**
     * @deprecated Since v1.1.0
     */
    public static function depthColumnName(): string
    {
        return self::stringConfig('filament-tree.column_name.depth', 'depth');
    }

    public static function titleColumnName(): string
    {
        return self::stringConfig('filament-tree.column_name.title', 'title');
    }

    public static function defaultParentId(): ?int
    {
        $value = config('filament-tree.default_parent_id', -1);

        if ($value === null) {
            return null;
        }

        return is_numeric($value) ? (int) $value : -1;
    }

    public static function defaultChildrenKeyName(): string
    {
        return self::stringConfig('filament-tree.default_children_key', 'children');
    }

    public static function determineOrderColumnName(?object $model): string
    {
        if (is_object($model) && method_exists($model, 'determineOrderColumnName')) {
            $name = $model->determineOrderColumnName();

            if (is_string($name) && $name !== '') {
                return $name;
            }
        }

        return static::orderColumnName();
    }

    public static function determineParentColumnName(?object $model): string
    {
        if (is_object($model) && method_exists($model, 'determineParentColumnName')) {
            $name = $model->determineParentColumnName();

            if (is_string($name) && $name !== '') {
                return $name;
            }
        }

        return static::parentColumnName();
    }

    public static function determineTitleColumnName(?object $model): string
    {
        if (is_object($model) && method_exists($model, 'determineTitleColumnName')) {
            $name = $model->determineTitleColumnName();

            if (is_string($name) && $name !== '') {
                return $name;
            }
        }

        return static::titleColumnName();
    }

    public static function determineIconColumnName(?object $model): string
    {
        if (is_object($model) && method_exists($model, 'determineIconColumnName')) {
            $name = $model->determineIconColumnName();

            if (is_string($name) && $name !== '') {
                return $name;
            }
        }

        return 'icon';
    }

    public static function defaultParentKey(?object $model): int|string|null
    {
        if (is_object($model) && method_exists($model, 'defaultParentKey')) {
            $value = $model->defaultParentKey();

            if (is_int($value) || is_string($value) || $value === null) {
                return $value;
            }
        }

        return static::defaultParentId();
    }

    /**
     * @param  iterable<int|string, mixed>  $nodes
     * @return array<int, array<int|string, mixed>>
     */
    public static function buildNestedArray(
        iterable $nodes = [],
        int|string|null $parentId = null,
        ?string $primaryKeyName = null,
        ?string $parentKeyName = null,
        ?string $childrenKeyName = null): array
    {
        $branch = [];
        $parentId = is_numeric($parentId) ? intval($parentId) : $parentId;
        $primaryKeyName = $primaryKeyName ?: 'id';
        $parentKeyName = $parentKeyName ?: static::parentColumnName();
        $childrenKeyName = $childrenKeyName ?: static::defaultChildrenKeyName();

        $nodeGroups = collect($nodes)->groupBy(function (mixed $node) use ($parentKeyName): int|string {
            if (! is_array($node)) {
                return '';
            }

            $groupKey = $node[$parentKeyName] ?? null;

            if (is_int($groupKey) || is_string($groupKey)) {
                return $groupKey;
            }

            if ($groupKey === null) {
                return '';
            }

            return is_numeric($groupKey) ? (int) $groupKey : '';
        })->sortKeys();

        foreach ($nodeGroups as $pk => $nodeGroup) {
            $pk = is_numeric($pk) ? intval($pk) : $pk;
            if (
                ($pk === $parentId)
                // Allow parentId is nullable or negative number
                // https://github.com/solutionforest/filament-tree/issues/28
                || (($pk === '' || (is_numeric($pk) && $pk <= 0)) && is_numeric($parentId) && $parentId <= 0)
            ) {
                foreach ($nodeGroup as $node) {
                    if (! is_array($node)) {
                        if ($node instanceof Arrayable) {
                            $node = $node->toArray();
                        } elseif (is_object($node)) {
                            $node = get_object_vars($node);
                        } else {
                            continue;
                        }
                    }

                    $childParentId = $node[$primaryKeyName] ?? null;
                    if (! is_int($childParentId) && ! is_string($childParentId) && $childParentId !== null) {
                        $childParentId = is_numeric($childParentId) ? (int) $childParentId : null;
                    }

                    array_push($branch, array_merge($node, [
                        $childrenKeyName => static::buildNestedArray(
                            nodes: $nodes,
                            parentId: $childParentId,
                            primaryKeyName: $primaryKeyName,
                            parentKeyName: $parentKeyName,
                            childrenKeyName: $childrenKeyName
                        ),
                    ]));
                }
            }
        }

        return $branch;
    }

    private static function stringConfig(string $key, string $default): string
    {
        $value = config($key, $default);

        return is_string($value) && $value !== '' ? $value : $default;
    }
}
