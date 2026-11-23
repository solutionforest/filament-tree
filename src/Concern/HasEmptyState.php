<?php

namespace SolutionForest\FilamentTree\Concern;

use Closure;
use Illuminate\Contracts\View\View;
use SolutionForest\FilamentTree\Actions\Action;

trait HasEmptyState
{
    /**
     * @var array<string, Action>
     */
    protected array $cachedTreeEmptyStateActions = [];

    public function cacheTreeEmptyStateActions(): void
    {
        $actions = Action::configureUsing(
            Closure::fromCallable([$this, 'configureTreeAction']),
            fn (): array => $this->getTreeEmptyStateActions(),
        );

        $this->cachedTreeEmptyStateActions = [];

        if (! is_array($actions)) {
            return;
        }

        foreach ($actions as $action) {
            if (! $action instanceof Action) {
                continue;
            }

            $action->tree($this->getCachedTree());

            $this->cachedTreeEmptyStateActions[$action->getName()] = $action;
        }
    }

    /**
     * @return array<string, Action>
     */
    public function getCachedTreeEmptyStateActions(): array
    {
        return $this->cachedTreeEmptyStateActions;
    }

    public function getCachedTreeEmptyStateAction(string $name): ?Action
    {
        return $this->getCachedTreeEmptyStateActions()[$name] ?? null;
    }

    protected function getTreeEmptyState(): ?View
    {
        return null;
    }

    /**
     * @return array<Action>
     */
    protected function getTreeEmptyStateActions(): array
    {
        return [];
    }

    protected function getTreeEmptyStateDescription(): ?string
    {
        return null;
    }

    protected function getTreeEmptyStateHeading(): ?string
    {
        return null;
    }

    protected function getTreeEmptyStateIcon(): ?string
    {
        return null;
    }
}
