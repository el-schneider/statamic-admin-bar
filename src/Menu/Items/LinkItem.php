<?php

declare(strict_types=1);

namespace ElSchneider\StatamicAdminBar\Menu\Items;

use ElSchneider\StatamicAdminBar\Menu\Context;

final class LinkItem extends Item
{
    private ?string $url = null;

    private ?bool $newTab = null;

    private ?string $badge = null;

    private string $badgeVariant = 'outline';

    private string $variant = 'default';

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

    public function badge(?string $badge, string $variant = 'outline'): self
    {
        $this->badge = $badge;
        $this->badgeVariant = $variant;

        return $this;
    }

    public function variant(string $variant): self
    {
        $this->variant = $variant;

        return $this;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function toArray(Context $context): ?array
    {
        if ($this->url === null || $this->url === '') {
            return null;
        }

        $newTab = $this->newTab ?? (bool) config('statamic.admin-bar.new_tab', true);

        return array_filter([
            'id' => $this->id,
            'type' => 'link',
            'label' => $this->label,
            'url' => $this->url,
            'icon' => $this->icon,
            'new_tab' => $newTab,
            'badge' => $this->badge,
            'badge_variant' => $this->badge !== null ? $this->badgeVariant : null,
            'variant' => $this->variant,
        ], static fn (mixed $value): bool => $value !== null);
    }
}
