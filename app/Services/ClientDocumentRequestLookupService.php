<?php

namespace App\Services;

use App\Models\DocumentRequest;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\User;

class ClientDocumentRequestLookupService
{
    private const NO_AUTHORIZED_MATCH = 'I couldn’t find an authorized document request.';

    /**
     * Resolve the newest request belonging to the authenticated client.
     * Request IDs are never used without the owner scope in Laravel.
     *
     * @return array{reply: string, request_id: ?int, status: ?string}
     */
    public function latestResult(User $user, string $language = 'english'): array
    {
        $request = $this->ownedRequests($user)
            ->latest('date_of_request')
            ->latest('request_id')
            ->first($this->requestFields());

        return $request
            ? $this->resultFor($user, $request, $language)
            : $this->result('You have no document requests yet.');
    }

    /**
     * @return array{reply: string, request_id: ?int, status: ?string}
     */
    public function byIdResult(User $user, int $requestId, string $language = 'english'): array
    {
        $request = $this->ownedRequests($user)
            ->where('request_id', $requestId)
            ->first($this->requestFields());

        return $request
            ? $this->resultFor($user, $request, $language)
            : $this->result(self::NO_AUTHORIZED_MATCH);
    }

    /**
     * Return an explicitly requested aspect of an already selected request.
     * The owner query is repeated for every follow-up.
     *
     * @return array{reply: string, request_id: ?int, status: ?string}
     */
    public function detailsByIdResult(User $user, int $requestId, string $topic = 'summary', string $language = 'english'): array
    {
        $request = $this->ownedRequests($user)
            ->where('request_id', $requestId)
            ->first($this->requestFields());

        if (! $request) {
            return $this->result(self::NO_AUTHORIZED_MATCH);
        }

        $reply = match ($topic) {
            'status' => $this->statusReply($request, $language),
            'requested_date' => $this->requestedDateReply($request, $language),
            'rejection_reason' => $this->rejectionReasonReply($request, $language),
            'copy_type' => $this->copyTypeReply($request, $language),
            'pickup' => $this->pickupReply($request, $language),
            'download' => $this->downloadReply($user, $request, $language),
            default => $this->formatRequest($user, $request, $language),
        };

        return $this->result($reply, (int) $request->request_id, (string) $request->status);
    }

    /** @return array<string, int> */
    public function countsByStatus(User $user): array
    {
        $statuses = ['pending', 'for_release', 'ready_for_pickup', 'completed', 'rejected'];
        $counts = $this->ownedRequests($user)
            ->select('status')
            ->selectRaw('COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return collect($statuses)
            ->mapWithKeys(static fn (string $status): array => [$status => (int) ($counts[$status] ?? 0)])
            ->all();
    }

    public function countByStatus(User $user, string $status): int
    {
        return $this->countsByStatus($user)[$status] ?? 0;
    }

    /**
     * Return the newest authorized request ID for internal, session-scoped
     * context. The ID is never exposed in a chatbot response.
     */
    public function latestAuthorizedId(User $user): ?int
    {
        $requestId = $this->ownedRequests($user)
            ->latest('date_of_request')
            ->latest('request_id')
            ->value('request_id');

        return $requestId !== null ? (int) $requestId : null;
    }

    public function statusLabelForChat(string $status): string
    {
        return match ($status) {
            'pending' => 'pending document requests',
            'for_release' => 'requests for release',
            'ready_for_pickup' => 'requests ready for pickup',
            'completed' => 'document requests marked for release',
            'rejected' => 'rejected document requests',
            default => 'document requests',
        };
    }
    public function displayStatusLabelForChat(string $status): string
    {
        return $this->statusLabel($status);
    }


    /**
     * @return list<array{
     *     request_id: int,
     *     status: string,
     *     copy_type: ?string,
     *     purpose: ?string,
     *     purpose_details: ?string,
     *     requested_at: string,
     *     pickup_at: ?string,
     *     processed_at: ?string,
     *     rejection_reason: ?string
     * }>
     */
    public function authorizedChoices(
        User $user,
        int $limit = 10,
        ?string $status = null,
        ?int $excludeRequestId = null,
    ): array
    {
        return $this->authorizedChoicesResult(
            $user,
            $limit,
            $status,
            $excludeRequestId,
        )['choices'];
    }

    /**
     * Count every authorized match while returning only the safe display
     * window. Dates are inclusive and apply to the real request date field.
     *
     * @return array{total: int, choices: list<array<string, mixed>>}
     */
    public function authorizedChoicesResult(
        User $user,
        int $limit = 10,
        ?string $status = null,
        ?int $excludeRequestId = null,
        ?string $dateFrom = null,
        ?string $dateTo = null,
    ): array
    {
        $allowedStatuses = ['pending', 'for_release', 'ready_for_pickup', 'completed', 'rejected'];
        if ($status !== null && ! in_array($status, $allowedStatuses, true)) {
            return ['total' => 0, 'choices' => []];
        }

        $query = $this->ownedRequests($user);
        if ($status !== null) {
            $query->where('status', $status);
        }
        if ($excludeRequestId !== null) {
            $query->where('request_id', '!=', $excludeRequestId);
        }
        if ($dateFrom !== null && $dateTo !== null) {
            $query->whereBetween('date_of_request', [$dateFrom, $dateTo]);
        }

        $total = (clone $query)->count();
        $choices = $query
            ->latest('date_of_request')
            ->latest('request_id')
            ->limit(max(1, min($limit, 10)))
            ->get([
                'request_id',
                'status',
                'copy_type',
                'purpose',
                'purpose_details',
                'date_of_request',
                'pickup_at',
                'date_processed',
                'rejection_reason',
            ])
            ->map(static fn (DocumentRequest $request): array => [
                'request_id' => (int) $request->request_id,
                'status' => (string) $request->status,
                'copy_type' => filled($request->copy_type) ? (string) $request->copy_type : null,
                'purpose' => filled($request->purpose) ? (string) $request->purpose : null,
                'purpose_details' => filled($request->purpose_details) ? (string) $request->purpose_details : null,
                'requested_at' => $request->date_of_request?->format('F j, Y') ?? 'date unavailable',
                'pickup_at' => $request->pickup_at?->format('F j, Y g:i A'),
                'processed_at' => $request->date_processed?->format('F j, Y'),
                'rejection_reason' => $request->status === 'rejected' && filled($request->rejection_reason)
                    ? (string) $request->rejection_reason
                    : null,
            ])
            ->all();

        return ['total' => $total, 'choices' => $choices];
    }

    private function ownedRequests(User $user)
    {
        return DocumentRequest::query()->where('user_id', $user->getKey());
    }

    /** @return list<string> */
    private function requestFields(): array
    {
        return [
            'request_id',
            'document_id',
            'status',
            'copy_type',
            'purpose',
            'purpose_details',
            'pickup_at',
            'date_of_request',
            'date_processed',
            'rejection_reason',
            'attachment_path',
        ];
    }

    private function formatRequest(User $user, DocumentRequest $request, string $language = 'english'): string
    {
        $label = $this->requestLabel($request, $language);
        $status = $this->statusLabel((string) $request->status);

        if ($request->status === 'rejected') {
            return $language === 'filipino'
                ? "{$label} ay Rejected. Tingnan sa Documents ang authorized na rejection reason."
                : "{$label} is Rejected. Please review the authorized rejection reason in Documents.";
        }

        $reply = $language === 'filipino'
            ? "{$label} ay {$status}."
            : "{$label} is {$status}.";

        if ($request->copy_type === 'soft_copy') {
            $reply .= $language === 'filipino' ? ' Soft copy ang hiniling.' : ' Soft copy requested.';

            if ($request->status === 'completed') {
                $reply .= ' ' . $this->downloadSentence($user, $request, $language);
            }
        } elseif ($request->copy_type === 'original') {
            $reply .= ($language === 'filipino' ? ' Original copy ang hiniling. ' : ' Original copy requested. ')
                . $this->pickupSentence($request, $language);
        }

        return $reply;
    }

    private function copyTypeReply(DocumentRequest $request, string $language = 'english'): string
    {
        $label = $this->requestLabel($request, $language);
        $copyType = match ($request->copy_type) {
            'soft_copy' => $language === 'filipino' ? 'Soft copy (digital)' : 'Soft copy (digital)',
            'original' => $language === 'filipino' ? 'Original copy (para sa pickup)' : 'Original copy (for pickup)',
            default => $language === 'filipino' ? 'Walang recorded na copy type' : 'No copy type has been recorded',
        };

        return $language === 'filipino'
            ? "{$label} ay {$this->statusLabel((string) $request->status)}. Copy type: {$copyType}."
            : "{$label} is {$this->statusLabel((string) $request->status)}. Copy type: {$copyType}.";
    }

    private function statusReply(DocumentRequest $request, string $language = 'english'): string
    {
        $label = $this->requestLabel($request, $language);
        $status = $this->statusLabel((string) $request->status);

        return $this->isFilipinoLike($language)
            ? "{$label} ay {$status}."
            : "{$label} is {$status}.";
    }

    private function requestedDateReply(DocumentRequest $request, string $language = 'english'): string
    {
        $label = $this->requestLabel($request, $language);
        $date = $request->date_of_request?->format('F j, Y');

        if ($date === null) {
            return $this->isFilipinoLike($language)
                ? "Walang recorded na request date para sa {$label}."
                : "No request date is recorded for {$label}.";
        }

        return $this->isFilipinoLike($language)
            ? "Ginawa mo ang {$label} noong {$date}."
            : "You submitted {$label} on {$date}.";
    }

    private function rejectionReasonReply(DocumentRequest $request, string $language = 'english'): string
    {
        $label = $this->requestLabel($request, $language);
        $status = $this->statusLabel((string) $request->status);

        if ($request->status !== 'rejected') {
            return $this->isFilipinoLike($language)
                ? "Hindi Rejected ang {$label}; ang kasalukuyang status nito ay {$status}."
                : "{$label} is not Rejected; its current status is {$status}.";
        }

        if (! filled($request->rejection_reason)) {
            return $this->isFilipinoLike($language)
                ? "Rejected ang {$label}, pero walang recorded na rejection reason. Tingnan ang Messages para sa anumang authorized na paliwanag."
                : "{$label} is Rejected, but no rejection reason is recorded. Check Messages for any authorized explanation.";
        }

        return $this->isFilipinoLike($language)
            ? "Rejected ang {$label}. Recorded reason: {$request->rejection_reason}"
            : "{$label} is Rejected. Recorded reason: {$request->rejection_reason}";
    }

    private function pickupReply(DocumentRequest $request, string $language = 'english'): string
    {
        $label = $this->requestLabel($request, $language);
        if ($request->copy_type !== 'original') {
            return $language === 'filipino'
                ? "{$label} ay hindi Original copy request. Ang pickup schedule ay para lamang sa original copies."
                : "{$label} is not an Original copy request. Pickup scheduling applies only to original copies.";
        }

        return ($language === 'filipino'
            ? "{$label} ay {$this->statusLabel((string) $request->status)}. "
            : "{$label} is {$this->statusLabel((string) $request->status)}. ")
            . $this->pickupSentence($request, $language);
    }

    private function downloadReply(User $user, DocumentRequest $request, string $language = 'english'): string
    {
        $label = $this->requestLabel($request, $language);
        if ($request->copy_type !== 'soft_copy') {
            return $language === 'filipino'
                ? "{$label} ay hindi Soft copy request. Ang download availability ay para lamang sa soft copies na For Release."
                : "{$label} is not a Soft copy request. Download availability applies only to soft copies marked For Release.";
        }

        if ($request->status !== 'completed') {
            return $language === 'filipino'
                ? "{$label} ay {$this->statusLabel((string) $request->status)}. Hindi pa available ang soft-copy download hangga’t hindi For Release ang request."
                : "{$label} is {$this->statusLabel((string) $request->status)}. A soft-copy download is not available until the request is marked For Release.";
        }

        return ($language === 'filipino' ? "{$label} ay For Release. " : "{$label} is For Release. ")
            . $this->downloadSentence($user, $request, $language);
    }

    private function pickupSentence(DocumentRequest $request, string $language = 'english'): string
    {
        if ($request->pickup_at) {
            return ($this->isFilipinoLike($language) ? 'Naka-schedule ang pickup sa ' : 'Pickup is scheduled for ')
                . $request->pickup_at->format('F j, Y g:i A') . '.';
        }

        if ($request->status === 'pending') {
            return $this->isFilipinoLike($language)
                ? 'Wala pang assigned na pickup schedule. Para sa inquiries, urgent processing request, o iba pang legal concerns, direktang mag-message sa Legal Affairs Office sa Messages page. Recorded request details lamang ang maibibigay ng chatbot.'
                : 'No pickup schedule is currently assigned. For inquiries, urgent processing requests, or other legal concerns, message the Legal Affairs Office directly through the Messages page. The chatbot can only provide recorded request details.';
        }

        return $this->isFilipinoLike($language)
            ? 'Wala pang recorded na pickup schedule.'
            : 'No pickup schedule has been recorded yet.';
    }

    private function downloadSentence(User $user, DocumentRequest $request, string $language = 'english'): string
    {
        $documentOwned = $request->document_id !== null
            && Document::query()
                ->where('document_id', $request->document_id)
                ->where('user_id', $user->getKey())
                ->exists();
        $available = $documentOwned
            && DocumentVersion::query()
                ->where('document_id', $request->document_id)
                ->whereNotNull('file_path')
                ->exists();

        return $available
            ? ($language === 'filipino'
                ? 'Available ang soft-copy download sa Documents.'
                : 'The soft-copy download is available in Documents.')
            : ($language === 'filipino'
                ? 'Hindi pa available ang soft-copy download sa Documents.'
                : 'The soft-copy download is not available yet in Documents.');
    }

    private function requestLabel(DocumentRequest $request, string $language): string
    {
        $details = $this->requestDetails($request);

        if ($language === 'filipino') {
            return $details === null
                ? 'Ang document request mo'
                : 'Ang document request mo para sa "' . $details . '"';
        }

        return $details === null
            ? 'Your document request'
            : 'Your document request for "' . $details . '"';
    }

    private function requestDetails(DocumentRequest $request): ?string
    {
        $details = collect([$request->purpose, $request->purpose_details])
            ->map(static fn (mixed $value): string => trim((string) $value))
            ->filter()
            ->unique()
            ->implode(' — ');

        return $details !== '' ? $details : null;
    }

    private function statusLabel(string $status): string
    {
        return match ($status) {
            'pending' => 'Pending',
            'for_release' => 'For Release',
            'ready_for_pickup' => 'Ready for Pickup',
            'completed' => 'For Release',
            'rejected' => 'Rejected',
            default => 'Unavailable',
        };
    }

    private function isFilipinoLike(string $language): bool
    {
        return in_array($language, ['filipino', 'taglish'], true);
    }

    /** @return array{reply: string, request_id: ?int, status: ?string} */
    private function result(string $reply, ?int $requestId = null, ?string $status = null): array
    {
        return [
            'reply' => $reply,
            'request_id' => $requestId,
            'status' => $status,
        ];
    }

    /** @return array{reply: string, request_id: ?int, status: ?string} */
    private function resultFor(User $user, DocumentRequest $request, string $language = 'english'): array
    {
        return $this->result(
            $this->formatRequest($user, $request, $language),
            (int) $request->request_id,
            (string) $request->status,
        );
    }
}
