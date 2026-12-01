<?php

namespace App\Notifications;

use App\Models\Document;
use App\Services\SystemSettingService;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DocumentCompletedNotification extends Notification
{
    public function __construct(
        public Document $document,
    ) {}

    public function via(object $notifiable): array
    {
        if (! SystemSettingService::notificationsEnabled()) {
            return [];
        }

        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(
                'Document ready for release: '.
                $this->document->clientFacingLabel()
            )
            ->greeting('Hello, '.$notifiable->name.'!')
            ->line('Your document is ready for release from the Legal Office.')
            ->line('Document: '.$this->document->clientFacingLabel())
            ->line('Status: For Release')
            ->action(
                'View Document',
                url('/client/documents/'.$this->document->public_id)
            )
            ->line(
                'You can view the document and its latest status in LexTrack.'
            );
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            ...FilamentNotification::make()
                ->title($this->document->clientFacingLabel())
                ->body(
                    'Your document is ready for release from the Legal Office.'
                )
                ->success()
                ->getDatabaseMessage(),
            'document_id' => $this->document->document_id,
            'redirect_url' => url(
                '/client/documents?tab=completed&document='.
                $this->document->public_id
            ),
        ];
    }
}
