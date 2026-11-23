<?php

namespace SolutionForest\FilamentTree\Concern;

use Filament\Actions\Action as FilamentActionsAction;
use Filament\Actions\Exceptions\ActionNotResolvableException;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use SolutionForest\FilamentTree\Actions\Action;
use SolutionForest\FilamentTree\Actions\ActionGroup;
use SolutionForest\FilamentTree\Contract\HasTree;

trait HasActions
{
    /**
     * @var array<string, Action|FilamentActionsAction>
     */
    protected array $cachedTreeToolbarActions = [];

    /**
     * @var array<string, Action|FilamentActionsAction>
     */
    protected array $cachedTreeActions = [];

    public function cacheHasActions(): void
    {
        $this->cachedTreeActions = [];
        $this->cachedTreeToolbarActions = [];

        /**
         * @param  array<int, Action|ActionGroup|FilamentActionsAction>  $actions
         * @param  array<string, mixed>  $extraArgs
         * @return array<string, Action|FilamentActionsAction>
         */
        $configuringTreeActions = function (array $actions, array $extraArgs = []): array {

            $configureResolvedAction = function (Action|ActionGroup|FilamentActionsAction $action) use ($extraArgs): Action|FilamentActionsAction {
                $arguments = [];
                foreach ($extraArgs as $key => $value) {
                    if (is_string($key)) {
                        $arguments[$key] = $value;
                    }
                }
                if ($arguments !== [] && method_exists($action, 'arguments')) {
                    $configured = $action->arguments($arguments);
                    if ($configured instanceof Action || $configured instanceof ActionGroup || $configured instanceof FilamentActionsAction) {
                        $action = $configured;
                    }
                }

                // Set tree on action
                if (method_exists($action, 'tree')) {
                    $configured = $action->tree($this->getCachedTree());
                    if ($configured instanceof ActionGroup || $configured instanceof FilamentActionsAction) {
                        $action = $configured;
                    }
                } elseif (method_exists($action, 'livewire')) {
                    $action = $action->livewire($this);
                }

                if (! $action instanceof FilamentActionsAction) {
                    throw new ActionNotResolvableException('Tree actions must resolve to a Filament action.');
                }

                return $action;
            };

            return collect($actions)
                ->whereInstanceOf([
                    ActionGroup::class,
                    Action::class,
                    FilamentActionsAction::class,
                ])
                ->flatMap(function (ActionGroup|Action|FilamentActionsAction $action): array {
                    if ($action instanceof ActionGroup) {
                        return $action->getFlatActions();
                    }

                    return [$action];
                })
                // Configure action
                ->map(function (Action|FilamentActionsAction $action): Action|FilamentActionsAction {
                    $this->configureTreeAction($action);

                    return $action;
                })
                // Key by action name (resolve used)
                ->mapWithKeys(fn (Action|FilamentActionsAction $action): array => [
                    $action->getName() => $configureResolvedAction($action),
                ])
                ->all();
        };

        $this->cachedTreeActions = $configuringTreeActions($this->getCachedTree()->getActions());
        $this->cachedTreeToolbarActions = $configuringTreeActions($this->getCachedTree()->getToolbarActions(), ['treeToolbar' => true]);

    }

    /**
     * @param  array<string, mixed>  $action
     * @param  array<int, FilamentActionsAction>  $parentActions
     */
    protected function resolveAction(array $action, array $parentActions): ?FilamentActionsAction
    {
        if ($this instanceof HasTree) {

            $resolvedAction = null;

            $context = is_array($action['context'] ?? null) ? $action['context'] : [];
            $arguments = is_array($action['arguments'] ?? null) ? $action['arguments'] : [];
            $name = $action['name'] ?? null;

            if (
                filled($context['tree'] ?? null) ||
                filled($arguments['treeToolbar'] ?? null)
            ) {

                if (! is_string($name) || $name === '') {
                    throw new ActionNotResolvableException('Action name is not specified.');
                }

                if (($arguments['treeToolbar'] ?? false) === true) {
                    $resolvedAction = $this->cachedTreeToolbarActions[$name] ?? null;
                } else {
                    $resolvedAction = $this->cachedTreeActions[$name] ?? null;
                }

                if ($resolvedAction instanceof FilamentActionsAction) {

                    $recordKey = $context['recordKey'] ?? null;
                    if (filled($recordKey) && (is_string($recordKey) || is_int($recordKey))) {
                        $record = $this->getTreeRecord((string) $recordKey);

                        $resolvedAction->getRootGroup()?->record($record) ?? $resolvedAction->record($record);
                    }

                    return $resolvedAction;
                }
            }

        }

        return parent::resolveAction($action, $parentActions);
    }

    protected function configureTreeAction(Action|FilamentActionsAction $action): void {}

    /**
     * @deprecated Use `callMountedAction()` instead.
     */
    public function callMountedTreeAction(?string $arguments = null): mixed
    {
        $parsed = $arguments !== null ? json_decode($arguments, true) : [];
        if (! is_array($parsed)) {
            $parsed = [];
        }

        $typed = [];
        foreach ($parsed as $key => $value) {
            if (is_string($key)) {
                $typed[$key] = $value;
            }
        }

        return $this->callMountedAction($typed);
    }

    /**
     * @deprecated Version 3.x.x
     */
    public function mountedTreeActionRecord(mixed $record): void {}

    /**
     * @param  array<string, mixed>  $arguments
     */
    public function mountTreeAction(string $name, ?string $record = null, array $arguments = []): mixed
    {
        return $this->mountAction($name, $arguments, context: [
            'tree' => true,
            'recordKey' => $record,
        ]);
    }

    /**
     * @deprecated Use `mountedActionShouldOpenModal()` instead.
     */
    public function mountedTreeActionShouldOpenModal(?Action $mountedAction = null): bool
    {
        return $this->mountedActionShouldOpenModal($mountedAction);
    }

    /**
     * @return array<string, Action|FilamentActionsAction>
     */
    public function getCachedTreeActions(): array
    {
        return $this->cachedTreeActions;
    }

    /**
     * @return array<string, Action|FilamentActionsAction>
     */
    public function getCachedTreeToolbarActions(): array
    {
        return $this->cachedTreeToolbarActions;
    }

    /**
     * @deprecated Use `getMountedAction()` instead.
     */
    public function getMountedTreeAction(?int $actionNestingIndex = null): ?FilamentActionsAction
    {
        return $this->getMountedAction($actionNestingIndex);
    }

    /**
     * @deprecated Use `mountedActionHasSchema()` instead.
     */
    public function mountedTreeActionHasForm(?Action $mountedAction = null): bool
    {
        return $this->mountedActionHasSchema($mountedAction);
    }

    /**
     * @deprecated Use `($mountedAction = $this->getMountedAction()) ? [$this->getMountedActionSchemaName() => $this->getMountedActionSchema(0, $mountedAction)] : []` instead.
     *
     * @return array<string, Schema>
     */
    protected function getHasActionsForms(): array
    {
        $mountedAction = $this->getMountedAction();
        if ($mountedAction === null) {
            return [];
        }

        $schema = $this->getMountedActionSchema(0, $mountedAction);
        if ($schema === null) {
            return [];
        }

        return [$this->getMountedActionSchemaName() => $schema];
    }

    /**
     * @deprecated Use `array_pop($this->mountedActions)` instead.
     */
    protected function popMountedTreeAction(): ?string
    {
        $mountedActions = $this->mountedActions ?? [];
        $action = array_pop($mountedActions);
        $this->mountedActions = $mountedActions;

        if (! is_array($action)) {
            return null;
        }

        $name = $action['name'] ?? null;

        return is_string($name) ? $name : null;
    }

    /**
     * @deprecated Version 3.x.x
     */
    protected function resetMountedTreeActionProperties(): void {}

    /**
     * @deprecated Use `unmountAction()` instead.
     */
    public function unmountTreeAction(bool $shouldCancelParentActions = true): void
    {
        $this->unmountAction($shouldCancelParentActions);
    }

    protected function cacheMountedTreeActionForm(): void {}

    /**
     * @deprecated Use `getMountedActionSchema()` instead.
     */
    protected function getMountedTreeActionForm(?int $actionNestingIndex = null, ?Action $mountedAction = null): ?Schema
    {
        return $this->getMountedActionSchema($actionNestingIndex, $mountedAction);
    }

    /**
     * @deprecated Use `getMountedAction()?->getRecord()?->getKey()` instead.
     */
    public function getMountedTreeActionRecordKey(): int|string|null
    {
        $record = $this->getMountedAction()?->getRecord();
        if (! $record instanceof Model) {
            return null;
        }

        $key = $record->getKey();

        return is_int($key) || is_string($key) ? $key : null;
    }

    /**
     * @deprecated Use `getMountedAction()?->getRecord()` instead.
     */
    public function getMountedTreeActionRecord(): ?Model
    {
        $record = $this->getMountedAction()?->getRecord();

        return $record instanceof Model ? $record : null;
    }

    /**
     * @param  string | array<string>  $name
     */
    public function getCachedTreeAction(string|array $name): ?Action
    {
        if (is_string($name) && str($name)->contains('.')) {
            $name = explode('.', $name);
        }

        if (is_array($name)) {
            $firstName = array_shift($name);

            $name = $firstName;
        }

        if (! is_string($name)) {
            return null;
        }

        $action = $this->findTreeAction($name);

        if (! $action instanceof Action) {
            return null;
        }

        return $action->record($this->getMountedAction()?->getRecord());
    }

    protected function findTreeAction(string $name): Action|FilamentActionsAction|null
    {
        $actions = $this->getCachedTreeActions();

        $action = $actions[$name] ?? null;

        if ($action) {
            return $action;
        }

        return $this->getCachedTreeToolbarActions()[$name] ?? null;
    }

    /**
     * @deprecated Version 3.x.x
     */
    protected function closeTreeActionModal(): void {}

    /**
     * @deprecated Version 3.x.x
     */
    protected function openTreeActionModal(): void {}

    /**
     * Action for each record
     *
     * @return array<int, Action|ActionGroup|FilamentActionsAction>
     */
    protected function getTreeActions(): array
    {
        return [];
    }

    /**
     * @return array<int, Action|ActionGroup|FilamentActionsAction>
     */
    protected function getTreeToolbarActions(): array
    {
        return [];
    }

    protected function getTreeActionsPosition(): ?string
    {
        return null;
    }
}
