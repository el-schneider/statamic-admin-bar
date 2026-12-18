<?php

declare(strict_types=1);

namespace ElSchneider\StatamicAdminBar\Menu\Items;

use Closure;
use ElSchneider\StatamicAdminBar\Menu\Context;
use ElSchneider\StatamicAdminBar\Menu\Group;

final class GroupItem extends Item
{
    /** @var list<Item> */
    private array $children = [];

    private ?string $url = null;

    private ?bool $newTab = null;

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

    /**
     * @return list<Item>
     */
    public function children(): array
    {
        return $this->children;
    }

    public function url(?string $url): self
    {
        $this->url = $url;

        return $this;
    }

    public function newTab(bool $newTab = true): self
    {
        $this->newTab = $newTab;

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

        foreach ($this->children as $child) {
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

        if ($resolved === [] && ($this->url === null || $this->url === '')) {
            return null;
        }

        $newTab = $this->newTab ?? (bool) config('statamic.admin-bar.new_tab', true);

        return array_filter([
            'id' => $this->id,
            'type' => 'group',
            'label' => $this->label,
            'icon' => $this->icon,
            'url' => $this->url,
            'new_tab' => $this->url !== null ? $newTab : null,
            'class' => $this->class,
            'items' => $resolved,
        ], static fn (mixed $value): bool => $value !== null);
    }
}
