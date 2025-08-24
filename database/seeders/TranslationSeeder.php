<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Locale;
use App\Models\TranslationTag;
use App\Models\Translation;

class TranslationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create locales
        $locales = [
            ['code' => 'en', 'name' => 'English'],
            ['code' => 'fr', 'name' => 'French'],
            ['code' => 'es', 'name' => 'Spanish'],
            ['code' => 'de', 'name' => 'German'],
            ['code' => 'it', 'name' => 'Italian'],
        ];

        foreach ($locales as $locale) {
            Locale::create($locale);
        }

        // Create tags
        $tags = [
            ['name' => 'mobile', 'description' => 'Mobile application translations'],
            ['name' => 'desktop', 'description' => 'Desktop application translations'],
            ['name' => 'web', 'description' => 'Web application translations'],
            ['name' => 'common', 'description' => 'Common translations used across platforms'],
            ['name' => 'error', 'description' => 'Error message translations'],
            ['name' => 'success', 'description' => 'Success message translations'],
        ];

        foreach ($tags as $tag) {
            TranslationTag::create($tag);
        }

        // Create sample translations
        $sampleTranslations = [
            'welcome.message' => [
                'en' => 'Welcome to our application!',
                'fr' => 'Bienvenue dans notre application !',
                'es' => '¡Bienvenido a nuestra aplicación!',
                'de' => 'Willkommen in unserer Anwendung!',
                'it' => 'Benvenuto nella nostra applicazione!',
            ],
            'login.title' => [
                'en' => 'Login',
                'fr' => 'Connexion',
                'es' => 'Iniciar sesión',
                'de' => 'Anmelden',
                'it' => 'Accedi',
            ],
            'logout.button' => [
                'en' => 'Logout',
                'fr' => 'Déconnexion',
                'es' => 'Cerrar sesión',
                'de' => 'Abmelden',
                'it' => 'Disconnetti',
            ],
            'error.not_found' => [
                'en' => 'Resource not found',
                'fr' => 'Ressource introuvable',
                'es' => 'Recurso no encontrado',
                'de' => 'Ressource nicht gefunden',
                'it' => 'Risorsa non trovata',
            ],
            'success.saved' => [
                'en' => 'Data saved successfully',
                'fr' => 'Données enregistrées avec succès',
                'es' => 'Datos guardados exitosamente',
                'de' => 'Daten erfolgreich gespeichert',
                'it' => 'Dati salvati con successo',
            ],
        ];

        $enLocale = Locale::where('code', 'en')->first();
        $commonTag = TranslationTag::where('name', 'common')->first();

        foreach ($sampleTranslations as $key => $translations) {
            foreach ($translations as $localeCode => $value) {
                $locale = Locale::where('code', $localeCode)->first();

                $translation = Translation::create([
                    'key' => $key,
                    'value' => $value,
                    'locale_id' => $locale->id,
                    'namespace' => 'default',
                    'is_active' => true,
                ]);

                // Attach common tag to all translations
                $translation->tags()->attach($commonTag->id);

                // Attach platform-specific tags
                if (str_contains($key, 'login') || str_contains($key, 'logout')) {
                    $webTag = TranslationTag::where('name', 'web')->first();
                    $translation->tags()->attach($webTag->id);
                }
            }
        }
    }
}
