<?php

namespace App\Models\Concerns;

use App\Exceptions\Domain\InvalidTransitionException;
use BackedEnum;

trait HasStateMachine
{
    /**
     * Column holding the state value.
     */
    protected function stateField(): string
    {
        return 'status';
    }

    /**
     * @return array<int, string>
     */
    public function allowedTransitions(): array
    {
        $current = $this->{$this->stateField()};

        if (! $current instanceof BackedEnum) {
            return [];
        }

        $configKey = 'state-machines.'.class_basename($current).'.'.$current->value;
        $configured = config($configKey);

        if (is_array($configured)) {
            return $configured;
        }

        if (method_exists($current, 'allowedTransitions')) {
            return $current->allowedTransitions();
        }

        return [];
    }

    public function canTransitionTo(BackedEnum $to): bool
    {
        $current = $this->{$this->stateField()};

        if (! $current instanceof BackedEnum || $current === $to) {
            return false;
        }

        return in_array($to->value, $this->allowedTransitions()[$current->value] ?? [], true);
    }

    public function transitionTo(BackedEnum $to): static
    {
        if (! $this->canTransitionTo($to)) {
            throw new InvalidTransitionException(
                sprintf(
                    'Cannot transition %s from %s to %s.',
                    static::class,
                    $this->{$this->stateField()}->value,
                    $to->value,
                ),
            );
        }

        $this->{$this->stateField()} = $to;
        $this->save();

        return $this;
    }
}
