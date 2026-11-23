<?php

namespace SolutionForest\FilamentTree\Forms\Components;

use Closure;
use Filament\Forms\Components\Field;
use Filament\Schemas\Components\Concerns\BelongsToModel;
use Filament\Schemas\Components\Concerns\HasState;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use RuntimeException;
use Throwable;

class Tree extends Field
{
    use BelongsToModel;
    use HasState;

    protected string $view = 'filament-tree::forms.tree';

    /**
     * @var array<int|string, mixed>|Closure|null
     */
    protected Closure|array|null $nodes = null;

    protected string|Closure|null $keyColumn = null;

    protected string|Closure|null $titleColumn = null;

    protected string|Closure|null $childrenColumn = null;

    /**
     * @var Collection<string, Model>|null
     */
    protected ?Collection $cachedExistingRecords = null;

    protected string|Closure|null $relationship = null;

    protected ?Closure $modifyRelationshipQueryUsing = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->default([]);

        $this->afterStateHydrated(function (Tree $component, mixed $state): void {
            if (! is_array($state)) {
                $state = [];
            }

            $component->state($state);
        });
    }

    /**
     * @return array<int|string, mixed>
     */
    public function getNodes(): array
    {
        $result = $this->evaluate($this->nodes) ?? [];

        if (is_array($result) && $result === [] && $this->hasRelationship()) {
            try {
                $relationship = $this->getRelationship();
                if ($relationship instanceof BelongsToMany) {
                    $relatedModel = $relationship->getRelated();
                    if (method_exists($relatedModel, 'treeNodes')) {
                        $treeNodes = call_user_func([$relatedModel, 'treeNodes']);
                        if (is_array($treeNodes) || $treeNodes instanceof Arrayable) {
                            $result = $treeNodes;
                        }
                    }
                }
            } catch (Throwable $th) {
                //
            }
        }

        if ($result instanceof Arrayable) {
            return $result->toArray();
        }

        return is_array($result) ? $result : [];
    }

    public function getKeyColumn(): ?string
    {
        $column = $this->evaluate($this->keyColumn);

        return is_string($column) ? $column : null;
    }

    public function getTitleColumn(): ?string
    {
        $column = $this->evaluate($this->titleColumn);

        return is_string($column) ? $column : null;
    }

    public function getChildrenColumn(): ?string
    {
        $column = $this->evaluate($this->childrenColumn);

        return is_string($column) ? $column : null;
    }

    public function getNodeLabel(string $uuid): ?string
    {
        $schema = $this->getChildSchema($uuid);
        if ($schema === null) {
            return null;
        }

        $label = data_get($schema->getRawState(), $this->getTitleColumn() ?? 'title');

        if ($label === null) {
            return null;
        }

        return is_scalar($label) ? (string) $label : null;
    }

    /**
     * @return array<string, array{id: string, label: mixed, children: array<string, mixed>}>
     */
    public function getOptions(): array
    {
        return $this->getNodeOptions($this->getNodes());
    }

    /**
     * @return BelongsToMany<Model, Model>|null
     */
    public function getRelationship(): ?BelongsToMany
    {
        if (! $this->hasRelationship()) {
            return null;
        }

        $model = $this->getModelInstance();
        $name = $this->getRelationshipName();
        if ($model === null || ! is_string($name) || $name === '') {
            return null;
        }

        $relationship = $model->{$name}();

        return $relationship instanceof BelongsToMany ? $relationship : null;
    }

    public function getRelationshipName(): ?string
    {
        $name = $this->evaluate($this->relationship);

        return is_string($name) ? $name : null;
    }

    /**
     * @return Collection<string, Model>
     */
    public function getCachedExistingRecords(): Collection
    {
        if ($this->cachedExistingRecords) {
            return $this->cachedExistingRecords;
        }

        $relationship = $this->getRelationship();
        if ($relationship === null) {
            return $this->cachedExistingRecords = new Collection;
        }

        $relationshipQuery = $relationship->getQuery();

        $relationshipQuery->select([
            $relationship->getTable().'.*',
            $relationshipQuery->getModel()->getTable().'.*',
        ]);

        if ($this->modifyRelationshipQueryUsing) {
            $modifiedQuery = $this->evaluate($this->modifyRelationshipQueryUsing, [
                'query' => $relationshipQuery,
            ]) ?? $relationshipQuery;
            $relationshipQuery = $modifiedQuery instanceof Builder ? $modifiedQuery : $relationshipQuery;
        }

        $relatedKeyName = $relationship->getRelated()->getKeyName();

        $records = $relationshipQuery->get()->mapWithKeys(
            function (Model $item) use ($relatedKeyName): array {
                $key = $item->getAttribute($relatedKeyName);
                if (! is_scalar($key)) {
                    $key = $item->getKey();
                }

                return [is_scalar($key) ? (string) $key : '' => $item];
            },
        );

        return $this->cachedExistingRecords = new Collection($records->all());
    }

    /**
     * @param  Closure|array<int|string, mixed>|Arrayable<int|string, mixed>  $nodes
     */
    public function nodes(Closure|array|Arrayable $nodes): static
    {
        if ($nodes instanceof Arrayable) {
            $this->nodes = $nodes->toArray();
        } else {
            $this->nodes = $nodes;
        }

        return $this;
    }

    public function keyColumn(string $keyColumn): static
    {
        $this->keyColumn = $keyColumn;

        return $this;
    }

    public function titleColumn(string $titleColumn): static
    {
        $this->titleColumn = $titleColumn;

        return $this;
    }

    public function childrenColumn(string $childrenColumn): static
    {
        $this->childrenColumn = $childrenColumn;

        return $this;
    }

    public function relationship(string|Closure $relationshipName, ?Closure $callback = null): static
    {
        $this->relationship = $relationshipName;
        $this->modifyRelationshipQueryUsing = $callback;

        $this->afterStateHydrated(null);

        $this->loadStateFromRelationshipsUsing(static function (Tree $component, mixed $state): void {
            $component->clearCachedExistingRecords();

            $component->fillFromRelationship();
        });

        $this->saveRelationshipsUsing(static function (Tree $component, Model $record, mixed $state): void {
            if (! is_array($state)) {
                $state = [];
            }

            $relationship = $component->getRelationship();
            if ($relationship === null) {
                return;
            }

            $existingRecords = $component->getCachedExistingRecords();
            $existingRecordKeys = $existingRecords->pluck($relationship->getRelated()->getKeyName())->toArray();

            $recordsToDetach = collect($existingRecordKeys)->filter(fn (mixed $keyToDetach): bool => ! in_array($keyToDetach, $state));

            $recordsToAttach = collect($state)->filter(fn (mixed $keyToAttach): bool => ! in_array($keyToAttach, $existingRecordKeys));

            $relationship->detach($recordsToDetach);
            $relationship->attach($recordsToAttach);
        });

        $this->dehydrated(false);

        return $this;
    }

    public function clearCachedExistingRecords(): void
    {
        $this->cachedExistingRecords = null;
    }

    /**
     * @return class-string<Model>
     */
    protected function getRelatedModel(): string
    {
        $relationship = $this->getRelationship();
        if ($relationship === null) {
            throw new RuntimeException('A relationship is required to determine the related model.');
        }

        return $relationship->getModel()::class;
    }

    public function hasRelationship(): bool
    {
        return filled($this->getRelationshipName());
    }

    public function fillFromRelationship(): void
    {
        $this->state(
            array_keys($this->getStateFromRelatedRecords($this->getCachedExistingRecords())),
        );
    }

    /**
     * @param  Collection<string, Model>  $records
     * @return array<string, array<string, mixed>>
     */
    protected function getStateFromRelatedRecords(Collection $records): array
    {
        if (! $records->count()) {
            return [];
        }

        $livewire = $this->getLivewire();
        $activeLocale = method_exists($livewire, 'getActiveFormLocale') ? $livewire->getActiveFormLocale() : null;
        $activeLocale = is_string($activeLocale) ? $activeLocale : null;

        $states = [];
        foreach ($records as $key => $record) {
            $state = $record->attributesToArray();

            if ($activeLocale && method_exists($record, 'getTranslatableAttributes') && method_exists($record, 'getTranslation')) {
                $attributes = $record->getTranslatableAttributes();
                if (is_iterable($attributes)) {
                    foreach ($attributes as $attribute) {
                        if (! is_string($attribute)) {
                            continue;
                        }

                        $state[$attribute] = $record->getTranslation($attribute, $activeLocale);
                    }
                }
            }

            $states[(string) $key] = $state;
        }

        return $states;
    }

    /**
     * @param  array<int|string, mixed>  $options
     * @return array<string, array{id: string, label: mixed, children: array<string, mixed>}>
     */
    private function getNodeOptions(array $options): array
    {
        return collect($options)
            ->mapWithKeys(function (mixed $item, mixed $key): array {
                if (! is_array($item)) {
                    return [];
                }

                $id = data_get($item, $this->getKeyColumn() ?? 'id');
                if (is_int($id) || is_string($id) || is_float($id) || is_bool($id)) {
                    $id = (string) $id;
                } else {
                    $id = (string) $key;
                }
                $children = data_get($item, $this->getChildrenColumn() ?? 'children') ?? [];

                return [$id => [
                    'id' => $id,
                    'label' => data_get($item, $this->getTitleColumn() ?? 'title'),
                    'children' => $this->getNodeOptions(is_array($children) ? $children : []),
                ]];
            })
            ->all();
    }

    /**
     * @param  array<int|string, mixed>  $state
     * @return array<int, mixed>
     */
    private function getNodeState(array $state): array
    {
        $final = [];

        foreach ($state as $key => $childOrKey) {
            if (is_array($childOrKey)) {
                $final = array_merge($final, [$key], $this->getNodeState($childOrKey));
            } else {
                $final = array_merge($final, [$childOrKey]);
            }
        }

        return $final;
    }

    /**
     * @param  array<int|string, mixed>  $state
     * @param  array<int|string, mixed>  $options
     * @return array<string, mixed>
     */
    private function formatNodeState(array $state, array $options): array
    {
        $final = [];

        foreach ($options as $value => $item) {
            if (in_array($value, $state)) {
                $children = is_array($item) ? (data_get($item, 'children', []) ?? []) : [];
                $final[(string) $value] = $this->formatNodeState($state, is_array($children) ? $children : []);
            }
        }

        return $final;
    }
}
