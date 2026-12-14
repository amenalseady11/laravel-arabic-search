<?php

namespace Ameen\ArabicSearch;

use Ameen\ArabicSearch\Console\ReindexCommand;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\ServiceProvider;

class ArabicSearchServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/arabic-search.php', 'arabic-search');

        $this->app->singleton(ArabicNormalizer::class, fn ($app) => new ArabicNormalizer($app['config']->get('arabic-search.normalize', [])));
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([__DIR__.'/../config/arabic-search.php' => config_path('arabic-search.php')], 'arabic-search-config');
            $this->commands([ReindexCommand::class]);
        }

        // $table->arabicSearchable(['title', 'body']) adds nullable title_search and body_search columns.
        Blueprint::macro('arabicSearchable', function (array $columns) {
            /** @var Blueprint $this */
            $suffix = config('arabic-search.column_suffix', '_search');
            foreach ($columns as $column) {
                $this->text($column.$suffix)->nullable();
            }
        });

        Blueprint::macro('dropArabicSearchable', function (array $columns) {
            /** @var Blueprint $this */
            $suffix = config('arabic-search.column_suffix', '_search');
            $this->dropColumn(array_map(fn ($c) => $c.$suffix, $columns));
        });

        // collect($products)->arabicFilter('احمد', 'name') for lists that are already in memory.
        Collection::macro('arabicFilter', function (?string $term, string|callable|null $key = null) {
            /** @var Collection $this */
            $normalizer = app(ArabicNormalizer::class);

            return $this->filter(function ($item) use ($normalizer, $term, $key) {
                $text = match (true) {
                    $key === null => $item,
                    is_callable($key) => $key($item),
                    default => data_get($item, $key),
                };

                return $normalizer->contains(is_scalar($text) ? (string) $text : '', $term);
            });
        });
    }
}
