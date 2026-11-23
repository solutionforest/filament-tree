<?php

namespace SolutionForest\FilamentTree\Concern;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Str;
use InvalidArgumentException;
use SolutionForest\FilamentTree\Support\Utils;

trait ModelTree
{
    use SupportTranslation {
        SupportTranslation::handleTranslatable as traitHandleTranslatable;
    }

    public function initializeModelTree(): void
    {
        if (! empty($this->getFillable())) {
            $this->mergeFillable([
                $this->determineOrderColumnName(),
                $this->determineParentColumnName(),
                $this->determineTitleColumnName(),
            ]);
        }
    }

    /**
     * Boot the bootable traits on the model.
     */
    public static function bootModelTree(): void
    {
        static::saving(function (self $model) {
            $parentColumn = $model->determineParentColumnName();
            $parent = $model->{$parentColumn};
            if ($parent === null || $parent === '' || $parent === -1 || $parent === '-1') {
                $model->{$parentColumn} = static::defaultParentKey();
            }

            $orderColumn = $model->determineOrderColumnName();
            $order = $model->{$orderColumn};
            if ($order === null || $order === '' || $order === 0 || $order === '0') {
                $model->setHighestOrderNumber();
            }
        });

        // Delete children
        static::deleting(function (self $model) {
            static::buildSortQuery()
                ->where($model->determineParentColumnName(), $model->getKey())
                ->get()
                ->each(function (Model $child) {
                    $child->delete();
                });
        });
    }

    /**
     * @return HasMany<static, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(static::class, $this->determineParentColumnName())->with('children')->orderBy($this->determineOrderColumnName());
    }

    public function isRoot(): bool
    {
        return $this->getAttributeValue($this->determineParentColumnName()) === static::defaultParentKey();
    }

    public function setHighestOrderNumber(): void
    {
        $this->{$this->determineOrderColumnName()} = $this->getHighestOrderNumber() + 1;
    }

    public function getHighestOrderNumber(): int
    {
        $max = $this->buildSortQuery()->where($this->determineParentColumnName(), $this->{$this->determineParentColumnName()})->max($this->determineOrderColumnName());

        return is_numeric($max) ? (int) $max : 0;
    }

    public function getLowestOrderNumber(): int
    {
        $min = $this->buildSortQuery()->where($this->determineParentColumnName(), $this->{$this->determineParentColumnName()})->min($this->determineOrderColumnName());

        return is_numeric($min) ? (int) $min : 0;
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeOrdered(Builder $query, string $direction = 'asc'): Builder
    {
        return $query->orderBy($this->determineParentColumnName(), 'asc')->orderBy($this->determineOrderColumnName(), $direction);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeIsRoot(Builder $query): Builder
    {
        return $query->where($this->determineParentColumnName(), static::defaultParentKey());
    }

    public function determineOrderColumnName(): string
    {
        return Utils::orderColumnName();
    }

    public function determineParentColumnName(): string
    {
        return Utils::parentColumnName();
    }

    public function determineTitleColumnName(): string
    {
        return Utils::titleColumnName();
    }

    public static function defaultParentKey(): ?int
    {
        return Utils::defaultParentId();
    }

    public static function defaultChildrenKeyName(): string
    {
        return Utils::defaultChildrenKeyName();
    }

    /**
     * Format all nodes as tree.
     *
     * @param  array<int|string, mixed>|SupportCollection<int|string, mixed>|null  $nodes
     * @return array<int, array<int|string, mixed>>
     */
    public function toTree(array|SupportCollection|null $nodes = null): array
    {
        if ($nodes === null) {
            $nodes = static::allNodes();
        }

        return Utils::buildNestedArray(
            nodes: collect($nodes),
            parentId: static::defaultParentKey(),
            primaryKeyName: $this->getKeyName(),
            parentKeyName: $this->determineParentColumnName()
        );
    }

    /**
     * Get tree nodes options.
     *
     * @return array<int, array<int|string, mixed>>
     */
    public static function treeNodes(): array
    {
        $result = [];

        $model = static::query()->getModel();

        [$primaryKeyName, $titleKeyName, $parentKeyName, $childrenKeyName] = [
            $model->getKeyName(),
            $model->determineTitleColumnName(),
            $model->determineParentColumnName(),
            static::defaultChildrenKeyName(),
        ];

        $nodes = Utils::buildNestedArray(
            nodes: collect(static::allNodes()),
            parentId: static::defaultParentKey(),
            primaryKeyName: $primaryKeyName,
            parentKeyName: $parentKeyName,
            childrenKeyName: $childrenKeyName
        );

        foreach ($nodes as $node) {
            self::buildTreeNodeItem($result, $node, $primaryKeyName, $titleKeyName, $childrenKeyName);
        }

        return $result;
    }

    /**
     * Get select array options.
     *
     * @return array<int|string, string>
     */
    public static function selectArray(?int $maxDepth = null): array
    {
        $result = [];

        $model = static::query()->getModel();

        [$primaryKeyName, $titleKeyName, $parentKeyName, $childrenKeyName] = [
            $model->getKeyName(),
            $model->determineTitleColumnName(),
            $model->determineParentColumnName(),
            static::defaultChildrenKeyName(),
        ];

        $nodes = Utils::buildNestedArray(
            nodes: collect(static::allNodes()),
            parentId: static::defaultParentKey(),
            primaryKeyName: $primaryKeyName,
            parentKeyName: $parentKeyName,
            childrenKeyName: $childrenKeyName
        );

        $rootLabel = __('filament-tree::filament-tree.root');
        $result[static::defaultParentKey() ?? -1] = is_string($rootLabel) ? $rootLabel : 'Root';

        foreach ($nodes as $node) {
            self::buildSelectArrayItem($result, $node, $primaryKeyName, $titleKeyName, $childrenKeyName, 1, $maxDepth);
        }

        return $result;
    }

    /**
     * @return Collection<int, static>
     */
    public static function allNodes(): Collection
    {
        return static::buildSortQuery()->get();
    }

    /**
     * @return Builder<static>
     */
    public static function buildSortQuery(): Builder
    {
        return static::query()->ordered();
    }

    /**
     * @param  array<int|string, mixed>  $final
     */
    public static function handleTranslatable(array &$final): void
    {
        static::traitHandleTranslatable($final, static::class);
    }

    /**
     * @param  array<int|string, string>  $final
     * @param  array<int|string, mixed>  $item
     */
    private static function buildSelectArrayItem(array &$final, array $item, string $primaryKeyName, string $titleKeyName, string $childrenKeyName, int $depth, ?int $maxDepth = null): void
    {
        if (! isset($item[$primaryKeyName])) {
            throw new InvalidArgumentException("Unset '{$primaryKeyName}' primary key.");
        }

        if ($maxDepth && $depth > $maxDepth) {
            return;
        }

        static::handleTranslatable($item);

        $key = $item[$primaryKeyName];
        if (! is_int($key) && ! is_string($key)) {
            $key = is_scalar($key) ? (string) $key : '';
        }
        $title = $item[$titleKeyName] ?? $item[$primaryKeyName];
        $title = is_scalar($title) ? (string) $title : '';
        $final[$key] = Str::padLeft($title, (str($title)->length() + ($depth * 3)), '-');

        $children = $item[$childrenKeyName] ?? [];
        if (is_array($children) && $children !== []) {
            foreach ($children as $child) {
                if (! is_array($child)) {
                    continue;
                }
                self::buildSelectArrayItem($final, $child, $primaryKeyName, $titleKeyName, $childrenKeyName, $depth + 1, $maxDepth);
            }
        }
    }

    /**
     * @param  array<int, array<int|string, mixed>>  $final
     * @param  array<int|string, mixed>  $item
     */
    private static function buildTreeNodeItem(array &$final, array $item, string $primaryKeyName, string $titleKeyName, string $childrenKeyName): void
    {
        if (! isset($item[$primaryKeyName])) {
            throw new InvalidArgumentException("Unset '{$primaryKeyName}' primary key.");
        }
        $pk = data_get($item, $primaryKeyName);
        $name = data_get($item, $titleKeyName);
        $children = [];

        $childItems = $item[$childrenKeyName] ?? [];
        if (is_array($childItems) && $childItems !== []) {
            foreach ($childItems as $child) {
                if (! is_array($child)) {
                    continue;
                }
                self::buildTreeNodeItem($children, $child, $primaryKeyName, $titleKeyName, $childrenKeyName);
            }
        }
        $final[] = [
            $primaryKeyName => $pk,
            $titleKeyName => $name,
            $childrenKeyName => $children,
        ];
    }
}
