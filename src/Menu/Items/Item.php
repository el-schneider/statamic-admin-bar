<?php

declare(strict_types=1);

namespace ElSchneider\StatamicAdminBar\Menu\Items;

use Closure;
use ElSchneider\StatamicAdminBar\Menu\Context;

abstract class Item
{
    protected string $id;

    protected string $label = '';

    protected ?string $icon = null;

    protected ?string $section = null;

    protected int $order = 50;

    protected ?string $before = null;

    protected ?string $after = null;

    protected ?string $class = null;

    /** @var list<array{ability: string|Closure(Context): bool, arguments: mixed}> */
    protected array $abilities = [];

    /** @var list<bool|Closure(Context): bool> */
    protected array $conditions = [];

    public function __construct(string $id, string $label = '')
    {
        $this->id = $id;
        $this->label = $label;
    }

    /**
     * @return array<string, mixed>|null
     */
    abstract public function toArray(Context $context): ?array;

    public function id(): string
    {
        return $this->id;
    }

    public function label(string $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function icon(?string $icon): static
    {
        $this->icon = $icon;

        return $this;
    }

    public function section(string $section): static
    {
        $this->section = $section === 'end' ? 'end' : 'start';

        return $this;
    }

    public function getSection(): ?string
    {
        return $this->section;
    }

    public function order(int $order): static
    {
        $this->order = $order;

        return $this;
    }

    public function getOrder(): int
    {
        return $this->order;
    }

    public function before(string $targetId): static
    {
        $this->before = $targetId;
        $this->after = null;

        return $this;
    }

    public function getBefore(): ?string
    {
        return $this->before;
    }

    public function after(string $targetId): static
    {
        $this->after = $targetId;
        $this->before = null;

        return $this;
    }

    public function getAfter(): ?string
    {
        return $this->after;
    }

    public function class(?string $class): static
    {
        $this->class = $class;

        return $this;
    }

    /**
     * @param  string|Closure(Context): bool  $ability
     */
    public function can(string|Closure $ability, mixed $arguments = []): static
    {
        $this->abilities[] = [
            'ability' => $ability,
            'arguments' => $arguments,
        ];

        return $this;
    }

    /**
     * @param  bool|Closure(Context): bool  $condition
     */
    public function when(bool|Closure $condition): static
    {
        $this->conditions[] = $condition;

        return $this;
    }

    public function isVisible(Context $context): bool
    {
        foreach ($this->conditions as $condition) {
            $passed = $condition instanceof Closure ? (bool) $condition($context) : $condition;
            if (! $passed) {
                return false;
            }
        }

        foreach ($this->abilities as $gate) {
            $ability = $gate['ability'];
            $allowed = $ability instanceof Closure
                ? (bool) $ability($context)
                : (bool) $context->user->can($ability, $gate['arguments']);

            if (! $allowed) {
                return false;
            }
        }

        return true;
    }
}
