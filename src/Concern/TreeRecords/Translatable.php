<?php

namespace SolutionForest\FilamentTree\Concern\TreeRecords;

use Filament\Actions\CreateAction;
use Illuminate\Database\Eloquent\Model;
use SolutionForest\FilamentTree\Actions\EditAction;
use SolutionForest\FilamentTree\Actions\ViewAction;
use SolutionForest\FilamentTree\Concern\HasTranslatableRecords;

trait Translatable
{
    use HasActiveLocaleSwitcher;
    use HasTranslatableRecords;

    public function mountTranslatable(): void
    {
        $this->setActiveLocale();
    }

    public function getActiveLocale(): ?string
    {
        return $this->activeLocale;
    }

    protected function setActiveLocale(): void
    {
        $locale = method_exists($this, 'getDefaultTranslatableLocale')
            ? $this->getDefaultTranslatableLocale()
            : app()->getLocale();

        $this->activeLocale = is_string($locale) ? $locale : null;
    }

    public function hydrateTranslatable(): void
    {
        //
    }

    public function dehydrateTranslatable(): void
    {
        //
    }

    protected function afterConfiguredCreateAction(CreateAction $action): CreateAction
    {
        /** @var CreateAction $action */
        $action = parent::afterConfiguredCreateAction($action);

        $modelClass = $action->getModel();
        $action->using(function (array $data, mixed $livewire) use ($modelClass): Model {
            if ($modelClass === null) {
                throw new \RuntimeException('A model class is required to create a translatable tree record.');
            }

            $record = null;
            if (is_object($livewire) && method_exists($livewire, 'makeFilamentTranslatableContentDriver')) {
                $driver = $livewire->makeFilamentTranslatableContentDriver();
                if (is_object($driver) && method_exists($driver, 'makeRecord')) {
                    $record = $driver->makeRecord($modelClass, $data);
                }
            } elseif (class_exists('Filament\\SpatieLaravelTranslatableContentDriver')) {
                $driver = app('Filament\\SpatieLaravelTranslatableContentDriver');
                if (is_object($driver) && method_exists($driver, 'makeRecord')) {
                    $record = $driver->makeRecord($modelClass, $data);
                }
            }

            if (! $record instanceof Model) {
                $modelInstance = app($modelClass);
                if (! $modelInstance instanceof Model) {
                    throw new \RuntimeException('Unable to resolve the translatable tree model.');
                }

                if (method_exists($modelInstance, 'getTranslatableAttributes')) {
                    $attributes = $modelInstance->getTranslatableAttributes();
                    if (is_iterable($attributes)) {
                        foreach ($attributes as $attr) {
                            if (! is_string($attr)) {
                                continue;
                            }

                            $current = $data[$attr] ?? null;
                            $translations = [$this->getActiveLocale() => $current];
                            if ($this->getActiveLocale() !== app()->getFallbackLocale()) {
                                $translations[app()->getFallbackLocale()] = $current;
                            }
                            $data[$attr] = $translations;
                        }
                    }
                }

                $record = new $modelClass;
                $record->fill(self::stringKeyed($data));
            }

            $record->save();

            return $record;
        });

        return $action;
    }

    protected function afterConfiguredEditAction(EditAction $action): EditAction
    {
        /** @var EditAction $action */
        $action = parent::afterConfiguredEditAction($action);

        $action->mutateRecordDataUsing(function (array $data, Model $record) {
            return $this->mutateRecordData($data, $record);
        });

        $action->using(function (array $data, Model $record, mixed $action, mixed $livewire): void {
            $updated = false;
            if (is_object($livewire) && method_exists($livewire, 'makeFilamentTranslatableContentDriver')) {
                $driver = $livewire->makeFilamentTranslatableContentDriver();
                if (is_object($driver) && method_exists($driver, 'updateRecord')) {
                    $driver->updateRecord($record, $data);
                    $updated = true;
                }
            } elseif (class_exists('Filament\\SpatieLaravelTranslatableContentDriver')) {
                $driver = app('Filament\\SpatieLaravelTranslatableContentDriver');
                if (is_object($driver) && method_exists($driver, 'updateRecord')) {
                    $driver->updateRecord($record, $data);
                    $updated = true;
                }
            }

            if ($updated) {
                return;
            }

            // Preventing filament action not mutating the data before save
            if (is_object($action) && method_exists($action, 'getMutateFormDataBeforeSave') && method_exists($action, 'evaluate')) {
                $mutated = $action->evaluate($action->getMutateFormDataBeforeSave(), ['data' => $data]);
                if (is_array($mutated)) {
                    $data = $mutated;
                }
            }

            $record->fill(self::stringKeyed($data));
            if (method_exists($record, 'setTranslation') &&
                method_exists($record, 'getTranslatableAttributes')
            ) {
                $attributes = $record->getTranslatableAttributes();
                if (is_iterable($attributes)) {
                    foreach ($attributes as $attr) {
                        if (! is_string($attr)) {
                            continue;
                        }
                        $record->setTranslation($attr, $this->getActiveLocale(), $data[$attr] ?? null);
                    }
                }
            }
            $record->save();
        });

        return $action;
    }

    protected function afterConfiguredViewAction(ViewAction $action): ViewAction
    {
        /** @var ViewAction $action */
        $action = parent::afterConfiguredViewAction($action);

        $action->mutateRecordDataUsing(function (array $data, Model $record) {
            return $this->mutateRecordData($data, $record);
        });

        return $action;
    }

    /**
     * @param  array<int|string, mixed>  $data
     * @return array<string, mixed>
     */
    private function mutateRecordData(array $data, Model $record): array
    {
        $data = self::stringKeyed($data);

        if (method_exists($record, 'getTranslatableAttributes')) {
            $attributes = $record->getTranslatableAttributes();
            if (is_iterable($attributes)) {
                foreach ($attributes as $attr) {
                    if (! is_string($attr)) {
                        continue;
                    }
                    $data[$attr] = $record->getAttributeValue($attr);
                }
            }
        }

        return $data;
    }

    /**
     * @param  array<int|string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function stringKeyed(array $data): array
    {
        $keyed = [];
        foreach ($data as $key => $value) {
            if (is_string($key)) {
                $keyed[$key] = $value;
            }
        }

        return $keyed;
    }
}
