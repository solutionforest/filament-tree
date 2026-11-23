<?php

namespace SolutionForest\FilamentTree\Actions;

use Filament\Actions\Action as FilamentAction;
use Filament\Actions\ActionGroup as BaseActionGroup;
use SolutionForest\FilamentTree\Components\Tree;
use SolutionForest\FilamentTree\Concern\Actions\HasTree;

class ActionGroup extends BaseActionGroup implements HasTree
{
    /**
     * @return array<string, FilamentAction>
     */
    public function getActions(): array
    {
        $actions = [];

        foreach ($this->actions as $action) {
            if ($action instanceof BaseActionGroup) {
                foreach ($action->getActions() as $name => $groupedAction) {
                    if (! $groupedAction instanceof FilamentAction) {
                        continue;
                    }

                    $actions[(string) $name] = $groupedAction->record($this->getRecord());
                }

                continue;
            }

            $actions[$action->getName()] = $action->grouped()->record($this->getRecord());
        }

        return $actions;
    }

    public function tree(Tree $tree): static
    {
        foreach ($this->actions as $action) {
            if (! $action instanceof HasTree) {
                continue;
            }

            $action->tree($tree);
        }

        return $this;
    }
}
