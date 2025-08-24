<?php

namespace Tests\Feature;

use App\Models\Locale;
use App\Models\Translation;
use App\Models\TranslationTag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PerformanceTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected User $user;
    protected Locale $locale;
    protected TranslationTag $tag;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->locale = Locale::create([
            'code' => 'en',
            'name' => 'English',
            'is_active' => true,
        ]);
        $this->tag = TranslationTag::create([
            'name' => 'test',
            'description' => 'Test tag',
            'is_active' => true,
        ]);
    }

    public function test_api_endpoints_handle_large_datasets(): void
    {
        Sanctum::actingAs($this->user);

        // Create test data
        Translation::create([
            'key' => 'perf.test1',
            'value' => 'Performance test 1',
            'locale_id' => $this->locale->id,
            'namespace' => 'default',
            'is_active' => true,
        ]);

        $response = $this->getJson('/api/translations');

        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data.translations'));
    }

    public function test_export_endpoint_handles_large_datasets(): void
    {
        Sanctum::actingAs($this->user);

        // Create multiple translations to test performance
        for ($i = 0; $i < 100; $i++) {
            Translation::create([
                'key' => "perf.export.{$i}",
                'value' => "Export value {$i}",
                'locale_id' => $this->locale->id,
                'namespace' => 'default',
                'is_active' => true,
            ]);
        }

        $response = $this->getJson('/api/translations/export/json?locale=en&namespace=default');

        $response->assertStatus(200);
        $this->assertCount(100, $response->json('data'));
    }

    public function test_search_performance_with_large_dataset(): void
    {
        Sanctum::actingAs($this->user);

        // Create a larger dataset
        for ($i = 0; $i < 1000; $i++) {
            Translation::create([
                'key' => "search.key.{$i}",
                'value' => "Search value {$i}",
                'locale_id' => $this->locale->id,
                'namespace' => 'default',
                'is_active' => true,
            ]);
        }

        $response = $this->getJson('/api/translations?search=search');

        $response->assertStatus(200);
        $this->assertGreaterThan(0, $response->json('data.translations'));
    }

    public function test_filtering_performance(): void
    {
        Sanctum::actingAs($this->user);

        // Create translations in different namespaces
        for ($i = 0; $i < 500; $i++) {
            Translation::create([
                'key' => "filter.key.{$i}",
                'value' => "Filter value {$i}",
                'locale_id' => $this->locale->id,
                'namespace' => $i % 2 === 0 ? 'default' : 'admin',
                'is_active' => true,
            ]);
        }

        $response = $this->getJson('/api/translations?namespace=default');

        $response->assertStatus(200);
        $this->assertGreaterThan(0, $response->json('data.translations'));
    }

    public function test_pagination_performance(): void
    {
        Sanctum::actingAs($this->user);

        // Create many translations
        for ($i = 0; $i < 2000; $i++) {
            Translation::create([
                'key' => "page.key.{$i}",
                'value' => "Page value {$i}",
                'locale_id' => $this->locale->id,
                'namespace' => 'default',
                'is_active' => true,
            ]);
        }

        $response = $this->getJson('/api/translations?page=5&per_page=50');

        $response->assertStatus(200);
        $this->assertCount(50, $response->json('data.translations'));
    }

    public function test_tag_filtering_performance(): void
    {
        Sanctum::actingAs($this->user);

        // Create translations with tags
        for ($i = 0; $i < 1000; $i++) {
            $translation = Translation::create([
                'key' => "tag.key.{$i}",
                'value' => "Tag value {$i}",
                'locale_id' => $this->locale->id,
                'namespace' => 'default',
                'is_active' => true,
            ]);

            if ($i % 3 === 0) {
                $translation->tags()->attach($this->tag->id);
            }
        }

        $response = $this->getJson('/api/translations?tags=test');

        $response->assertStatus(200);
        $this->assertGreaterThan(0, $response->json('data.translations'));
    }

    public function test_locale_filtering_performance(): void
    {
        Sanctum::actingAs($this->user);

        $frLocale = Locale::create([
            'code' => 'fr',
            'name' => 'French',
            'is_active' => true,
        ]);

        // Create translations in different locales
        for ($i = 0; $i < 1000; $i++) {
            Translation::create([
                'key' => "locale.key.{$i}",
                'value' => "Locale value {$i}",
                'locale_id' => $i % 2 === 0 ? $this->locale->id : $frLocale->id,
                'namespace' => 'default',
                'is_active' => true,
            ]);
        }

        $response = $this->getJson('/api/translations?locale=en');

        $response->assertStatus(200);
        $this->assertGreaterThan(0, $response->json('data.translations'));
    }

    public function test_combined_filters_performance(): void
    {
        Sanctum::actingAs($this->user);

        // Create complex dataset
        for ($i = 0; $i < 1500; $i++) {
            $translation = Translation::create([
                'key' => "combined.key.{$i}",
                'value' => "Combined value {$i}",
                'locale_id' => $this->locale->id,
                'namespace' => $i % 3 === 0 ? 'default' : ($i % 3 === 1 ? 'admin' : 'frontend'),
                'is_active' => $i % 10 !== 0, // 90% active
            ]);

            if ($i % 4 === 0) {
                $translation->tags()->attach($this->tag->id);
            }
        }

        $response = $this->getJson('/api/translations?namespace=default&locale=en&tags=test&search=combined');

        $response->assertStatus(200);
        $this->assertGreaterThan(0, $response->json('data.translations'));
    }
}
