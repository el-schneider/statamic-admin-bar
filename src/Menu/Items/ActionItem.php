<?php

declare(strict_types=1);

namespace ElSchneider\StatamicAdminBar\Menu\Items;

use Closure;
use ElSchneider\StatamicAdminBar\Menu\Context;

final class ActionItem extends Item
{
    private ?string $url = null;

    private string $method = 'POST';

    private ?Closure $handler = null;

    private bool $reload = false;

    private ?string $confirm = null;

    private string $variant = 'default';

    public function handle(Closure $callback): self
    {
        $this->handler = $callback;
        $this->url = null;
        $this->method = 'POST';

        return $this;
    }

    public function post(string $url): self
    {
        $this->url = $url;
        $this->method = 'POST';
        $this->handler = null;

        return $this;
    }

    public function put(string $url): self
    {
        $this->url = $url;
        $this->method = 'PUT';
        $this->handler = null;

        return $this;
    }

    public function delete(string $url): self
    {
        $this->url = $url;
        $this->method = 'DELETE';
        $this->handler = null;

        return $this;
    }

    public function reload(bool $reload = true): self
    {
        $this->reload = $reload;

        return $this;
    }

    public function confirm(?string $message): self
    {
        $this->confirm = $message;

        return $this;
    }

    public function variant(string $variant): self
    {
        $this->variant = $variant;

        return $this;
    }

    public function hasHandler(): bool
    {
        return $this->handler !== null;
    }

    /**
     * @return array{message: string, reload: bool}
     */
    public function execute(Context $context): array
    {
        if ($this->handler === null) {
            return [
                'message' => '',
                'reload' => $this->reload,
            ];
        }

        $result = ($this->handler)($context);

        if (is_array($result)) {
            $message = is_string($result['message'] ?? null) ? $result['message'] : '';
            $reload = is_bool($result['reload'] ?? null) ? $result['reload'] : $this->reload;

            return [
                'message' => $message,
                'reload' => $reload,
            ];
        }

        return [
            'message' => is_string($result) ? $result : (string) __('statamic-admin-bar::strings.action_completed'),
            'reload' => $this->reload,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function toArray(Context $context): ?array
    {
        $url = $this->handler !== null
            ? route('statamic.admin-bar.action', ['id' => $this->id])
            : $this->url;

        if ($url === null || $url === '') {
            return null;
        }

        return array_filter([
            'id' => $this->id,
            'type' => 'action',
            'label' => $this->label,
            'url' => $url,
            'method' => $this->method,
            'icon' => $this->icon,
            'reload' => $this->reload,
            'confirm' => $this->confirm,
            'variant' => $this->variant,
            'class' => $this->class,
        ], static fn (mixed $value): bool => $value !== null);
    }
}
