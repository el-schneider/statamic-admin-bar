<?php

declare(strict_types=1);

namespace ElSchneider\StatamicAdminBar\Menu\Items;

use ElSchneider\StatamicAdminBar\Menu\Context;

final class BadgeItem extends Item
{
    private string $variant = 'default';

    private ?string $url = null;

    private ?bool $newTab = null;

    private ?string $title = null;

    public function variant(string $variant): self
    {
        $this->variant = $variant;

        return $this;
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

    public function title(?string $title): self
    {
        $this->title = $title;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Context $context): array
    {
        $newTab = $this->newTab ?? (bool) config('statamic.admin-bar.new_tab', true);

        return array_filter([
            'id' => $this->id,
            'type' => 'badge',
            'label' => $this->label,
            'variant' => $this->variant,
            'icon' => $this->icon,
            'url' => $this->url,
            'new_tab' => $this->url !== null ? $newTab : null,
            'title' => $this->title,
            'class' => $this->class,
        ], static fn (mixed $value): bool => $value !== null);
    }
}
