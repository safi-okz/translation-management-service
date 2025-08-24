<?php

namespace App\Console\Commands;

use App\Models\Locale;
use App\Models\Translation;
use App\Models\TranslationTag;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PopulateTranslations extends Command
{
    protected $signature = 'translations:populate {--count=100000 : Number of translations to create} {--batch=1000 : Batch size for processing}';

    protected $description = 'Populate database with large number of translations for testing scalability';

    public function handle()
    {
        $count = (int) $this->option('count');
        $batchSize = (int) $this->option('batch');

        $this->info("Starting to populate database with {$count} translations...");

        // Ensure we have locales and tags
        $this->ensureBasicData();

        $locales = Locale::all();
        $tags = TranslationTag::all();
        $namespaces = ['default', 'admin', 'frontend', 'mobile', 'backend', 'api'];

        $bar = $this->output->createProgressBar($count);
        $bar->start();

        $processed = 0;
        $batch = [];

        while ($processed < $count) {
            $currentBatchSize = min($batchSize, $count - $processed);

            for ($i = 0; $i < $currentBatchSize; $i++) {
                $batch[] = [
                    'key' => $this->generateUniqueKey(),
                    'value' => $this->generateValue(),
                    'locale_id' => $locales->random()->id,
                    'namespace' => $namespaces[array_rand($namespaces)],
                    'is_active' => rand(1, 100) <= 90, // 90% active
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            // Insert batch
            Translation::insert($batch);

            // Attach random tags to translations in this batch
            $this->attachTagsToBatch($batch, $tags);

            $processed += $currentBatchSize;
            $bar->advance($currentBatchSize);

            $batch = [];
        }

        $bar->finish();
        $this->newLine(2);

        $this->info("Successfully created {$count} translations!");
        $this->info("Total translations in database: " . Translation::count());
    }

    /**
     * Ensure basic data exists (locales and tags).
     */
    private function ensureBasicData(): void
    {
        if (Locale::count() === 0) {
            $this->call('db:seed', ['--class' => 'TranslationSeeder']);
        }

        if (TranslationTag::count() === 0) {
            $this->call('db:seed', ['--class' => 'TranslationSeeder']);
        }
    }

    /**
     * Generate a unique translation key.
     */
    private function generateUniqueKey(): string
    {
        $sections = ['ui', 'form', 'button', 'message', 'error', 'success', 'validation', 'menu', 'page', 'modal'];
        $actions = ['save', 'delete', 'update', 'create', 'edit', 'view', 'list', 'search', 'filter', 'sort'];
        $objects = ['user', 'product', 'order', 'category', 'file', 'image', 'document', 'report', 'setting', 'config'];

        $section = $sections[array_rand($sections)];
        $action = $actions[array_rand($actions)];
        $object = $objects[array_rand($objects)];

        return "{$section}.{$action}.{$object}." . Str::random(8);
    }

    /**
     * Generate a translation value.
     */
    private function generateValue(): string
    {
        $templates = [
            'Please {action} the {object}',
            '{action} {object} successfully',
            'Unable to {action} {object}',
            '{object} {action} completed',
            'Select {object} to {action}',
            '{action} {object} now',
            'The {object} has been {action}',
            'Click here to {action} {object}',
        ];

        $actions = ['save', 'delete', 'update', 'create', 'edit', 'view', 'list', 'search', 'filter', 'sort'];
        $objects = ['user', 'product', 'order', 'category', 'file', 'image', 'document', 'report', 'setting', 'config'];

        $template = $templates[array_rand($templates)];
        $action = $actions[array_rand($actions)];
        $object = $objects[array_rand($objects)];

        return str_replace(['{action}', '{object}'], [$action, $object], $template);
    }

    /**
     * Attach random tags to translations in a batch.
     */
    private function attachTagsToBatch(array $batch, $tags): void
    {
        if ($tags->isEmpty()) {
            return;
        }

        $pivotData = [];
        $translationIds = DB::table('translations')
            ->whereIn('key', array_column($batch, 'key'))
            ->pluck('id');

        foreach ($translationIds as $translationId) {
            $numTags = rand(1, 3); // 1-3 tags per translation
            $selectedTags = $tags->random($numTags);

            foreach ($selectedTags as $tag) {
                $pivotData[] = [
                    'translation_id' => $translationId,
                    'translation_tag_id' => $tag->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        if (!empty($pivotData)) {
            DB::table('translation_tag_pivot')->insert($pivotData);
        }
    }
}
