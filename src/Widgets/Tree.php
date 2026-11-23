<?php

namespace SolutionForest\FilamentTree\Widgets;

use Filament\Actions\Action as FilamentActionsAction;
use Filament\Actions\ActionGroup as FilamentActionsActionGroup;
use Filament\Actions\CreateAction as FilamentActionsCreateAction;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Filament\Support\Contracts\TranslatableContentDriver;
use Illuminate\Database\Eloquent\Model;
use RuntimeException;
use SolutionForest\FilamentTree\Actions\Action;
use SolutionForest\FilamentTree\Actions\ActionGroup;
use SolutionForest\FilamentTree\Actions\CreateAction;
use SolutionForest\FilamentTree\Actions\DeleteAction;
use SolutionForest\FilamentTree\Actions\EditAction;
use SolutionForest\FilamentTree\Actions\ViewAction;
use SolutionForest\FilamentTree\Components\Tree as TreeComponent;
use SolutionForest\FilamentTree\Concern\InteractWithTree;
use SolutionForest\FilamentTree\Contract\HasTree;

class Tree extends BaseWidget implements HasTree
{
    use InteractWithTree;

    /**
     * @var view-string
     */
    protected string $view = 'filament-tree::widgets.tree';

    /**
     * @var int|string|array<string, int|null>
     */
    protected int|string|array $columnSpan = 'full';

    /**
     * @var class-string<Model>
     */
    protected static string $model;

    protected static int $maxDepth = 2;

    public static function getMaxDepth(): int
    {
        return static::$maxDepth;
    }

    public static function tree(TreeComponent $tree): TreeComponent
    {
        return $tree;
    }

    /**
     * @return class-string<Model>
     */
    public function getModel(): string
    {
        if (! isset(static::$model)) {
            throw new RuntimeException('The ['.static::class.'] tree widget does not have a [$model] defined.');
        }

        return static::$model;
    }

    /**
     * @return class-string<Model>|Model|null
     */
    protected function getFormModel(): Model|string|null
    {
        return $this->getModel();
    }

    /**
     * @return array<Component|FilamentActionsAction|FilamentActionsActionGroup>
     */
    protected function getFormSchema(): array
    {
        return [];
    }

    /**
     * @return array<Component|FilamentActionsAction|FilamentActionsActionGroup>
     */
    protected function getCreateFormSchema(): array
    {
        return [];
    }

    /**
     * @return array<Component|FilamentActionsAction|FilamentActionsActionGroup>
     */
    protected function getViewFormSchema(): array
    {
        return [];
    }

    /**
     * @return array<Component|FilamentActionsAction|FilamentActionsActionGroup>
     */
    protected function getEditFormSchema(): array
    {
        return [];
    }

    /**
     * @return array<int, Action|ActionGroup|FilamentActionsAction>
     */
    protected function getTreeActions(): array
    {
        return array_merge(
            ($this->hasEditAction() ? [$this->getEditAction()] : []),
            ($this->hasViewAction() ? [$this->getViewAction()] : []),
            ($this->hasDeleteAction() ? [$this->getDeleteAction()] : []),
        );
    }

    protected function configureTreeAction(Action|FilamentActionsAction $action): void
    {
        match (true) {
            $action instanceof CreateAction => $this->configureCreateAction($action),
            $action instanceof FilamentActionsCreateAction => $this->configureCreateAction($action),
            $action instanceof DeleteAction => $this->configureDeleteAction($action),
            $action instanceof EditAction => $this->configureEditAction($action),
            $action instanceof ViewAction => $this->configureViewAction($action),
            default => null,
        };
    }

    protected function hasDeleteAction(): bool
    {
        return false;
    }

    protected function hasEditAction(): bool
    {
        return false;
    }

    protected function hasViewAction(): bool
    {
        return false;
    }

    protected function getDeleteAction(): DeleteAction
    {
        return DeleteAction::make();
    }

    protected function getEditAction(): EditAction
    {
        return EditAction::make();
    }

    protected function getViewAction(): ViewAction
    {
        return ViewAction::make();
    }

    protected function configureDeleteAction(DeleteAction $action): DeleteAction
    {
        $action->iconButton()->icon(fn () => $action->getGroupedIcon());

        $this->afterConfiguredDeleteAction($action);

        return $action;
    }

    /**
     * Keep calling `getFormSchema()` so existing widgets that override it still work.
     * New widgets should override `form()` instead.
     *
     * @return array<Component|FilamentActionsAction|FilamentActionsActionGroup>
     */
    protected function getDefaultTreeFormComponents(): array
    {
        return $this->form(Schema::make($this))->getComponents();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components($this->getFormSchema()); // @phpstan-ignore method.deprecated (kept for consumer BC; override form() going forward)
    }

    protected function configureCreateAction(FilamentActionsCreateAction|CreateAction $action): FilamentActionsCreateAction|CreateAction
    {
        $schema = $this->getCreateFormSchema();

        if ($schema === []) {
            $schema = $this->getDefaultTreeFormComponents();
        }

        $action->schema($schema);

        $action->model($this->getModel());

        $this->afterConfiguredCreateAction($action);

        return $action;
    }

    protected function configureEditAction(EditAction $action): EditAction
    {
        $action->iconButton()->icon(fn () => $action->getGroupedIcon());

        $schema = $this->getEditFormSchema();

        if ($schema === []) {
            $schema = $this->getDefaultTreeFormComponents();
        }

        $action->schema($schema);

        $action->model($this->getModel());

        $this->afterConfiguredEditAction($action);

        return $action;
    }

    protected function configureViewAction(ViewAction $action): ViewAction
    {
        $action->iconButton()->icon(fn () => $action->getGroupedIcon());

        $schema = $this->getViewFormSchema();

        if ($schema === []) {
            $schema = $this->getDefaultTreeFormComponents();
        }

        $action->schema($schema);

        $action->model($this->getModel());

        $this->afterConfiguredViewAction($action);

        return $action;
    }

    protected function afterConfiguredDeleteAction(DeleteAction $action): DeleteAction
    {
        return $action;
    }

    protected function afterConfiguredCreateAction(FilamentActionsCreateAction|CreateAction $action): FilamentActionsCreateAction|CreateAction
    {
        return $action;
    }

    protected function afterConfiguredEditAction(EditAction $action): EditAction
    {
        return $action;
    }

    protected function afterConfiguredViewAction(ViewAction $action): ViewAction
    {
        return $action;
    }

    protected function callHook(string $hook): void
    {
        if (! method_exists($this, $hook)) {
            return;
        }

        $this->{$hook}();
    }

    public function makeTranslatableContentDriver(): ?TranslatableContentDriver
    {
        return null;
    }
}
