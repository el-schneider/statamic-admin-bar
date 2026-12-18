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
        if ($event->guard !== $this->access->cpGuardName()) {
            return;
        }

        if ($this->access->canView($event->user)) {
            $this->access->queueHintCookie();
        } elseif ($this->access->hasHintCookie()) {
            $this->access->forgetHintCookie();
        }
    }
}
