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

    protected string $section = 'start';

    protected int $order = 50;

    protected ?string $before = null;

    protected ?string $after = null;

    protected ?string $class = null;

    /** @var string|Closure(Context): bool|null */
    protected string|Closure|null $ability = null;

    /** @var bool|Closure(Context): bool */
    protected bool|Closure $condition = true;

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

    public function getLabel(): string
    {
        return $this->label;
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

    public function getSection(): string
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
    public function can(string|Closure $ability): static
    {
        $this->ability = $ability;

        return $this;
    }

    /**
     * @param  bool|Closure(Context): bool  $condition
     */
    public function when(bool|Closure $condition): static
    {
        $this->condition = $condition;

        return $this;
    }

    public function isVisible(Context $context): bool
    {
        $visible = $this->condition instanceof Closure
            ? (bool) ($this->condition)($context)
            : $this->condition;

        if (! $visible) {
            return false;
        }

        if ($this->ability === null) {
            return true;
        }

        if ($this->ability instanceof Closure) {
            return (bool) ($this->ability)($context);
        }

        return (bool) $context->user->can($this->ability);
    }
}
