<?php

namespace App\Services\Communication;

use App\Exceptions\Domain\ValidationFailedException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class TemplateRenderer
{
    /**
     * Variables available for each notification subject type. Keys use dot
     * notation so nested payloads can be addressed from a template.
     *
     * @var array<string, array<int, string>>
     */
    private const ENTITY_VARIABLES = [
        'work_order' => ['work_order.public_id', 'work_order.status', 'work_order.scheduled_start_at', 'customer.name'],
        'booking' => ['booking.public_id', 'booking.status', 'booking.requested_start_at', 'customer.name'],
        'visit' => ['visit.public_id', 'visit.status', 'visit.scheduled_start_at', 'work_order.public_id'],
        'customer' => ['customer.public_id', 'customer.name', 'customer.phone'],
        'customer_invoice' => ['invoice.public_id', 'invoice.number', 'invoice.total', 'customer.name'],
        'customer_payment' => ['payment.public_id', 'payment.amount', 'invoice.number'],
        'user' => ['user.name', 'user.email'],
        'tenant' => ['tenant.name', 'tenant.code'],
    ];

    /**
     * Replace `{{ key }}`, `{{key}}` and `{key}` placeholders using dot
     * notation. A missing variable is a configuration error, not a silent gap.
     *
     * @param  array<string, mixed>  $variables
     */
    public function render(string $template, array $variables = []): string
    {
        $keys = [];

        $rendered = preg_replace_callback(
            '/\{\{\s*([a-zA-Z0-9_.-]+)\s*\}\}|\{([a-zA-Z0-9_.-]+)\}/',
            static function (array $matches) use ($variables, &$keys): string {
                $key = $matches[1] !== '' ? $matches[1] : $matches[2];
                $keys[] = $key;

                if (! Arr::has($variables, $key)) {
                    throw new ValidationFailedException("Missing notification variable: {$key}");
                }

                $value = Arr::get($variables, $key);

                return is_scalar($value) || $value === null ? (string) $value : '';
            },
            $template,
        );

        return $rendered ?? $template;
    }

    /**
     * Catalog of variables supported for a subject. Accepts a morph alias,
     * a model class basename, or a model instance.
     *
     * @return array<int, string>
     */
    public function variablesFor(string|Model $entity): array
    {
        $key = $entity instanceof Model
            ? Str::snake(class_basename($entity))
            : Str::snake($entity);

        return self::ENTITY_VARIABLES[$key] ?? [];
    }
}
