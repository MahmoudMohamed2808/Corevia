<?php

namespace Database\Factories;

use App\Models\ChecklistTemplateItem;
use App\Models\Visit;
use App\Models\VisitChecklistResult;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VisitChecklistResult>
 */
class VisitChecklistResultFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'visit_id' => Visit::factory(),
            'checklist_template_item_id' => ChecklistTemplateItem::factory(),
            'value_bool' => true,
            'value_text' => null,
            'value_number' => null,
            'value_json' => null,
            'attachment_id' => null,
            'is_failed' => false,
            'notes' => null,
            'completed_at' => fake()->dateTimeBetween('-1 week', 'now'),
        ];
    }

    public function failed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'value_bool' => false,
            'is_failed' => true,
            'notes' => fake()->sentence(),
        ]);
    }

    public function text(string $value): static
    {
        return $this->state(fn (array $attributes): array => [
            'value_bool' => null,
            'value_text' => $value,
        ]);
    }

    public function numeric(float $value): static
    {
        return $this->state(fn (array $attributes): array => [
            'value_bool' => null,
            'value_number' => $value,
        ]);
    }
}
