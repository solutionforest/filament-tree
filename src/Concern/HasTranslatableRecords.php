<?php

namespace SolutionForest\FilamentTree\Concern;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

trait HasTranslatableRecords
{
    use HasRecords {
        HasRecords::getRecords as traitGetRecords;
        HasRecords::resolveTreeRecord as traitResolveTreeRecord;
    }

    /**
     * @return Collection<int, Model>|null
     */
    public function getRecords(): ?Collection
    {
        $records = $this->traitGetRecords();
        if ($records) {
            foreach ($records as $record) {
                $this->updateModelTranslation($record);
            }
        }

        return $records;
    }

    protected function resolveTreeRecord(?string $key): ?Model
    {
        $record = $this->traitResolveTreeRecord($key);

        $this->updateModelTranslation($record);

        return $record;
    }

    private function updateModelTranslation(?Model $record = null): void
    {
        if ($record === null) {
            return;
        }

        if (method_exists($record, 'setLocale') && $activeLocale = $this->getActiveLocale()) {
            $record->setLocale($activeLocale);
        }

        foreach ($record->getRelations() as $item) {
            if ($item instanceof Model) {
                $this->updateModelTranslation($item);

                continue;
            }

            if ($item instanceof Arrayable) {
                $item = $item->toArray();
            }

            if (! is_iterable($item)) {
                continue;
            }

            foreach ($item as $relationRecord) {
                if ($relationRecord instanceof Model) {
                    $this->updateModelTranslation($relationRecord);
                }
            }
        }
    }
}
