<?php

declare(strict_types=1);

namespace ElSchneider\StatamicAdminBar\Menu;

use Closure;
use ElSchneider\StatamicAdminBar\Menu\Items\ActionItem;
use ElSchneider\StatamicAdminBar\Menu\Items\BadgeItem;
use ElSchneider\StatamicAdminBar\Menu\Items\DividerItem;
use ElSchneider\StatamicAdminBar\Menu\Items\GroupItem;
use ElSchneider\StatamicAdminBar\Menu\Items\LinkItem;

final class Group
{
    private int $dividerCount = 0;

    public function __construct(private readonly GroupItem $parent) {}

    public function link(string $id, string $label): LinkItem
    {
        $item = new LinkItem($id, $label);
        $this->parent->addChild($item);

        return $item;
    }

    public function action(string $id, string $label): ActionItem
    {
        $item = new ActionItem($id, $label);
        $this->parent->addChild($item);

        return $item;
    }

    /**
     * @param  Closure(self): void|null  $callback
     */
    public function group(string $id, string $label, ?Closure $callback = null): GroupItem
    {
        $item = new GroupItem($id, $label);

        if ($callback !== null) {
            $item->items($callback);
        }

        $this->parent->addChild($item);

        return $item;
    }

    public function badge(string $id, string $label): BadgeItem
    {
        $item = new BadgeItem($id, $label);
        $this->parent->addChild($item);

        return $item;
    }

    public function divider(): DividerItem
    {
        $this->dividerCount++;
        $item = new DividerItem($this->parent->id().'-divider-'.$this->dividerCount);
        $this->parent->addChild($item);

        return $item;
    }
}
