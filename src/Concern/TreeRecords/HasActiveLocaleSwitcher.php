<?php

namespace SolutionForest\FilamentTree\Concern\TreeRecords;

trait HasActiveLocaleSwitcher
{
    public ?string $activeLocale = null;

    /**
     * @var array<int, string>|null
     */
    public ?array $translatableLocales = null;

    public function bootHasActiveLocaleSwitcher(): void
    {
        $this->setTranslatableLocales($this->getTranslatableLocales());
    }

    /**
     * @param  array<int, string>  $locales
     */
    public function setTranslatableLocales(array $locales): void
    {
        $this->translatableLocales = $locales;
    }

    /**
     * @return array<int, string>
     */
    public function getTranslatableLocales(): array
    {
        try {
            if ($this->translatableLocales) {
                return $this->translatableLocales;
            }

            if (method_exists($this, 'getResource')) { // @phpstan-ignore function.alreadyNarrowedType (trait is also used outside resource pages)
                $resource = $this->getResource();
                if (method_exists($resource, 'getTranslatableLocales')) {
                    $locales = $resource::getTranslatableLocales();
                    if (is_array($locales)) {
                        return array_values(array_filter($locales, is_string(...)));
                    }
                }
            }

            $panel = filament()->getCurrentPanel();
            if ($panel === null) {
                return [];
            }

            foreach ($panel->getPlugins() as $plugin) {
                if (! method_exists($plugin, 'getDefaultLocales')) {
                    continue;
                }

                $locales = $plugin->getDefaultLocales();
                if (is_array($locales) && $locales !== []) {
                    return array_values(array_filter($locales, is_string(...)));
                }
            }
        } catch (\Throwable $e) {
            //
        }

        return [];
    }
}
