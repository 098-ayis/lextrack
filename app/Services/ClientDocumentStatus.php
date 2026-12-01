<?php

namespace App\Services;

use App\Models\Document;

class ClientDocumentStatus
{
    /**
     * Reduce staff workflow states to the small set that is safe for
     * unauthenticated QR visitors.
     *
     * @return array{status: string, label: string, description: string, color: string}
     */
    public function for(Document|string|null $document): array
    {
        $rawStatus = $document instanceof Document
            ? (string) $document->status
            : (string) $document;

        $status = match ($rawStatus) {
            'pending' => 'pending',
            'rejected' => 'rejected',
            'completed', 'archived', 'for_release', 'ready_for_pickup' => 'completed',
            default => 'in_progress',
        };

        return match ($status) {
            'pending' => [
                'status' => 'pending',
                'label' => 'Pending',
                'description' => 'Your document was received and is waiting for review.',
                'color' => '#d97706',
            ],
            'completed' => [
                'status' => 'completed',
                'label' => 'For Release',
                'description' => 'Your document is ready for release.',
                'color' => '#16a34a',
            ],
            'rejected' => [
                'status' => 'rejected',
                'label' => 'Rejected',
                'description' => 'Your document could not be processed. Please sign in or contact the Legal Affairs Office for guidance.',
                'color' => '#dc2626',
            ],
            default => [
                'status' => 'in_progress',
                'label' => 'In Progress',
                'description' => 'Your document is being processed by the Legal Affairs Office.',
                'color' => '#2563eb',
            ],
        };
    }

    /**
     * Keep client-relevant office routing visible without exposing the
     * assigned action, staff notes, or other internal workflow data.
     *
     * @return array{status: string, label: string, description: string, color: string}
     */
    public function forClient(Document $document): array
    {
        $rawStatus = (string) $document->status;

        if ($rawStatus === 'returned'
            || (filled($document->returned_from) && in_array($rawStatus, ['in_progress', 'outgoing'], true))) {
            $office = trim((string) $document->returned_from);

            return [
                'status' => 'returned',
                'label' => $office !== '' ? 'Returned from '.$office : 'Returned',
                'description' => $office !== ''
                    ? 'Your document was returned from '.$office.'.'
                    : 'Your document was returned to the Legal Affairs Office.',
                'color' => '#ea580c',
            ];
        }

        if ($rawStatus === 'outgoing') {
            $office = trim((string) $document->sent_to);

            return [
                'status' => 'outgoing',
                'label' => $office !== '' ? 'Sent to '.$office : 'Outgoing',
                'description' => $office !== ''
                    ? 'Your document was sent to '.$office.'.'
                    : 'Your document was sent to the receiving office.',
                'color' => '#7c3aed',
            ];
        }

        return $this->for($document);
    }
}
