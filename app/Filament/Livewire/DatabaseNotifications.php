<?php

namespace App\Filament\Livewire;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Livewire\DatabaseNotifications as FilamentDatabaseNotifications;
use Filament\Notifications\Notification;
use Filament\Support\Components\Attributes\Unexposed;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Notifications\DatabaseNotification;

class DatabaseNotifications extends FilamentDatabaseNotifications
{
    /** @return MorphMany<DatabaseNotification, User> */
    #[Unexposed]
    public function getNotificationsQuery(): MorphMany
    {
        $user = $this->getUser();

        abort_unless($user instanceof User, 401);

        return $user->notifications()->where(function (Builder $query): void {
            $query->where('data->format', 'filament')
                ->orWhereNotNull('data->title')
                ->orWhereNotNull('data->message');
        });
    }

    #[Unexposed]
    public function getNotification(DatabaseNotification $notification): Notification
    {
        $data = $notification->data;

        if (($data['format'] ?? null) === 'filament') {
            return parent::getNotification($notification);
        }

        $title = is_string($data['title'] ?? null) ? $data['title'] : __('Notification');
        $body = is_string($data['message'] ?? null) ? strip_tags($data['message']) : '';

        $result = Notification::make($notification->getKey())
            ->title($title)
            ->body($body)
            ->info()
            ->date($this->formatNotificationDate($notification->created_at));

        $url = $data['url'] ?? null;
        $host = is_string($url) ? parse_url($url, PHP_URL_HOST) : null;
        $scheme = is_string($url) ? parse_url($url, PHP_URL_SCHEME) : null;
        $applicationHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        $relative = is_string($url) && str_starts_with($url, '/') && ! str_starts_with($url, '//') && ! str_contains($url, '\\');

        if (is_string($url) && ! preg_match('/[\x00-\x1F]/', $url)
            && ($relative || (in_array($scheme, ['http', 'https'], true) && is_string($host) && $host === $applicationHost))) {
            $result->actions([Action::make('open')->label(__('Consulter'))->url($url)->markAsRead()]);
        }

        return $result;
    }
}
