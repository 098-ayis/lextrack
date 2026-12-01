<?php

namespace Tests\Unit;

use App\Models\Document;
use App\Notifications\DocumentAcceptedNotification;
use App\Notifications\DocumentCompletedNotification;
use App\Notifications\DocumentRejectedNotification;
use App\Services\ClientDocumentStatus;
use App\Services\DocumentStatusTimeline;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ClientDocumentParticularsPrivacyTest extends TestCase
{
    public function test_client_facing_label_never_falls_back_to_particulars(): void
    {
        $document = new Document([
            'lao_number' => 'LAO-26-001',
            'particulars' => 'PRIVATE PARTICULARS',
        ]);

        $this->assertSame('LAO-26-001', $document->clientFacingLabel());

        $document->lao_number = null;

        $this->assertSame('Document', $document->clientFacingLabel());
    }

    public function test_client_notifications_do_not_include_particulars(): void
    {
        $document = new Document([
            'lao_number' => 'LAO-26-001',
            'particulars' => 'PRIVATE PARTICULARS',
            'status' => 'completed',
        ]);
        $recipient = (object) ['name' => 'Client'];

        $notifications = [
            new DocumentAcceptedNotification($document),
            new DocumentRejectedNotification($document),
            new DocumentCompletedNotification($document),
        ];

        foreach ($notifications as $notification) {
            $mail = $notification->toMail($recipient);
            $database = $notification->toDatabase($recipient);

            $this->assertStringNotContainsString('PRIVATE PARTICULARS', (string) $mail->subject);
            $this->assertStringNotContainsString(
                'PRIVATE PARTICULARS',
                implode(' ', $mail->introLines),
            );
            $this->assertStringNotContainsString(
                'PRIVATE PARTICULARS',
                json_encode($database, JSON_THROW_ON_ERROR),
            );
        }
    }

    public function test_completed_internal_status_is_displayed_as_for_release(): void
    {
        $document = new Document([
            'lao_number' => 'LAO-26-001',
            'status' => 'completed',
        ]);
        $document->created_at = Carbon::parse('2026-12-01 09:00:00');
        $document->updated_at = Carbon::parse('2026-12-01 10:00:00');
        $document->setRelation('activityLogs', collect());

        $this->assertSame('For Release', $document->statusLabel());
        $this->assertSame(
            'For Release',
            app(ClientDocumentStatus::class)->for($document)['label'],
        );
        $this->assertSame(
            'For Release',
            collect(app(DocumentStatusTimeline::class)->build($document))->last()['title'],
        );

        $mail = (new DocumentCompletedNotification($document))
            ->toMail((object) ['name' => 'Client']);
        $mailText = implode(' ', $mail->introLines);

        $this->assertStringContainsString('Status: For Release', $mailText);
        $this->assertStringNotContainsString('Status: Completed', $mailText);
    }

    public function test_public_qr_status_view_does_not_render_particulars(): void
    {
        $document = new Document([
            'lao_number' => 'LAO-26-001',
            'document_type' => 'Contract',
            'office_unit' => 'Legal Affairs Office',
            'action_type' => 'PRIVATE STAFF ACTION',
            'particulars' => 'PRIVATE PARTICULARS',
            'status' => 'outgoing',
            'sent_to' => 'PRIVATE ROUTING OFFICE',
            'returned_from' => 'PRIVATE RETURN OFFICE',
            'rejection_reason' => 'PRIVATE INTERNAL REASON',
        ]);
        $document->created_at = Carbon::parse('2026-12-01 09:00:00');
        $document->updated_at = Carbon::parse('2026-12-01 10:00:00');
        $document->setRelation('documentType', null);
        $document->setRelation('officeUnit', null);
        $document->setRelation('actionType', null);
        $document->setRelation('user', null);

        $html = view('documents.public-status', ['document' => $document])->render();

        $this->assertStringNotContainsString('PRIVATE PARTICULARS', $html);
        $this->assertStringNotContainsString('<dt>Particulars</dt>', $html);
        $this->assertStringNotContainsString('PRIVATE STAFF ACTION', $html);
        $this->assertStringNotContainsString('PRIVATE ROUTING OFFICE', $html);
        $this->assertStringNotContainsString('PRIVATE RETURN OFFICE', $html);
        $this->assertStringNotContainsString('PRIVATE INTERNAL REASON', $html);
        $this->assertStringNotContainsString('LAO-26-001', $html);
        $this->assertStringNotContainsString('LAO Number', $html);
        $this->assertStringNotContainsString('Office / Unit', $html);
        $this->assertStringNotContainsString('Action Taken', $html);
        $this->assertStringContainsString('In Progress', $html);
    }

    public function test_client_timeline_shows_office_routing_but_not_staff_actions(): void
    {
        $document = new Document([
            'lao_number' => 'LAO-26-001',
            'status' => 'outgoing',
            'action_type' => 'PRIVATE STAFF ACTION',
            'sent_to' => 'Office of the President',
        ]);
        $document->created_at = Carbon::parse('2026-12-01 09:00:00');
        $document->updated_at = Carbon::parse('2026-12-01 10:00:00');
        $document->setRelation('activityLogs', collect([
            (object) [
                'action_type' => 'Document updated',
                'action_details' => 'Internal action was assigned.',
                'old_value' => json_encode(['action_type' => null]),
                'new_value' => json_encode(['action_type' => 'PRIVATE STAFF ACTION']),
                'created_at' => Carbon::parse('2026-12-01 09:30:00'),
            ],
            (object) [
                'action_type' => 'Document moved to outgoing',
                'action_details' => 'Sent to Office of the President on 2026-12-01.',
                'old_value' => null,
                'new_value' => null,
                'created_at' => Carbon::parse('2026-12-01 10:00:00'),
            ],
        ]));

        $timeline = app(DocumentStatusTimeline::class)->build($document);
        $encodedTimeline = json_encode($timeline, JSON_THROW_ON_ERROR);

        $this->assertCount(2, $timeline);
        $this->assertSame('Pending', $timeline[0]['title']);
        $this->assertSame('Sent to Office of the President', $timeline[1]['title']);
        $this->assertStringContainsString('Office of the President', $encodedTimeline);
        $this->assertStringNotContainsString('PRIVATE STAFF ACTION', $encodedTimeline);
        $this->assertStringNotContainsString('Internal action was assigned', $encodedTimeline);
        $this->assertStringNotContainsString('Action Taken', $encodedTimeline);
    }
}
