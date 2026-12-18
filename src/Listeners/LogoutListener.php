<?php

declare(strict_types=1);

namespace ElSchneider\StatamicAdminBar\Listeners;

use ElSchneider\StatamicAdminBar\Access;
use Illuminate\Auth\Events\Logout;

final class LogoutListener
{
    public function __construct(private readonly Access $access) {}

    public function handle(Logout $event): void
    {
        $this->access->forgetHintCookie();
    }
}
