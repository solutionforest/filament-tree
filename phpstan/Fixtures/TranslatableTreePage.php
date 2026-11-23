<?php

namespace SolutionForest\FilamentTree\Phpstan\Fixtures;

use SolutionForest\FilamentTree\Concern\TreeRecords\Translatable;
use SolutionForest\FilamentTree\Resources\Pages\TreePage;

/**
 * Analysis fixture so PHPStan can inspect the public translatable tree-page traits.
 */
class TranslatableTreePage extends TreePage
{
    use Translatable;
}
