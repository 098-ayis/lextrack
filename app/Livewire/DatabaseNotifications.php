<?php

namespace App\Livewire;

use App\Filament\Notifications\ClickableDatabaseNotification;
use App\Models\Document;
use App\Models\User;
use App\Notifications\AdminDocumentRequestSubmittedNotification;
use App\Notifications\AdminDocumentSubmittedNotification;
use App\Notifications\CalendarEventReminder;
use App\Notifications\DocumentAcceptedNotification;
use App\Notifications\DocumentCompletedNotification;
use App\Notifications\DocumentDeadlineReminder;
use App\Notifications\DocumentRejectedNotification;
use App\Support\RoleSecurity;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Livewire\Attributes\On;

class DatabaseNotifications extends \Filament\Livewire\DatabaseNotifications
{
    public string $notificationFilter = 'all';

    private const OPERATIONAL_NOTIFICATION_TYPES = [
        AdminDocumentRequestSubmittedNotification::class,
        AdminDocumentSubmittedNotification::class,
        CalendarEventReminder::class,
        DocumentDeadlineReminder::class,
    ];

    private const CLIENT_DOCUMENT_NOTIFICATION_TYPES = [
        DocumentAcceptedNotification::class,
        DocumentCompletedNotification::class,
        DocumentRejectedNotification::class,
    ];

    #[On('notificationClosed')]
    public function removeNotification(string $id): void
    {
        // Database notifications are retained permanently. The close event is
        // ignored so a notification cannot be deleted from the notification UI.
    }

    public function clearNotifications(): void
    {
        // Database notifications are retained permanently.
    }

    public function clearNotificationsAction(): Action
    {
        return parent::clearNotificationsAction()->hidden();
    }

    public function getNotificationsQuery(): Builder|Relation
    {
        $query = $this->getScopedNotificationsQuery();

        if ($this->notificationFilter === 'unread') {
            $query->unread();
        }

        return $query;
    }

    public function hasAnyNotifications(): bool
    {
        return $this->getScopedNotificationsQuery()->exists();
    }

    private function getScopedNotificationsQuery(): Builder|Relation
    {
        $query = parent::getNotificationsQuery();
        $user = $this->getUser();

        if ($user instanceof User && $user->hasRole(RoleSecurity::SUPER_ADMIN)) {
            $query->whereNotIn('type', self::OPERATIONAL_NOTIFICATION_TYPES);
        }

        return $query;
    }

    public function setNotificationFilter(string $filter): void
    {
        if (! in_array($filter, ['all', 'unread'], true)) {
            return;
        }

        $this->notificationFilter = $filter;
        $this->resetPage('database-notifications-page');
    }

    public function openNotification(string $id): void
    {
        if (! Str::isUuid($id)) {
            return;
        }

        $notification = $this->getNotificationsQuery()
            ->whereKey($id)
            ->first();

        if (! $notification) {
            return;
        }

        $redirectUrl = $this->getRedirectUrl($notification);

        $notification->markAsRead();

        if (! filled($redirectUrl)) {
            return;
        }

        $this->redirect($redirectUrl);
    }

    public function render(): View
    {
        return view('filament.admin.database-notifications');
    }

    public function getNotification(DatabaseNotification $notification): Notification
    {
        $renderedNotification = ClickableDatabaseNotification::fromDatabase($notification)
            ->actions([])
            ->icon($this->getNotificationIcon($notification))
            ->iconColor($this->getNotificationIconColor($notification))
            ->redirectUrl($this->getRedirectUrl($notification))
            ->date($this->formatNotificationDate($notification->getAttributeValue('created_at')));

        if (
            Filament::getCurrentPanel()?->getId() === 'client'
            && in_array($notification->type, self::CLIENT_DOCUMENT_NOTIFICATION_TYPES, true)
        ) {
            $document = Document::query()
                ->where('user_id', $this->getUser()?->getKey())
                ->find(data_get($notification->data, 'document_id'));

            $renderedNotification->title(
                $document?->clientFacingLabel() ?? 'Document',
            );

            if ($notification->type === DocumentCompletedNotification::class) {
                $renderedNotification->body(
                    'Your document is ready for release from the Legal Office.',
                );
            }
        }

        return $renderedNotification;
    }

    private function getNotificationIcon(DatabaseNotification $notification): string
    {
        $content = Str::lower(implode(' ', [
            class_basename((string) $notification->type),
            (string) data_get($notification->data, 'title'),
            (string) data_get($notification->data, 'body'),
        ]));

        return match (true) {
            str_contains($content, 'reject') => 'heroicon-o-x-circle',
            str_contains($content, 'accept')
                || str_contains($content, 'complete')
                || str_contains($content, 'fulfill')
                || str_contains($content, 'ready') => 'heroicon-o-check-circle',
            str_contains($content, 'deadline')
                || str_contains($content, 'calendar')
                || str_contains($content, 'reminder') => 'heroicon-o-calendar-days',
            str_contains($content, 'request') => 'heroicon-o-document-plus',
            str_contains($content, 'submit') => 'heroicon-o-document-arrow-up',
            str_contains($content, 'pending') => 'heroicon-o-clock',
            str_contains($content, 'security')
                || str_contains($content, 'access')
                || str_contains($content, 'permission')
                || str_contains($content, 'role') => 'heroicon-o-shield-exclamation',
            str_contains($content, 'user')
                || str_contains($content, 'account') => 'heroicon-o-user-circle',
            default => 'heroicon-o-bell-alert',
        };
    }

    private function getNotificationIconColor(DatabaseNotification $notification): string
    {
        $content = Str::lower(implode(' ', [
            class_basename((string) $notification->type),
            (string) data_get($notification->data, 'title'),
            (string) data_get($notification->data, 'body'),
        ]));

        return match (true) {
            str_contains($content, 'reject') => 'danger',
            str_contains($content, 'accept')
                || str_contains($content, 'complete')
                || str_contains($content, 'fulfill')
                || str_contains($content, 'ready') => 'success',
            str_contains($content, 'deadline')
                || str_contains($content, 'calendar')
                || str_contains($content, 'reminder') => 'warning',
            default => 'gray',
        };
    }

    private function getRedirectUrl(DatabaseNotification $notification): ?string
    {
        $redirectUrl = data_get($notification->data, 'redirect_url');

        if (filled($redirectUrl)) {
            return $this->normalizeRedirectUrl((string) $redirectUrl);
        }

        $legacyUrl = collect(data_get($notification->data, 'actions', []))
            ->pluck('url')
            ->first(fn ($url): bool => filled($url));

        return $this->normalizeRedirectUrl($legacyUrl);
    }

    private function normalizeRedirectUrl(?string $url): ?string
    {
        if (blank($url)) {
            return null;
        }

        $parts = parse_url($url);
        $path = $parts['path'] ?? '';

        if (preg_match('#^/client/documents/(\d+)$#', $path, $matches)) {
            $publicId = Document::query()
                ->whereKey((int) $matches[1])
                ->value('public_id');

            if (blank($publicId)) {
                return null;
            }

            $query = [];
            parse_str($parts['query'] ?? '', $query);

            $tab = $query['tab'] ?? 'all';
            $tab = in_array($tab, [
                'all',
                'pending',
                'in_progress',
                'completed',
                'rejected',
                'requested',
            ], true) ? $tab : 'all';

            return url(
                '/client/documents?tab='.$tab.
                '&document='.$publicId
            );
        }

        if (preg_match('#^/admin/documents/(\d+)$#', $path, $matches)) {
            $publicId = Document::query()
                ->whereKey((int) $matches[1])
                ->value('public_id');

            if (blank($publicId)) {
                return null;
            }

            $query = [];
            parse_str($parts['query'] ?? '', $query);

            $section = $query['section'] ?? 'pending';
            $section = in_array($section, [
                'pending',
                'incoming',
                'outgoing',
                'completed',
                'rejected',
                'archived',
            ], true) ? $section : 'pending';

            return url(
                '/admin/incoming?section='.$section.
                '&document='.$publicId
            );
        }

        return $url;
    }
}
