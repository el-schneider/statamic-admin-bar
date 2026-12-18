<?php

declare(strict_types=1);

namespace ElSchneider\StatamicAdminBar\Listeners;

use ElSchneider\StatamicAdminBar\Access;
use Illuminate\Auth\Events\Login;

final class LoginListener
{
    public function __construct(private readonly Access $access) {}

    public function handle(Login $event): void
    {
        if ($this->access->canView($event->user)) {
            $this->access->queueHintCookie();
        }
    }
}
