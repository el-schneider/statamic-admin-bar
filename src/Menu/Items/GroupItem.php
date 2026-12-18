<?php

declare(strict_types=1);

namespace ElSchneider\StatamicAdminBar\Menu\Items;

use Closure;
use ElSchneider\StatamicAdminBar\Menu\Bar;
use ElSchneider\StatamicAdminBar\Menu\Context;
use ElSchneider\StatamicAdminBar\Menu\Group;

final class GroupItem extends Item
{
    /** @var list<Item> */
    private array $children = [];

    private int $dividerCount = 0;

    private ?string $url = null;

    private ?bool $newTab = null;

    private string $variant = 'default';

    /**
     * @param  Closure(Group): void  $callback
     */
    public function items(Closure $callback): self
    {
        $group = new Group($this);
        $callback($group);

        return $this;
    }

    public function addChild(Item $item): self
    {
        $this->children[] = $item;

        return $this;
    }

    public function nextDividerId(): string
    {
        $this->dividerCount++;

        return $this->id.'-divider-'.$this->dividerCount;
    }

    public function url(?string $url): self
    {
        $this->url = $url;

        return $this;
    }

    public function cpRoute(string $name, mixed $parameters = []): self
    {
        $this->url = cp_route($name, $parameters);

        return $this;
    }

    public function newTab(bool $newTab = true): self
    {
        $this->newTab = $newTab;

        return $this;
    }

    public function variant(string $variant): self
    {
        $this->variant = $variant;

        return $this;
    }

    public function findChild(string $id): ?Item
    {
        foreach ($this->children as $child) {
            if ($child->id() === $id) {
                return $child;
            }

            if ($child instanceof self) {
                $nested = $child->findChild($id);
                if ($nested !== null) {
                    return $nested;
                }
            }
        }

        return null;
    }

    /**
     * @return list<Item>|null
     */
    public function findChildChain(string $id): ?array
    {
        foreach ($this->children as $child) {
            if ($child->id() === $id) {
                return [$child];
            }

            if ($child instanceof self) {
                $chain = $child->findChildChain($id);
                if ($chain !== null) {
                    return [$child, ...$chain];
                }
            }
        }

        return null;
    }

    public function removeChild(string $id): void
    {
        $this->children = array_values(array_filter(
            $this->children,
            static fn (Item $child): bool => $child->id() !== $id,
        ));

        foreach ($this->children as $child) {
            if ($child instanceof self) {
                $child->removeChild($id);
            }
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function toArray(Context $context): ?array
    {
        $resolved = [];

        foreach (Bar::sortItems($this->children) as $child) {
            if (! $child->isVisible($context)) {
                continue;
            }

            $serialized = $child->toArray($context);

            if ($serialized === null) {
                continue;
            }

            // Collapse consecutive dividers and drop leading dividers.
            if ($serialized['type'] === 'divider') {
                if ($resolved === [] || $resolved[count($resolved) - 1]['type'] === 'divider') {
                    continue;
                }
            }

            $resolved[] = $serialized;
        }

        // Drop trailing divider.
        while ($resolved !== [] && $resolved[count($resolved) - 1]['type'] === 'divider') {
            array_pop($resolved);
        }

        $hasUrl = $this->url !== null && $this->url !== '';

        if ($resolved === [] && ! $hasUrl) {
            return null;
        }

        $newTab = $this->newTab ?? (bool) config('statamic.admin-bar.new_tab', true);

        return array_filter([
            'id' => $this->id,
            'type' => 'group',
            'label' => $this->label,
            'icon' => $this->icon,
            'url' => $hasUrl ? $this->url : null,
            'new_tab' => $hasUrl ? $newTab : null,
            'variant' => $this->variant,
            'items' => $resolved,
        ], static fn (mixed $value): bool => $value !== null);
    }
}
