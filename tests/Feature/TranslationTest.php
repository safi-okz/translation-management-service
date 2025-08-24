<?php

namespace Tests\Feature;

use App\Models\Locale;
use App\Models\Translation;
use App\Models\TranslationTag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class TranslationTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected function setUp(): void
    {
        parent::setUp();

        // Create test user
        $this->user = User::factory()->create();

        // Create test data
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

    public function test_can_create_translation(): void
    {
        $translation = Translation::create([
            'key' => 'test.key',
            'value' => 'Test value',
            'locale_id' => $this->locale->id,
            'namespace' => 'default',
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('translations', [
            'key' => 'test.key',
            'value' => 'Test value',
            'locale_id' => $this->locale->id,
        ]);
    }

    public function test_translation_has_locale_relationship(): void
    {
        $translation = Translation::create([
            'key' => 'test.key',
            'value' => 'Test value',
            'locale_id' => $this->locale->id,
            'namespace' => 'default',
            'is_active' => true,
        ]);

        $this->assertInstanceOf(Locale::class, $translation->locale);
        $this->assertEquals('en', $translation->locale->code);
    }

    public function test_translation_has_tags_relationship(): void
    {
        $translation = Translation::create([
            'key' => 'test.key',
            'value' => 'Test value',
            'locale_id' => $this->locale->id,
            'namespace' => 'default',
            'is_active' => true,
        ]);

        $translation->tags()->attach($this->tag->id);

        $this->assertCount(1, $translation->tags);
        $this->assertEquals('test', $translation->tags->first()->name);
    }

    public function test_can_filter_by_namespace(): void
    {
        Translation::create([
            'key' => 'test.key1',
            'value' => 'Test value 1',
            'locale_id' => $this->locale->id,
            'namespace' => 'default',
            'is_active' => true,
        ]);

        Translation::create([
            'key' => 'test.key2',
            'value' => 'Test value 2',
            'locale_id' => $this->locale->id,
            'namespace' => 'admin',
            'is_active' => true,
        ]);

        $defaultTranslations = Translation::where('namespace', 'default')->get();
        $adminTranslations = Translation::where('namespace', 'admin')->get();

        $this->assertCount(1, $defaultTranslations);
        $this->assertCount(1, $adminTranslations);
    }

    public function test_can_filter_by_locale(): void
    {
        $frLocale = Locale::create([
            'code' => 'fr',
            'name' => 'French',
            'is_active' => true,
        ]);

        Translation::create([
            'key' => 'test.key1',
            'value' => 'Test value 1',
            'locale_id' => $this->locale->id,
            'namespace' => 'default',
            'is_active' => true,
        ]);

        Translation::create([
            'key' => 'test.key2',
            'value' => 'Test value 2',
            'locale_id' => $frLocale->id,
            'namespace' => 'default',
            'is_active' => true,
        ]);

        $enTranslations = Translation::whereHas('locale', function ($q) {
            $q->where('code', 'en');
        })->get();

        $frTranslations = Translation::whereHas('locale', function ($q) {
            $q->where('code', 'fr');
        })->get();

        $this->assertCount(1, $enTranslations);
        $this->assertCount(1, $frTranslations);
    }

    public function test_can_search_by_key_or_value(): void
    {
        Translation::create([
            'key' => 'welcome.message',
            'value' => 'Welcome to our app',
            'locale_id' => $this->locale->id,
            'namespace' => 'default',
            'is_active' => true,
        ]);

        Translation::create([
            'key' => 'login.title',
            'value' => 'Please login to continue',
            'locale_id' => $this->locale->id,
            'namespace' => 'default',
            'is_active' => true,
        ]);

        $searchResults = Translation::where(function ($q) {
            $q->where('key', 'like', '%welcome%')
                ->orWhere('value', 'like', '%login%');
        })->get();

        $this->assertCount(2, $searchResults);
    }

    public function test_can_filter_by_tags(): void
    {
        $translation = Translation::create([
            'key' => 'test.key',
            'value' => 'Test value',
            'locale_id' => $this->locale->id,
            'namespace' => 'default',
            'is_active' => true,
        ]);

        $translation->tags()->attach($this->tag->id);

        $taggedTranslations = Translation::whereHas('tags', function ($q) {
            $q->where('name', 'test');
        })->get();

        $this->assertCount(1, $taggedTranslations);
    }

    public function test_unique_constraint_on_key_locale_namespace(): void
    {
        Translation::create([
            'key' => 'test.key',
            'value' => 'Test value',
            'locale_id' => $this->locale->id,
            'namespace' => 'default',
            'is_active' => true,
        ]);

        $this->expectException(\Illuminate\Database\QueryException::class);

        Translation::create([
            'key' => 'test.key',
            'value' => 'Another value',
            'locale_id' => $this->locale->id,
            'namespace' => 'default',
            'is_active' => true,
        ]);
    }

    public function test_can_toggle_active_status(): void
    {
        $translation = Translation::create([
            'key' => 'test.key',
            'value' => 'Test value',
            'locale_id' => $this->locale->id,
            'namespace' => 'default',
            'is_active' => true,
        ]);

        $translation->update(['is_active' => false]);

        $this->assertFalse($translation->fresh()->is_active);
    }
}
