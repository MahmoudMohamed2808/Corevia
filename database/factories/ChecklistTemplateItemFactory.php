<?php

namespace Database\Factories;

use App\Models\ChecklistTemplate;
use App\Models\ChecklistTemplateItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChecklistTemplateItem>
 */
class ChecklistTemplateItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'checklist_template_id' => ChecklistTemplate::factory(),
            'label' => fake()->randomElement([
                'فحص الفلتر',
                'اختبار الضغط',
                'التحقق من التوصيلات',
                'تنظيف الوحدة',
            ]),
            'input_type' => 'BOOLEAN',
            'options' => null,
            'is_required' => true,
            'requires_photo' => false,
            'sort_order' => fake()->unique()->numberBetween(1, 1000),
        ];
    }

    /**
     * Indicate that the item expects a text answer.
     */
    public function text(): static
    {
        return $this->state(fn (array $attributes): array => [
            'input_type' => 'TEXT',
        ]);
    }

    /**
     * Indicate that the item expects a numeric reading.
     */
    public function number(): static
    {
        return $this->state(fn (array $attributes): array => [
            'input_type' => 'NUMBER',
        ]);
    }

    /**
     * Indicate that the item expects a photo as evidence.
     */
    public function withPhoto(): static
    {
        return $this->state(fn (array $attributes): array => [
            'requires_photo' => true,
        ]);
    }
}
