<?php

namespace SolutionForest\FilamentTree\Macros;

use Closure;
use Illuminate\Database\Schema\Blueprint;
use SolutionForest\FilamentTree\Support\Utils;

class BlueprintMarcos
{
    public function treeColumns(): Closure
    {
        return function (string $titleType = 'string'): void {
            /** @var Blueprint $this */ // @phpstan-ignore varTag.nativeType (mixin rebids $this to Blueprint)
            $this->{$titleType}(Utils::titleColumnName());
            $this->integer(Utils::parentColumnName())->default(Utils::defaultParentId())->index();
            $this->integer(Utils::orderColumnName())->default(0);
        };
    }
}
