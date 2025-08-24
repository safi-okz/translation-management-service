<?php

namespace Tests\Feature;

use App\Models\Locale;
use App\Models\Translation;
use App\Models\TranslationTag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Cache;

use Tests\TestCase;

class TranslationApiTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected User $user;
    protected Locale $locale;
    protected TranslationTag $tag;

    protected function setUp(): void
    {
        parent::setUp();

        // Create test data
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

    public function test_unauthenticated_user_cannot_access_protected_endpoints(): void
    {
        $response = $this->getJson('/api/translations');
        $response->assertStatus(401);
    }

    public function test_can_login_and_get_token(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => $this->user->email,
            'password' => 'password',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'user' => ['id', 'name', 'email'],
                    'token',
                ],
                'message',
            ]);

        $this->assertNotEmpty($response->json('data.token'));
    }

    public function test_can_get_translations_list(): void
    {
        $this->actingAs($this->user);

        Translation::create([
            'key' => 'test.key',
            'value' => 'Test value',
            'locale_id' => $this->locale->id,
            'namespace' => 'default',
            'is_active' => true,
        ]);

        $response = $this->getJson('/api/translations');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'translations' => [
                        '*' => [
                            'id',
                            'key',
                            'value',
                            'namespace',
                            'is_active',
                            'locale' => ['id', 'code', 'name'],
                        ],
                    ],
                    'pagination',
                ],
                'message',
            ]);
    }

    public function test_can_create_translation(): void
    {
        $this->actingAs($this->user);

        $translationData = [
            'key' => 'new.key',
            'value' => 'New translation value',
            'locale_id' => $this->locale->id,
            'namespace' => 'default',
            'is_active' => true,
            'tags' => [$this->tag->id],
        ];

        $response = $this->postJson('/api/translations', $translationData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'translation' => [
                        'id',
                        'key',
                        'value',
                        'namespace',
                        'is_active',
                        'locale',
                        'tags',
                    ],
                ],
                'message',
            ]);

        $this->assertDatabaseHas('translations', [
            'key' => 'new.key',
            'value' => 'New translation value',
        ]);
    }

    public function test_can_update_translation(): void
    {
        $this->actingAs($this->user);

        $translation = Translation::create([
            'key' => 'update.key',
            'value' => 'Original value',
            'locale_id' => $this->locale->id,
            'namespace' => 'default',
            'is_active' => true,
        ]);

        $response = $this->putJson("/api/translations/{$translation->id}", [
            'value' => 'Updated value',
            'is_active' => false,
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'translation' => [
                        'id',
                        'key',
                        'value',
                        'is_active',
                    ],
                ],
                'message',
            ]);

        $this->assertDatabaseHas('translations', [
            'id' => $translation->id,
            'value' => 'Updated value',
            'is_active' => false,
        ]);
    }

    public function test_can_delete_translation(): void
    {
        $this->actingAs($this->user);

        $translation = Translation::create([
            'key' => 'delete.key',
            'value' => 'Delete me',
            'locale_id' => $this->locale->id,
            'namespace' => 'default',
            'is_active' => true,
        ]);

        $response = $this->deleteJson("/api/translations/{$translation->id}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
            ]);

        $this->assertDatabaseMissing('translations', ['id' => $translation->id]);
    }

    public function test_can_export_translations_as_json(): void
    {
        $this->actingAs($this->user);

        // Clear cache to ensure fresh data
        Cache::flush();

        Translation::create([
            'key' => 'export.key1',
            'value' => 'Export value 1',
            'locale_id' => $this->locale->id,
            'namespace' => 'default',
            'is_active' => true,
        ]);

        Translation::create([
            'key' => 'export.key2',
            'value' => 'Export value 2',
            'locale_id' => $this->locale->id,
            'namespace' => 'default',
            'is_active' => true,
        ]);

        $response = $this->getJson('/api/translations/export/json?locale=en&namespace=default');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'export.key1',
                    'export.key2',
                ],
                'meta' => [
                    'locale',
                    'namespace',
                    'count',
                    'cached',
                ],
            ]);

        $this->assertEquals('Export value 1', $response->json('data')['export.key1']);
        $this->assertEquals('Export value 2', $response->json('data')['export.key2']);
    }

    public function test_can_filter_translations_by_namespace(): void
    {
        $this->actingAs($this->user);

        Translation::create([
            'key' => 'filter.key1',
            'value' => 'Filter value 1',
            'locale_id' => $this->locale->id,
            'namespace' => 'default',
            'is_active' => true,
        ]);

        Translation::create([
            'key' => 'filter.key2',
            'value' => 'Filter value 2',
            'locale_id' => $this->locale->id,
            'namespace' => 'admin',
            'is_active' => true,
        ]);

        $response = $this->getJson('/api/translations?namespace=default');

        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data.translations'));
        $this->assertEquals('default', $response->json('data.translations.0.namespace'));
    }

    public function test_can_search_translations(): void
    {
        $this->actingAs($this->user);

        Translation::create([
            'key' => 'search.key',
            'value' => 'Searchable content',
            'locale_id' => $this->locale->id,
            'namespace' => 'default',
            'is_active' => true,
        ]);

        $response = $this->getJson('/api/translations?search=searchable');

        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data.translations'));
    }

    public function test_can_get_locales(): void
    {
        $this->actingAs($this->user);

        $response = $this->getJson('/api/locales');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'locales' => [
                        '*' => ['id', 'code', 'name'],
                    ],
                ],
                'message',
            ]);
    }

    public function test_can_get_tags(): void
    {
        $this->actingAs($this->user);

        $response = $this->getJson('/api/tags');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'tags' => [
                        '*' => ['id', 'name', 'description'],
                    ],
                ],
                'message',
            ]);
    }

    public function test_validation_errors_on_invalid_data(): void
    {
        $this->actingAs($this->user);

        $response = $this->postJson('/api/translations', [
            'key' => '',
            'value' => '',
            'locale_id' => 999,
        ]);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'success',
                'message',
                'errors' => ['key', 'value', 'locale_id'],
            ]);
    }

    public function test_can_logout(): void
    {
        // Create a real Sanctum token for the user
        $token = $this->user->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson('/api/auth/logout');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
            ]);
    }
}
