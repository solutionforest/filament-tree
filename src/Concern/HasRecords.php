<?php

namespace SolutionForest\FilamentTree\Concern;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection as SupportCollection;
use Livewire\Attributes\On;
use SolutionForest\FilamentTree\Support\Utils;

trait HasRecords
{
    /**
     * @var Collection<int, Model>|null
     */
    protected ?Collection $records = null;

    /**
     * @return Collection<int, Model>|null
     */
    #[On('refreshTree')]
    public function getRecords(): ?Collection
    {
        if ($this->records) {
            return $this->records;
        }

        return $this->records = $this->getSortedQuery()->get();
    }

    public function getTreeRecord(?string $key): ?Model
    {
        return $this->resolveTreeRecord($key);
    }

    protected function resolveTreeRecord(?string $key): ?Model
    {
        if ($key === null) {
            return null;
        }

        return $this->getSortedQuery()->find($key);
    }

    /**
     * @return SupportCollection<int, Model>
     */
    public function getRootLayerRecords(): SupportCollection
    {
        $records = $this->getRecords() ?? new Collection;

        return $records->filter(function (Model $record): bool {
            if (method_exists($record, 'isRoot')) {
                return (bool) $record->isRoot();
            }

            return $record->getAttributeValue(Utils::determineParentColumnName($record)) == Utils::defaultParentId();
        });
    }

    /**
     * @return Builder<Model>
     */
    protected function getSortedQuery(): Builder
    {
        $query = $this->getWithRelationQuery();
        if (method_exists($this->getModel(), 'scopeOrdered')) {
            $scoped = $query->scopes(['ordered']);

            return $scoped instanceof Builder ? $scoped : $query;
        }

        return $query;
    }

    /**
     * @return Builder<Model>
     */
    protected function getWithRelationQuery(): Builder
    {
        $query = $this->getTreeQuery();
        if (method_exists($this->getModel(), 'children')) {
            return $query->with('children');
        }

        return $query;
    }

    /**
     * @return Builder<Model>
     */
    protected function getTreeQuery(): Builder
    {
        return $this->getModel()::query();
    }
}
