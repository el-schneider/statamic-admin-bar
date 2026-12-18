<?php

declare(strict_types=1);

namespace ElSchneider\StatamicAdminBar\Tags;

use ElSchneider\StatamicAdminBar\Renderer;
use Statamic\Tags\Tags;

final class AdminBar extends Tags
{
    public function __construct(private readonly Renderer $renderer) {}

    public function index(): string
    {
        return $this->renderer->render();
    }
}
