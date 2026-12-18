<?php

declare(strict_types=1);

namespace ElSchneider\StatamicAdminBar\Menu;

use Closure;
use ElSchneider\StatamicAdminBar\Menu\Items\ActionItem;
use ElSchneider\StatamicAdminBar\Menu\Items\BadgeItem;
use ElSchneider\StatamicAdminBar\Menu\Items\GroupItem;
use ElSchneider\StatamicAdminBar\Menu\Items\Item;
use ElSchneider\StatamicAdminBar\Menu\Items\LinkItem;

final class Bar
{
    /** @var list<Item> */
    private array $items = [];

    /** @var array<string, bool> */
    private array $removed = [];

    /** @var list<string>|null */
    private ?array $onlyIds = null;

    public function link(string $id, string $label): LinkItem
    {
        $item = new LinkItem($id, $label);
        $this->items[] = $item;

        return $item;
    }

    public function action(string $id, string $label): ActionItem
    {
        $item = new ActionItem($id, $label);
        $this->items[] = $item;

        return $item;
    }

    /**
     * @param  Closure(Group): void|null  $callback
     */
    public function group(string $id, string $label, ?Closure $callback = null): GroupItem
    {
        $item = new GroupItem($id, $label);

        if ($callback !== null) {
            $item->items($callback);
        }

        $this->items[] = $item;

        return $item;
    }

    public function badge(string $id, string $label): BadgeItem
    {
        $item = new BadgeItem($id, $label);
        $this->items[] = $item;

        return $item;
    }

    public function find(string $id): ?Item
    {
        foreach ($this->items as $item) {
            if ($item->id() === $id) {
                return $item;
            }

            if ($item instanceof GroupItem) {
                $nested = $item->findChild($id);
                if ($nested !== null) {
                    return $nested;
                }
            }
        }

        return null;
    }

    public function findAction(string $id): ?ActionItem
    {
        $item = $this->find($id);

        return $item instanceof ActionItem ? $item : null;
    }

    public function remove(string ...$ids): self
    {
        $expanded = [];

        foreach ($ids as $id) {
            $expanded[] = $id;

            if ($id === 'navigation') {
                array_push($expanded, 'collections', 'taxonomies', 'globals', 'assets');
            }
        }

        foreach ($expanded as $id) {
            $this->removed[$id] = true;

            $this->items = array_values(array_filter(
                $this->items,
                static fn (Item $item): bool => $item->id() !== $id,
            ));

            foreach ($this->items as $item) {
                if ($item instanceof GroupItem) {
                    $item->removeChild($id);
                }
            }
        }

        return $this;
    }

    public function isRemoved(string $id): bool
    {
        if (isset($this->removed[$id])) {
            return true;
        }

        return $this->onlyIds !== null && ! in_array($id, $this->onlyIds, true);
    }

    /**
     * @param  list<string>  $ids
     */
    public function only(array $ids): self
    {
        $this->onlyIds = $ids;

        $this->items = array_values(array_filter(
            $this->items,
            static fn (Item $item): bool => in_array($item->id(), $ids, true),
        ));

        return $this;
    }

    /**
     * @return array{start: list<array<string, mixed>>, end: list<array<string, mixed>>}
     */
    public function resolve(Context $context): array
    {
        $visible = array_values(array_filter(
            $this->items,
            fn (Item $item): bool => ! $this->isRemoved($item->id()) && $item->isVisible($context),
        ));

        $start = [];
        $end = [];

        foreach ($visible as $item) {
            if ($item->getSection() === 'end') {
                $end[] = $item;
            } else {
                $start[] = $item;
            }
        }

        return [
            'start' => $this->serializeSection($this->sortItems($start), $context),
            'end' => $this->serializeSection($this->sortItems($end), $context),
        ];
    }

    /**
     * @param  list<Item>  $items
     * @return list<Item>
     */
    private function sortItems(array $items): array
    {
        $anchored = [];
        $base = [];

        foreach ($items as $index => $item) {
            if ($item->getBefore() !== null || $item->getAfter() !== null) {
                $anchored[] = $item;
            } else {
                $base[] = ['item' => $item, 'index' => $index];
            }
        }

        usort($base, static function (array $a, array $b): int {
            $orderDiff = $a['item']->getOrder() <=> $b['item']->getOrder();

            return $orderDiff !== 0 ? $orderDiff : ($a['index'] <=> $b['index']);
        });

        /** @var list<Item> $ordered */
        $ordered = array_map(static fn (array $row): Item => $row['item'], $base);

        foreach ($anchored as $item) {
            $targetId = $item->getBefore() ?? $item->getAfter();
            $insertAt = null;

            foreach ($ordered as $i => $candidate) {
                if ($candidate->id() === $targetId) {
                    $insertAt = $item->getBefore() !== null ? $i : $i + 1;

                    break;
                }
            }

            if ($insertAt === null) {
                $ordered[] = $item;
            } else {
                array_splice($ordered, $insertAt, 0, [$item]);
            }
        }

        return $ordered;
    }

    /**
     * @param  list<Item>  $items
     * @return list<array<string, mixed>>
     */
    private function serializeSection(array $items, Context $context): array
    {
        $result = [];

        foreach ($items as $item) {
            $serialized = $item->toArray($context);
            if ($serialized !== null) {
                $result[] = $serialized;
            }
        }

        return $result;
    }
}
