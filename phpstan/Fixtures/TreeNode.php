<?php

namespace SolutionForest\FilamentTree\Phpstan\Fixtures;

use Illuminate\Database\Eloquent\Model;
use SolutionForest\FilamentTree\Concern\ModelTree;

/**
 * Analysis fixture so PHPStan can inspect the public ModelTree / SupportTranslation API.
 */
class TreeNode extends Model
{
    use ModelTree;
}
