<?php

namespace App\Support\Notifications;

use Illuminate\Support\Str;

final class WebPushMessage
{
    /**
     * @param  list<array{action: string, title: string, url?: string}>  $actions
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        public string $title,
        public string $body,
        public string $tag,
        public string $url,
        public array $actions = [],
        public array $data = [],
        public ?string $type = null,
        public bool $renotify = true,
    ) {}

    /**
     * @return array{
     *     title: string,
     *     body: string,
     *     tag: string,
     *     data: array<string, mixed>,
     *     actions: list<array{action: string, title: string, url?: string}>,
     * }
     */
    public function toArray(): array
    {
        $title = Str::limit(Str::squish(strip_tags($this->title)), 100, '');
        $body = Str::limit(Str::squish(strip_tags($this->body)), 240, '');
        $tag = Str::limit(Str::slug($this->tag) ?: 'gaudev-notification', 64, '');

        $data = array_filter([
            ...$this->data,
            'type' => $this->type,
            'url' => $this->url,
        ], static fn (mixed $value): bool => $value !== null && $value !== '');

        $actions = [];

        foreach (array_slice($this->actions, 0, 2) as $action) {
            $actionKey = trim($action['action']);
            $actionTitle = Str::limit(Str::squish(strip_tags($action['title'])), 40, '');

            if ($actionKey === '' || $actionTitle === '') {
                continue;
            }

            $item = [
                'action' => $actionKey,
                'title' => $actionTitle,
            ];

            if (isset($action['url']) && trim($action['url']) !== '') {
                $item['url'] = trim($action['url']);
            }

            $actions[] = $item;
        }

        return [
            'title' => $title,
            'body' => $body,
            'tag' => $tag,
            'data' => $data,
            'actions' => $actions,
        ];
    }
}
