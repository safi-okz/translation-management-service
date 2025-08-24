<?php

namespace Database\Factories;

use App\Models\Locale;
use App\Models\TranslationTag;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Translation>
 */
class TranslationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'key' => $this->faker->unique()->slug(3, false) . '.' . $this->faker->word(),
            'value' => $this->faker->sentence(),
            'locale_id' => Locale::factory(),
            'namespace' => $this->faker->randomElement(['default', 'admin', 'frontend', 'mobile']),
            'is_active' => $this->faker->boolean(90), // 90% chance of being active
        ];
    }

    /**
     * Indicate that the translation is for a specific locale.
     */
    public function forLocale(string $localeCode): static
    {
        return $this->state(fn(array $attributes) => [
            'locale_id' => Locale::where('code', $localeCode)->first() ?? Locale::factory(),
        ]);
    }

    /**
     * Indicate that the translation is for a specific namespace.
     */
    public function forNamespace(string $namespace): static
    {
        return $this->state(fn(array $attributes) => [
            'namespace' => $namespace,
        ]);
    }

    /**
     * Indicate that the translation is active.
     */
    public function active(): static
    {
        return $this->state(fn(array $attributes) => [
            'is_active' => true,
        ]);
    }

    /**
     * Indicate that the translation is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn(array $attributes) => [
            'is_active' => false,
        ]);
    }
}
