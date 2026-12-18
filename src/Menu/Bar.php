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
    /** @var list<string> */
    private const array NAVIGATION_IDS = ['collections', 'taxonomies', 'globals', 'assets'];

    /** @var list<Item> */
    private array $items = [];

    /** @var array<string, bool> */
    private array $removed = [];

    /** @var list<string>|null */
    private ?array $onlyIds = null;

    /**
     * @param  list<Item>  $items
     * @return list<Item>
     */
    public static function sortItems(array $items): array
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

        // Track the last item inserted after each target so multiple `after('x')` calls preserve registration order.
        /** @var array<string, string> $lastAfter */
        $lastAfter = [];

        foreach ($anchored as $item) {
            $beforeTarget = $item->getBefore();
            $afterTarget = $item->getAfter();
            $lookupId = $beforeTarget ?? ($afterTarget !== null ? ($lastAfter[$afterTarget] ?? $afterTarget) : null);
            $insertAt = null;

            foreach ($ordered as $i => $candidate) {
                if ($candidate->id() === $lookupId) {
                    $insertAt = $beforeTarget !== null ? $i : $i + 1;

                    break;
                }
            }

            if ($insertAt === null) {
                $ordered[] = $item;
            } else {
                array_splice($ordered, $insertAt, 0, [$item]);
            }

            if ($afterTarget !== null) {
                $lastAfter[$afterTarget] = $item->id();
            }
        }

        return $ordered;
    }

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

    /**
     * Resolve an inline action while enforcing ancestor group visibility and top-level removal/only rules.
     *
     * @return array{status: 'ok'|'not_found'|'forbidden', action: ?ActionItem}
     */
    public function resolveAction(string $id, Context $context): array
    {
        $chain = $this->findChain($id);

        if ($chain === null) {
            return ['status' => 'not_found', 'action' => null];
        }

        $leaf = $chain[count($chain) - 1];

        if (! $leaf instanceof ActionItem || ! $leaf->hasHandler()) {
            return ['status' => 'not_found', 'action' => null];
        }

        $root = $chain[0];

        if ($this->isRemoved($root->id())) {
            return ['status' => 'not_found', 'action' => null];
        }

        foreach ($chain as $node) {
            if (isset($this->removed[$node->id()])) {
                return ['status' => 'not_found', 'action' => null];
            }

            if (! $node->isVisible($context)) {
                return ['status' => 'forbidden', 'action' => null];
            }
        }

        return ['status' => 'ok', 'action' => $leaf];
    }

    public function remove(string ...$ids): self
    {
        foreach ($this->expandIds(array_values($ids)) as $id) {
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
        $expanded = $this->expandIds($ids);
        $this->onlyIds = $expanded;

        $this->items = array_values(array_filter(
            $this->items,
            static fn (Item $item): bool => in_array($item->id(), $expanded, true),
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

        /** @var array<string, string> $sectionById */
        $sectionById = [];
        foreach ($visible as $item) {
            $sectionById[$item->id()] = $item->getSection() ?? 'start';
        }

        $start = [];
        $end = [];

        foreach ($visible as $item) {
            $section = $item->getSection();

            if ($section === null) {
                $targetId = $item->getBefore() ?? $item->getAfter();
                $section = $targetId !== null && isset($sectionById[$targetId])
                    ? $sectionById[$targetId]
                    : 'start';
            }

            if ($section === 'end') {
                $end[] = $item;
            } else {
                $start[] = $item;
            }
        }

        return [
            'start' => $this->serializeSection(self::sortItems($start), $context),
            'end' => $this->serializeSection(self::sortItems($end), $context),
        ];
    }

    /**
     * @return list<Item>|null
     */
    private function findChain(string $id): ?array
    {
        foreach ($this->items as $item) {
            if ($item->id() === $id) {
                return [$item];
            }

            if ($item instanceof GroupItem) {
                $nested = $item->findChildChain($id);
                if ($nested !== null) {
                    return [$item, ...$nested];
                }
            }
        }

        return null;
    }

    /**
     * @param  list<string>  $ids
     * @return list<string>
     */
    private function expandIds(array $ids): array
    {
        $expanded = [];

        foreach ($ids as $id) {
            $expanded[] = $id;

            if ($id === 'navigation') {
                $expanded = [...$expanded, ...self::NAVIGATION_IDS];
            }
        }

        return array_values(array_unique($expanded));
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
