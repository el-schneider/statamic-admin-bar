<?php

declare(strict_types=1);

namespace ElSchneider\StatamicAdminBar\Menu\Items;

use ElSchneider\StatamicAdminBar\Menu\Context;

final class DividerItem extends Item
{
    public function __construct(string $id = 'divider')
    {
        parent::__construct($id);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Context $context): array
    {
        return [
            'id' => $this->id,
            'type' => 'divider',
        ];
    }
}
