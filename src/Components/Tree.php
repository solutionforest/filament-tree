<?php

namespace SolutionForest\FilamentTree\Components;

use Filament\Actions\Action as FilamentActionsAction;
use Filament\Actions\ActionGroup as FilamentActionsActionGroup;
use Filament\Support\Components\ViewComponent;
use Illuminate\Database\Eloquent\Model;
use SolutionForest\FilamentTree\Actions\Action;
use SolutionForest\FilamentTree\Actions\ActionGroup;
use SolutionForest\FilamentTree\Concern\BelongsToLivewire;
use SolutionForest\FilamentTree\Contract\HasTree;
use SolutionForest\FilamentTree\Support\Utils;

class Tree extends ViewComponent
{
    use BelongsToLivewire;

    protected string $view = 'filament-tree::components.tree.index';

    protected string $viewIdentifier = 'tree';

    protected int $maxDepth = 999;

    /**
     * @var array<int, Action|ActionGroup|FilamentActionsAction|FilamentActionsActionGroup>
     */
    protected array $actions = [];

    /**
     * @var array<int, Action|ActionGroup|FilamentActionsAction|FilamentActionsActionGroup>
     */
    protected array $toolbarActions = [];

    public const LOADING_TARGETS = ['activeLocale'];

    public function __construct(HasTree $livewire)
    {
        $this->livewire($livewire);
    }

    public static function make(HasTree $livewire): static
    {
        $result = new static($livewire); // @phpstan-ignore new.static (public factory used by component subclasses)

        $result->configure();

        return $result;
    }

    public function maxDepth(int $maxDepth): static
    {
        $this->maxDepth = $maxDepth;

        return $this;
    }

    /**
     * @param  array<int, Action|ActionGroup|FilamentActionsAction|FilamentActionsActionGroup>  $actions
     */
    public function actions(array $actions): static
    {
        $this->actions = $actions;

        return $this;
    }

    /**
     * @param  array<int, Action|ActionGroup|FilamentActionsAction|FilamentActionsActionGroup>  $actions
     */
    public function toolbarActions(array $actions): static
    {
        $this->toolbarActions = $actions;

        return $this;
    }

    public function getMaxDepth(): int
    {
        return $this->maxDepth;
    }

    /**
     * @return array<int, Action|ActionGroup|FilamentActionsAction|FilamentActionsActionGroup>
     */
    public function getActions(): array
    {
        return $this->actions;
    }

    public function getAction(string $name): Action|ActionGroup|FilamentActionsAction|FilamentActionsActionGroup|null
    {
        foreach ($this->actions as $action) {
            if ($action instanceof FilamentActionsActionGroup) {
                $groupedAction = $action->getFlatActions()[$name] ?? null;
                if ($groupedAction) {
                    return $groupedAction;
                }

                continue;
            }

            if ($action->getName() === $name) {
                return $action;
            }
        }

        return null;
    }

    /**
     * @return array<int, Action|ActionGroup|FilamentActionsAction|FilamentActionsActionGroup>
     */
    public function getToolbarActions(): array
    {
        return $this->toolbarActions;
    }

    public function getToolbarAction(string $name): Action|ActionGroup|FilamentActionsAction|FilamentActionsActionGroup|null
    {
        foreach ($this->toolbarActions as $action) {
            if ($action instanceof FilamentActionsActionGroup) {
                $groupedAction = $action->getFlatActions()[$name] ?? null;
                if ($groupedAction) {
                    return $groupedAction;
                }

                continue;
            }

            if ($action->getName() === $name) {
                return $action;
            }
        }

        return null;
    }

    /**
     * @return class-string<Model>
     */
    public function getModel(): string
    {
        return $this->getLivewire()->getModel();
    }

    public function getRecordKey(?Model $record): ?string
    {
        if (! $record) {
            return null;
        }

        $key = $record->getAttributeValue($record->getKeyName());

        if ($key === null) {
            return null;
        }

        return is_scalar($key) ? (string) $key : null;
    }

    public function getParentKey(?Model $record): ?string
    {
        if (! $record) {
            return null;
        }

        $key = $record->getAttributeValue(Utils::determineParentColumnName($record));

        if ($key === null) {
            return null;
        }

        return is_scalar($key) ? (string) $key : null;
    }
}
