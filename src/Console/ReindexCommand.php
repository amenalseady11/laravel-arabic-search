<?php

namespace Ameen\ArabicSearch\Console;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;

class ReindexCommand extends Command
{
    protected $signature = 'arabic-search:reindex {model : The model class, for example "App\\Models\\Product"} {--chunk=500}';

    protected $description = 'Fill the Arabic search columns for rows that already exist';

    public function handle(): int
    {
        $class = $this->argument('model');

        if (! class_exists($class) || ! is_subclass_of($class, Model::class) || ! method_exists($class, 'fillArabicSearchColumns')) {
            $this->error("{$class} is not an Eloquent model that uses ArabicSearchable.");

            return self::FAILURE;
        }

        /** @var Model $prototype */
        $prototype = new $class;
        $shadows = array_values($prototype->arabicSearchColumns());
        $count = 0;

        $prototype->newQueryWithoutScopes()->chunkById((int) $this->option('chunk'), function ($models) use ($shadows, &$count) {
            foreach ($models as $model) {
                $model->fillArabicSearchColumns(force: true);

                // A direct update: no model events and no change to updated_at.
                $model->newQueryWithoutScopes()->whereKey($model->getKey())->toBase()->update(
                    collect($shadows)->mapWithKeys(fn ($c) => [$c => $model->getAttribute($c)])->all()
                );
                $count++;
            }
        });

        $this->info("Updated {$count} rows.");

        return self::SUCCESS;
    }
}
