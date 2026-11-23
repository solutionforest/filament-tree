<?php

namespace SolutionForest\FilamentTree\Concern;

use Closure;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use SolutionForest\FilamentTree\Components\Tree;
use SolutionForest\FilamentTree\Support\Utils;

trait InteractWithTree
{
    use HasActions;
    use HasEmptyState;
    use HasHeading;
    use HasRecords;

    protected Tree $tree;

    public function bootInteractWithTree(): void
    {
        $tree = Tree::configureUsing(
            Closure::fromCallable([static::class, 'tree']),
            fn (): Tree => $this->makeTree()
                ->maxDepth(static::getMaxDepth())
        );

        $this->tree = $tree instanceof Tree
            ? $tree
            : $this->makeTree()->maxDepth(static::getMaxDepth());

        // Fill actions and toolbar actions if not set in the tree configurator
        if (empty($this->tree->getActions())) {
            $this->tree->actions($this->getTreeActions());
        }
        if (empty($this->tree->getToolbarActions())) {
            $this->tree->toolbarActions($this->getTreeToolbarActions());
        }
    }

    public function mountInteractsWithTree(): void {}

    protected function getCachedTree(): Tree
    {
        return $this->tree;
    }

    /**
     * @deprecated Use makeTree() instead.
     */
    protected function getTree(): Tree
    {
        return $this->makeTree();
    }

    protected function makeTree(): Tree
    {
        return Tree::make($this);
    }

    public function getTreeRecordTitle(?Model $record = null): string
    {
        if (! $record) {
            return '';
        }

        $title = $record->getAttributeValue(Utils::determineTitleColumnName($record));

        return $title === null ? '' : (is_scalar($title) ? (string) $title : '');
    }

    public function getTreeRecordDescription(?Model $record = null): string|HtmlString|null
    {
        return null;
    }

    public function getTreeRecordIcon(?Model $record = null): ?string
    {
        if (! $record) {
            return null;
        }

        $icon = $record->getAttributeValue(Utils::determineIconColumnName($record));

        return is_string($icon) ? $icon : null;
    }

    public function getRecordKey(?Model $record): ?string
    {
        return $this->getCachedTree()->getRecordKey($record);
    }

    public function getParentKey(?Model $record): ?string
    {
        return $this->getCachedTree()->getParentKey($record);
    }

    public function getNodeCollapsedState(?Model $record = null): bool
    {
        return false;
    }

    public function getTreeRootLevelKey(): null|string|int
    {
        return Utils::defaultParentId();
    }

    /**
     * Update the tree list.
     *
     * @param  array<int|string, mixed>|null  $list
     * @return array{reload: bool}
     */
    public function updateTree(?array $list = null): array
    {
        $needReload = false;
        if ($list) {
            $records = $this->getRecords()?->keyBy(function (Model $record): int|string {
                $key = $record->getAttributeValue($record->getKeyName());

                return is_int($key) || is_string($key) ? $key : (is_scalar($key) ? (string) $key : '');
            }) ?? collect();

            $unnestedArr = [];
            $defaultParentId = $this->getTreeRootLevelKey();

            $this->unnestArray($unnestedArr, $list, $defaultParentId);

            foreach ($unnestedArr as $id => $data) {
                $model = $records->get($id);
                if (! $model instanceof Model) {
                    continue;
                }

                [$newParentId, $newOrder] = [$data['parent_id'], $data['order']];
                $parentColumnName = Utils::determineParentColumnName($model);
                $orderColumnName = Utils::determineOrderColumnName($model);
                $newParentId = $newParentId === $defaultParentId
                    ? Utils::defaultParentKey($model)
                    : $newParentId;

                $model->{$parentColumnName} = $newParentId;
                $model->{$orderColumnName} = $newOrder;
                if ($model->isDirty([$parentColumnName, $orderColumnName])) {
                    $model->save();

                    $needReload = true;
                }
            }
        }
        if ($needReload) {

            Notification::make()
                ->success()
                ->title(__('filament-actions::edit.single.notifications.saved.title'))
                ->send();

            // Reload data
            $this->dispatch('refreshTree');
        }

        return ['reload' => $needReload];
    }

    /**
     * Unnesting the tree array.
     *
     * @param  array<int|string, array{parent_id: mixed, order: int}>  $result
     * @param  array<int|string, mixed>  $current
     */
    private function unnestArray(array &$result, array $current, mixed $parent): void
    {
        foreach ($current as $index => $item) {
            if (! is_array($item)) {
                continue;
            }

            $key = data_get($item, 'id');
            if (! is_int($key) && ! is_string($key)) {
                continue;
            }

            $result[$key] = [
                'parent_id' => $parent,
                'order' => is_int($index) ? $index + 1 : 1,
            ];
            $children = $item['children'] ?? null;
            if (is_array($children) && $children !== []) {
                $this->unnestArray($result, $children, $key);
            }
        }
    }
}
