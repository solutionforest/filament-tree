<?php

use Illuminate\Database\Eloquent\Model;
use SolutionForest\FilamentTree\Support\Utils;

it('nests children under the root parent', function (?int $root, bool $models) {
    $nodes = collect([[1, $root], [2, 1], [3, 2], [4, 1]])
        ->map(fn (array $row): array => ['id' => $row[0], 'parent_id' => $row[1]])
        ->map(fn (array $row): array|Model => $models ? (new class extends Model {})->forceFill($row) : $row);

    $tree = Utils::buildNestedArray($nodes, $root);

    expect(array_column($tree, 'id'))->toBe([1])
        ->and(array_column($tree[0]['children'], 'id'))->toBe([2, 4])
        ->and(array_column($tree[0]['children'][0]['children'], 'id'))->toBe([3]);
})->with(['default root' => -1, 'null root' => null])->with(['models' => true, 'arrays' => false]);
