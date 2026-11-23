<?php

namespace SolutionForest\FilamentTree\Concern;

use Illuminate\Database\Eloquent\Model;

trait SupportTranslation
{
    /**
     * @param  array<int|string, mixed>  $final
     * @param  class-string  $modelClass
     */
    protected static function handleTranslatable(array &$final, string $modelClass): void
    {
        $model = app($modelClass);
        if (! $model instanceof Model) {
            return;
        }
        if (! (
            method_exists($model, 'isTranslatableAttribute') &&
            method_exists($model, 'setTranslations') &&
            method_exists($model, 'getTranslationWithFallback')
        )) {
            return;
        }

        foreach ($final as $key => $value) {
            if (! is_string($key) || ! $model->isTranslatableAttribute($key)) {
                continue;
            }
            if (is_array($value)) {
                $model->setTranslations($key, $value);
                $final[$key] = $model->getTranslationWithFallback($key, app()->getLocale());
            }
        }
    }
}
