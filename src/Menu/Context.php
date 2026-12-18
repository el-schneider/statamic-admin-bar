<?php

declare(strict_types=1);

namespace ElSchneider\StatamicAdminBar\Menu;

use Illuminate\Http\Request;
use Statamic\Auth\User;
use Statamic\Entries\Entry;
use Statamic\Sites\Site;
use Statamic\Taxonomies\LocalizedTerm;

final readonly class Context
{
    public function __construct(
        public User $user,
        public Site $site,
        public string $url,
        public string $path,
        public Entry|LocalizedTerm|null $content,
        public Request $request,
    ) {}

    public function entry(): ?Entry
    {
        return $this->content instanceof Entry ? $this->content : null;
    }

    public function term(): ?LocalizedTerm
    {
        return $this->content instanceof LocalizedTerm ? $this->content : null;
    }
}
