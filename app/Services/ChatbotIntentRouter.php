<?php

namespace App\Services;

use Carbon\Carbon;

/**
 * Classifies chatbot requests locally before any message can reach an AI provider.
 * The rules are intent-based rather than a list of exact question sentences.
 */
class ChatbotIntentRouter
{
    public function __construct(
        private readonly ChatbotMessagePolicy $messagePolicy,
        private readonly ActionTypeKnowledgeService $actionTypes,
    )
    {
    }

    /**
     * Detect what the client is asking independently of any document reference.
     *
     * @return 'payment_inquiry'|'workflow_explanation'|'yes_no_comparison'|'status_lookup'|'document_count'|'request_status'|'request_count'|'general_knowledge'
     */
    public function detectQuestionIntent(string $message): string
    {
        $normalized = $this->normalize($message);

        if ($this->isPaymentInquiry($normalized)) {
            return 'payment_inquiry';
        }

        if ($this->isSubmittedDocumentCorrection($normalized)) {
            return 'status_lookup';
        }

        if ($this->isMostRecentlyUpdatedDocumentInquiry($normalized)) {
            return 'status_lookup';
        }

        if ($this->isWorkflowExplanationQuestion($normalized)) {
            return 'workflow_explanation';
        }

        if ($this->isYesNoStatusComparison($normalized)) {
            return 'yes_no_comparison';
        }

        if ($this->isPrivateDocumentRequestInquiry($normalized)) {
            return $this->isRequestCountInquiry($normalized) ? 'request_count' : 'request_status';
        }

        if ($this->isDocumentCountInquiry($normalized)) {
            return 'document_count';
        }

        if ($this->isLatestDocumentInquiry($normalized)
            || ($this->isPrivateDocumentInquiry($normalized) && $this->hasDocumentStatusTerm($normalized))) {
            return 'status_lookup';
        }

        return 'general_knowledge';
    }

    /**
     * Resolve only the document reference, without deciding what the client is asking.
     *
     * @return array{type: 'lao_numbers', numbers: list<string>}|array{type: 'selection', index: int}|array{type: 'invalid'}|array{type: 'latest'}|array{type: 'contextual'}|array{type: 'ambiguous'}|array{type: 'none'}
     */
    public function resolveDocumentReference(
        string $message,
        bool $hasPrivateDocumentContext = false,
    ): array {
        $normalized = $this->normalize($message);
        $laoNumbers = $this->extractLaoNumbers($message);

        if ($laoNumbers !== []) {
            return ['type' => 'lao_numbers', 'numbers' => $laoNumbers];
        }

        if ($this->isMostRecentlyUpdatedDocumentInquiry($normalized)) {
            return ['type' => 'latest_updated'];
        }

        if ($this->isLatestDocumentInquiry($normalized)) {
            return ['type' => 'latest'];
        }

        if (($index = $this->documentSelectionIndex($normalized)) !== null) {
            return ['type' => 'selection', 'index' => $index];
        }

        if (preg_match(
            '/\b(?:doc|trk|tracking|document|request)\s*[-#:]?\s*\d[\p{L}\p{N}-]*\b/i',
            $message,
        ) === 1 || $this->hasIncompleteLaoReference($normalized) || $this->hasMalformedLaoReference($message)) {
            return ['type' => 'invalid'];
        }

        if ($hasPrivateDocumentContext && $this->hasContextualDocumentReference($normalized)) {
            return ['type' => 'contextual'];
        }

        if ($this->isPrivateDocumentInquiry($normalized)) {
            return ['type' => 'ambiguous'];
        }

        return ['type' => 'none'];
    }

    public function containsProtectedIdentifier(string $message): bool
    {
        return $this->extractLaoNumbers($message) !== []
            || $this->hasMalformedLaoReference($message)
            || preg_match(
                '/\b(?:doc|trk|tracking|document|request)\s*[-#:]?\s*\d[\p{L}\p{N}-]*\b/i',
                $message,
            ) === 1
            || preg_match('/\b[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}\b/i', $message) === 1
            || preg_match('/(?<!\d)(?:\+?\d[\s().-]?){9,}\d(?!\d)/', $message) === 1;
    }

    public function confirmationValue(string $message): ?bool
    {
        $normalized = $this->normalize($message);

        if (preg_match('/^(?:yes|y|oo|opo|sige|go ahead|tuloy|ituloy)\b/', $normalized) === 1) {
            return true;
        }

        if (preg_match('/^(?:no|n|hindi|ayaw|cancel|kanselahin|wag|huwag)\b/', $normalized) === 1) {
            return false;
        }

        return null;
    }

    public function isClearTopicChange(string $message): bool
    {
        $normalized = $this->normalize($message);

        return str_contains($message, '?')
            || preg_match(
                '/^(?:what|how|why|where|when|can|could|do|does|is|are|show|list|give|display|other requests?|tell me|thanks|thank you|salamat|okay|ok|noted|policy|policies|legal|lextrack|portal|system|services?|status|document|doc|request|update|details?|pending|in progress|outgoing|completed|rejected|ano|ano pa|alin|ipakita|paano|pano|bakit|saan|kailan|may iba|mayroon ba|meron ba)\b/',
                $normalized,
            ) === 1;
    }

    public function documentSelectionIndex(string $message): ?int
    {
        return $this->selectionIndex($this->normalize($message));
    }

    public function requestId(string $message): ?int
    {
        if (preg_match('/\b(?:request|req|hiling|application)\s*(?:number|no\.?|#|id)?\s*(\d{1,12})\b/i', $message, $matches) !== 1) {
            return null;
        }

        $id = filter_var($matches[1], FILTER_VALIDATE_INT);

        return $id !== false && $id > 0 ? (int) $id : null;
    }

    /**
     * Parse only calendar expressions suitable for filtering Document
     * Requests. This never queries records and never treats a bare request ID
     * or an arbitrary number inside a title as a date.
     *
     * @return array{year: ?int, month: ?int, day: ?int, has_request_domain: bool}|null
     */
    public function extractRequestDateFilter(string $message): ?array
    {
        $normalized = $this->normalize($message);
        $hasRequestDomain = preg_match(
            '/\b(?:document requests?|requested documents?|requests?|hiling|kahilingan)\b/',
            $normalized,
        ) === 1;
        $months = [
            'january' => 1, 'jan' => 1,
            'february' => 2, 'feb' => 2,
            'march' => 3, 'mar' => 3,
            'april' => 4, 'apr' => 4,
            'may' => 5,
            'june' => 6, 'jun' => 6,
            'july' => 7, 'jul' => 7,
            'august' => 8, 'aug' => 8,
            'september' => 9, 'sept' => 9, 'sep' => 9,
            'october' => 10, 'oct' => 10,
            'november' => 11, 'nov' => 11,
            'december' => 12, 'dec' => 12,
        ];
        $monthPattern = implode('|', array_keys($months));
        $year = preg_match('/\b(20\d{2})\b/', $normalized, $yearMatch) === 1
            ? (int) $yearMatch[1]
            : null;
        $month = null;
        $day = null;
        $monthWord = null;

        if (preg_match('/\b(' . $monthPattern . ')\b/u', $normalized, $monthMatch) === 1) {
            $monthWord = $monthMatch[1];
            $month = $months[$monthWord];

            // Filipino “may” means “have/there is” unless it appears in a
            // clear calendar structure. Avoid turning “may iba pa” into May.
            if ($monthWord === 'may'
                && preg_match('/\b(?:from|in|on|month|noong|nung|last)\s+may\b|\bmay\s+\d{1,2}(?:st|nd|rd|th)?\b/', $normalized) !== 1) {
                $monthWord = null;
                $month = null;
            }
        }

        if ($monthWord !== null) {
            if (preg_match('/\b' . preg_quote($monthWord, '/') . '\s+(\d{1,2})(?:st|nd|rd|th)?\b/u', $normalized, $dayMatch) === 1
                || preg_match('/\b(\d{1,2})(?:st|nd|rd|th)?\s+(?:of\s+|ng\s+)?' . preg_quote($monthWord, '/') . '\b/u', $normalized, $dayMatch) === 1) {
                $day = (int) $dayMatch[1];
            }
        }

        if ($day === null && preg_match(
            '/\b(?:the\s+)?(\d{1,2})(?:st|nd|rd|th)\b|\bday\s+(\d{1,2})\b|\bika[\s-]?(\d{1,2})\b|\b(?:nung|noong)\s+(\d{1,2})\b/u',
            $normalized,
            $dayMatch,
        ) === 1) {
            foreach (array_slice($dayMatch, 1) as $candidate) {
                if ($candidate !== '') {
                    $day = (int) $candidate;
                    break;
                }
            }
        }

        if ($day !== null && ($day < 1 || $day > 31)) {
            return null;
        }

        if ($month !== null && str_contains($normalized, 'last ' . $monthWord) && $year === null) {
            $current = now();
            $year = $month < (int) $current->month
                ? (int) $current->year
                : (int) $current->year - 1;
        }

        if ($year === null && $month === null && $day === null) {
            return null;
        }

        return [
            'year' => $year,
            'month' => $month,
            'day' => $day,
            'has_request_domain' => $hasRequestDomain,
        ];
    }

    /** @return list<'requested_date'|'status'>|null */
    public function requestListFields(string $message): ?array
    {
        $normalized = $this->normalize($message);
        $asksOnly = preg_match('/\b(?:just|only|lang|lamang)\b/', $normalized) === 1;

        if (! $asksOnly) {
            return null;
        }

        $fields = [];
        if (preg_match('/\b(?:requested date|request date|date requested|date i requested|petsa ng request|kailan nirequest)\b/', $normalized) === 1) {
            $fields[] = 'requested_date';
        }
        if (preg_match('/\b(?:status|state|kalagayan|katayuan)\b/', $normalized) === 1) {
            $fields[] = 'status';
        }

        return $fields !== [] ? $fields : null;
    }

    /**
     * Resolve a status-only follow-up against an already established
     * Document Request result set. Definition questions remain general
     * knowledge and explicit submitted-document questions keep their domain.
     */
    public function requestStatusFilterFollowUp(string $message): ?string
    {
        $normalized = $this->normalize($message);
        $status = $this->requestedRequestStatus($normalized);

        if ($status === null
            || preg_match('/\b(?:mean|means|meaning|define|definition|explain|ibig sabihin|kahulugan)\b/', $normalized) === 1
            || preg_match('/\b(?:document|documents|doc|docs|submission|submissions|submitted|sinubmit|sinumite|ipinasa)\b/', $normalized) === 1) {
            return null;
        }

        return preg_match(
            '/\b(?:which|what|show|list|display|those|ones|are|still|ano|alin|ipakita|ilista|mga)\b/',
            $normalized,
        ) === 1 ? $status : null;
    }

    public function isGreeting(string $message): bool
    {
        return preg_match('/^(?:hi|hello|hey|good morning|good afternoon|good evening|kumusta|kamusta|musta|magandang umaga|magandang hapon|magandang gabi)[!. ]*$/i', trim($message)) === 1;
    }

    /**
     * @return array{intent: string, lao_numbers?: list<string>, selection_index?: int}
     */
    public function classify(
        string $message,
        bool $hasPrivateContext = false,
        bool $hasDocumentChoices = false,
        bool $hasPrivateDocumentContext = false,
        bool $hasPrivateMessageContext = false,
        bool $hasRequestChoices = false,
        bool $hasPrivateRequestContext = false,
    ): array {
        $normalized = $this->normalize($message);

        // Payment questions are answered locally and must not be interpreted
        // as document lookups, even when they include an LAO number or a
        // status word.
        if ($this->isPaymentInquiry($normalized)) {
            return [
                'intent' => 'payment_inquiry',
                'language' => $this->responseLanguage($normalized),
            ];
        }

        if ($this->isPickupLocationQuestion($normalized)) {
            return [
                'intent' => 'pickup_location',
                'language' => $this->responseLanguage($normalized),
            ];
        }

        // A validated request number is an explicit private-record selector.
        // Resolve it before “when can I...” can be mistaken for a general
        // procedure question; Laravel still rechecks ownership on lookup.
        if (($requestId = $this->requestId($message)) !== null) {
            return [
                'intent' => 'request_status',
                'request_id' => $requestId,
                'topic' => $this->requestTopic($normalized),
                'language' => $this->responseLanguage($normalized),
            ];
        }

        // A correction such as “not the request, the one I submitted” must
        // override request-word matching and continue with the submitted
        // document/latest-record path.
        if ($this->isSubmittedDocumentCorrection($normalized)) {
            return [
                'intent' => 'latest_status',
                'language' => $this->responseLanguage($normalized),
            ];
        }

        // “Request” refers to records created through Request Document,
        // while “submitted document” refers to the client's submissions.
        // Resolve an explicit request count before broad process/document
        // rules because the shared vocabulary intentionally contains both.
        if ($this->isPrivateDocumentRequestInquiry($normalized)
            && $this->isRequestCountInquiry($normalized)) {
            return [
                'intent' => 'request_count',
                'status' => $this->requestedRequestStatus($normalized),
                'language' => $this->responseLanguage($normalized),
            ];
        }

        if ($this->isRequestDomainCorrection($normalized)) {
            return [
                'intent' => 'request_count',
                'status' => null,
                'language' => $this->responseLanguage($normalized),
            ];
        }

        if ($this->isMostRecentlyUpdatedDocumentInquiry($normalized)) {
            return [
                'intent' => 'get_most_recently_updated_document',
                'language' => $this->responseLanguage($normalized),
            ];
        }

        // A short follow-up such as “i submitted” refers to the already
        // selected submitted document when private document context exists.
        if ($hasPrivateDocumentContext && $this->isSubmittedDocumentFollowUp($normalized)) {
            return [
                'intent' => 'document_context_status',
                'language' => $this->responseLanguage($normalized),
            ];
        }

        $questionIntent = $this->detectQuestionIntent($normalized);
        $documentReference = $this->resolveDocumentReference(
            $message,
            $hasPrivateDocumentContext,
        );

        if ($this->isMessageContentRequest($normalized, $hasPrivateMessageContext)) {
            return ['intent' => 'message_content', 'language' => $this->responseLanguage($normalized)];
        }

        if ($this->isGreeting($message)) {
            return ['intent' => 'greeting', 'language' => $this->responseLanguage($normalized)];
        }

        if ($this->isPermissionToAsk($normalized)) {
            return [
                'intent' => 'conversation_opening',
                'language' => $this->responseLanguage($normalized),
            ];
        }

        if ($this->isAcknowledgment($normalized)) {
            return ['intent' => 'acknowledgment', 'language' => $this->responseLanguage($normalized)];
        }

        if ($this->isPositiveConversation($normalized)) {
            return [
                'intent' => 'conversational_reply',
                'language' => $this->responseLanguage($normalized),
            ];
        }

        if ($this->isConversationStop($normalized)) {
            return [
                'intent' => 'conversation_stop',
                'language' => $this->responseLanguage($normalized),
            ];
        }

        if ($this->isEmailDeliveryInquiry($normalized)) {
            return ['intent' => 'email_delivery', 'language' => $this->responseLanguage($normalized)];
        }

        if ($this->isMessageMetadataInquiry($normalized)) {
            return [
                'intent' => 'message_metadata',
                'kind' => $this->hasUnreadCue($normalized)
                    ? 'unread'
                    : ($this->isCountQuestion($normalized) ? 'count' : 'exists'),
                'language' => $this->responseLanguage($normalized),
            ];
        }

        // Short standalone terms are useful answers to a pending question,
        // not automatically unrelated or unclear messages.
        if ($this->isStandaloneRejectionDefinition($normalized)) {
            return [
                'intent' => 'rejection_definition',
                'language' => $this->responseLanguage($normalized),
            ];
        }

        if ($this->isStandaloneAcceptanceTerm($normalized)) {
            return [
                'intent' => 'acceptance_definition',
                'language' => $this->responseLanguage($normalized),
            ];
        }

        // Action-type definitions are approved general knowledge, not a
        // status filter or a lookup of the client's private documents.
        if (($actionType = $this->actionTypes->matchDefinitionQuestion($normalized)) !== null) {
            return [
                'intent' => 'general_knowledge',
                'action_type' => $actionType,
                'language' => $this->responseLanguage($normalized),
            ];
        }

        if ($this->actionTypes->looksLikeDefinitionQuestion($normalized)) {
            return [
                'intent' => 'action_type_clarification',
                'language' => $this->responseLanguage($normalized),
            ];
        }

        // Resolve an authorized selected record independently from the field
        // being requested. This must run before unsupported-action checks and
        // generic document text extraction so “when did I submit that?” does
        // not reuse the previous status intent or become a search for “that”.
        $selectedFieldTopic = $this->selectedDocumentFieldTopic($normalized);
        $usesSelectedDocument = ($documentReference['type'] ?? null) === 'contextual'
            || (in_array($selectedFieldTopic, ['identity', 'summary'], true)
                && ($this->isSelectedDocumentIdentityFollowUp($normalized)
                    || $this->isStandaloneDocumentDetailsFollowUp($normalized)))
            || ($selectedFieldTopic === 'lao_number'
                && $this->hasContextualDocumentReference($normalized))
            || ($selectedFieldTopic === 'submission_date'
                && in_array(($documentReference['type'] ?? null), ['none', 'ambiguous'], true));

        if ($hasPrivateDocumentContext
            && $questionIntent !== 'workflow_explanation'
            && ! $this->isAcceptanceGuidanceFollowUp($normalized)
            && ! $this->isAcceptancePossibilityQuestion($normalized)
            && ! $this->isAcceptanceStateQuestion($normalized)
            && $selectedFieldTopic !== null
            && $usesSelectedDocument) {
            return [
                'intent' => 'document_context_details',
                'topic' => $selectedFieldTopic,
                'language' => $this->responseLanguage($normalized),
            ];
        }

        if ($hasPrivateDocumentContext && $this->isCorrectionMessage($normalized)) {
            return [
                'intent' => 'document_context_correction',
                'language' => $this->responseLanguage($normalized),
            ];
        }

        if ($this->isStandaloneCopyTypeTerm($normalized)) {
            return $hasPrivateRequestContext
                ? [
                    'intent' => 'request_context_details',
                    'topic' => 'copy_type',
                    'language' => $this->responseLanguage($normalized),
                ]
                : [
                    'intent' => 'copy_type_clarification',
                    'language' => $this->responseLanguage($normalized),
                ];
        }

        if ($this->isStandaloneRequestTerm($normalized)) {
            return $hasPrivateRequestContext
                ? [
                    'intent' => 'request_context_details',
                    'topic' => 'summary',
                    'language' => $this->responseLanguage($normalized),
                ]
                : [
                    'intent' => 'request_scope_clarification',
                    'language' => $this->responseLanguage($normalized),
                ];
        }

        if ($this->isUnsupportedRequest($message, $normalized)) {
            return ['intent' => 'unsupported'];
        }

        if ($this->isStandalonePolicyQuestion($normalized)) {
            return [
                'intent' => 'legal_policy_clarification',
                'language' => $this->responseLanguage($normalized),
            ];
        }

        if ($this->isLegalPolicyQuestion($normalized)) {
            return [
                'intent' => $this->isLegalOfficePolicyQuestion($normalized)
                    ? 'legal_services_information'
                    : 'legal_policy_information',
                'language' => $this->responseLanguage($normalized),
            ];
        }

        // Service questions are general knowledge, but the ambiguous
        // standalone form needs a local clarification so short follow-ups
        // such as “yes” do not fall through to a generic AI clarification.
        if ($this->isLegalServicesQuestion($normalized)) {
            return [
                'intent' => 'legal_services_information',
                'language' => $this->responseLanguage($normalized),
            ];
        }

        if ($this->isStandaloneServiceQuestion($normalized)) {
            return [
                'intent' => 'service_scope_clarification',
                'language' => $this->responseLanguage($normalized),
            ];
        }

        // A question about the kinds of documents accepted by the office is
        // general scope guidance, not a lookup of the client's records. Keep
        // it ahead of broad knowledge routing and status/reference parsing.
        if ($this->isGeneralAcceptedDocumentQuestion($normalized)) {
            return [
                'intent' => 'document_acceptance_scope',
                'language' => $this->responseLanguage($normalized),
            ];
        }

        // General definitions and procedures must be resolved before a word
        // such as “document”, “upload”, or “Pending” can be mistaken for a
        // private record reference. These questions contain no database fact.
        if ($this->isGeneralProcessQuestion($normalized)
            || $this->isGeneralAcceptanceQuestion($normalized)
            || $this->isKnownGeneralKnowledgeQuestion($normalized)
            || (! $hasPrivateDocumentContext && $this->isGeneralKnowledgeFollowUp($normalized))) {
            return [
                'intent' => 'general_knowledge',
                'language' => $this->responseLanguage($normalized),
            ];
        }

        if ($hasRequestChoices
            && ($selectionIndex = $this->documentSelectionIndex($normalized)) !== null) {
            return [
                'intent' => 'request_selection',
                'selection_index' => $selectionIndex,
                'language' => $this->responseLanguage($normalized),
            ];
        }

        if (($requestId = $this->requestId($message)) !== null) {
            return [
                'intent' => 'request_status',
                'request_id' => $requestId,
                'topic' => $this->requestTopic($normalized),
                'language' => $this->responseLanguage($normalized),
            ];
        }

        if (($requestDateFilter = $this->extractRequestDateFilter($message)) !== null
            && $requestDateFilter['has_request_domain']) {
            return [
                'intent' => 'request_date_filter',
                'date_filter' => $requestDateFilter,
                'fields' => $this->requestListFields($message),
                'language' => $this->responseLanguage($normalized),
            ];
        }

        // Listing all/other requests is a fresh aggregate intent. Resolve it
        // before selected-request follow-ups so a prior request is not simply
        // repeated when the client asks for a different result set.
        if ($this->isOtherRequestListInquiry($normalized)) {
            return [
                'intent' => 'request_other_list',
                'fields' => $this->requestListFields($message),
                'language' => $this->responseLanguage($normalized),
            ];
        }

        if ($this->isAllRequestListInquiry($normalized)) {
            return [
                'intent' => 'request_list',
                'fields' => $this->requestListFields($message),
                'language' => $this->responseLanguage($normalized),
            ];
        }

        if ($hasPrivateRequestContext
            && ($this->hasContextualRecordReference($normalized)
                || ($this->hasPersonalReference($normalized)
                    && $this->requestTopic($normalized) !== 'summary'))) {
            return [
                'intent' => 'request_context_details',
                'topic' => $this->requestTopic($normalized),
                'language' => $this->responseLanguage($normalized),
            ];
        }

        if (! $hasPrivateRequestContext
            && preg_match('/\b(?:request|requests|hiling|application)\b/', $normalized) === 1
            && $this->hasContextualRecordReference($normalized)
            && ! $this->isRequestStatusListInquiry($normalized)) {
            return ['intent' => 'ambiguous_request'];
        }

        if ($this->isPrivateDocumentRequestInquiry($normalized)) {
            $intent = $this->isRequestCountInquiry($normalized)
                ? 'request_count'
                : ($this->isRequestStatusListInquiry($normalized) ? 'request_status_filter' : 'latest_request');

            return [
                'intent' => $intent,
                'status' => $this->requestedRequestStatus($normalized),
                'language' => $this->responseLanguage($normalized),
            ];
        }

        if ($documentReference['type'] === 'lao_numbers') {
            $laoNumbers = $documentReference['numbers'];

            if ($this->isRejectionReasonQuestion($normalized)) {
                return [
                    'intent' => 'lao_rejection_reason',
                    'lao_numbers' => $laoNumbers,
                ];
            }

            if ($this->isComparison($normalized) && count($laoNumbers) > 1) {
                return [
                    'intent' => 'compare_lao_numbers',
                    'lao_numbers' => $laoNumbers,
                ];
            }

            return [
                'intent' => 'lao_lookup',
                'lao_numbers' => $laoNumbers,
            ];
        }

        if ($documentReference['type'] === 'selection') {
            if ($hasRequestChoices) {
                return [
                    'intent' => 'request_selection',
                    'selection_index' => $documentReference['index'],
                    'language' => $this->responseLanguage($normalized),
                ];
            }

            if (! $hasDocumentChoices) {
                return ['intent' => 'ambiguous_document'];
            }

            return [
                'intent' => 'document_selection',
                'selection_index' => $documentReference['index'],
            ];
        }

        if ($documentReference['type'] === 'invalid') {
            return [
                'intent' => 'invalid_lao',
                'language' => $this->responseLanguage($normalized),
            ];
        }

        // A reference to another person is never treated as searchable text.
        // Keep this local and privacy-safe instead of confirming whether that
        // person's record exists.
        if ($this->isThirdPartyDocumentInquiry($normalized)) {
            return [
                'intent' => 'third_party_document_inquiry',
                'language' => $this->responseLanguage($normalized),
            ];
        }

        if ($this->hasAmbiguousSubmissionDateReference($normalized)) {
            return [
                'intent' => 'clarification',
                'language' => $this->responseLanguage($normalized),
            ];
        }

        // “My document was rejected; what should I do?” is workflow
        // guidance. It must not be consumed by the Rejected status filter or
        // by the rejection-reason lookup below.
        if ($this->isRejectionGuidanceQuestion($normalized)) {
            return [
                'intent' => 'rejection_guidance',
                'language' => $this->responseLanguage($normalized),
            ];
        }

        // Aggregate status questions such as “What are my completed docs?”
        // must be resolved as a status-filtered list. Otherwise the generic
        // processing branch can mistake “docs” for a document reference.
        if ($this->isAggregateStatusFilterInquiry($normalized)) {
            return [
                'intent' => 'document_status_filter',
                'status' => $this->requestedStatus($normalized),
                'language' => $this->responseLanguage($normalized),
            ];
        }

        // “Processed” is not silently equated with Completed. The controller
        // asks Laravel for the actual current status.
        if ($this->isCompletionDateInquiry($normalized)) {
            $reference = $this->extractDocumentReference($message);

            return [
                'intent' => 'document_completion_date',
                'document_name' => $reference['value'] ?? null,
                'reference_type' => $reference['type'] ?? null,
                'reference_field' => $reference['field'] ?? null,
                'language' => $this->responseLanguage($normalized),
            ];
        }

        if ($this->isProcessingStatusInquiry($normalized)) {
            $reference = $this->extractDocumentReference($message);

            if ($hasPrivateDocumentContext && $reference === null) {
                return [
                    'intent' => 'document_context_processing_status',
                    'language' => $this->responseLanguage($normalized),
                ];
            }

            return [
                'intent' => 'document_processing_status',
                'document_name' => $reference['value'] ?? null,
                'reference_type' => $reference['type'] ?? null,
                'reference_field' => $reference['field'] ?? null,
                'language' => $this->responseLanguage($normalized),
            ];
        }

        // Rejection-reason questions are status-filtered private lookups.
        // Resolve this intent before generic document-topic extraction so
        // words such as “was rejected” never become a search reference.
        if ($this->isRejectionReasonQuestion($normalized)) {
            $rejectionReference = $this->extractRejectionDocumentReference($message);

            if ($hasPrivateDocumentContext && $rejectionReference === null) {
                return [
                    'intent' => 'document_context_rejection_reason',
                    'language' => $this->responseLanguage($normalized),
                ];
            }

            return [
                'intent' => 'rejection_reason_lookup',
                'document_name' => $rejectionReference['value'] ?? null,
                'reference_type' => $rejectionReference['type'] ?? null,
                'reference_field' => $rejectionReference['field'] ?? null,
                'language' => $this->responseLanguage($normalized),
            ];
        }

        // An explicit request to list all submitted documents is an
        // aggregate operation. Resolve it before extracting the remaining
        // words as a document-name or topic reference.
        if ($this->isDocumentListInquiry($normalized)) {
            return [
                'intent' => 'document_list',
                'status' => $this->requestedStatus($normalized),
                'language' => $this->responseLanguage($normalized),
            ];
        }

        if ($this->isStatusFilteredDocumentInquiry($normalized)) {
            return [
                'intent' => 'document_status_filter',
                'status' => $this->requestedStatus($normalized),
                'language' => $this->responseLanguage($normalized),
            ];
        }

        // Aggregate status counts must be resolved before workflow or
        // generic topic handling. For example, “how many documents are in
        // progress?” asks Laravel for a count, not for the definition of
        // In Progress.
        if ($this->isDocumentCountInquiry($normalized)) {
            return [
                'intent' => 'document_count',
                'status' => $this->requestedStatus($normalized),
                'yes_no' => $this->isYesNoCountQuestion($normalized),
                'language' => $this->responseLanguage($normalized),
            ];
        }

        // Comparisons of the latest/recent submissions are aggregate record
        // operations. Resolve them before generic name/topic extraction so
        // phrases such as “mga huling isinumite ko” cannot become search text.
        if ($this->isComparison($normalized)
            && (($documentReference['type'] ?? null) === 'latest'
                || preg_match('/\b(?:huli|huling|pinakahuli|pinakabagong|recent|latest)\b/', $normalized) === 1)) {
            return [
                'intent' => 'compare_latest_documents',
                'language' => $this->responseLanguage($normalized),
            ];
        }

        $documentReferenceText = $this->extractDocumentReference($message);
        if ($documentReferenceText !== null
            && ! ($hasPrivateDocumentContext && $documentReference['type'] === 'contextual')
            && ($this->isNamedDocumentInquiry($normalized)
                || $this->isDocumentSearchPhrase($normalized)
                || ($documentReferenceText['type'] ?? null) === 'document_type')) {
            return [
                'intent' => 'document_name_lookup',
                'document_name' => $documentReferenceText['value'],
                'reference_type' => $documentReferenceText['type'],
                'reference_field' => $documentReferenceText['field'] ?? null,
                'document_action' => $this->documentReferenceAction($normalized),
                'language' => $this->responseLanguage($normalized),
            ];
        }

        if ($documentReference['type'] === 'none'
            && $this->isPotentialPrivateRecordInquiry($normalized)) {
            return ['intent' => 'ambiguous_document'];
        }


        if ($questionIntent === 'workflow_explanation') {
            return [
                'intent' => 'workflow_explanation',
                'language' => $this->responseLanguage($normalized),
            ];
        }

        if ($this->isGeneralResubmissionQuestion($normalized) || $this->isGeneralAcceptanceQuestion($normalized)) {
            return ['intent' => 'general_knowledge'];
        }

        if ($hasPrivateDocumentContext && $this->isAcceptancePossibilityQuestion($normalized)) {
            return [
                'intent' => 'document_context_guidance',
                'topic' => 'acceptance_check',
                'language' => $this->responseLanguage($normalized),
            ];
        }

        if ($hasPrivateDocumentContext && $this->isAcceptanceStateQuestion($normalized)) {
            return [
                'intent' => 'document_context_guidance',
                'topic' => 'acceptance_state',
                'language' => $this->responseLanguage($normalized),
            ];
        }

        if ($hasPrivateDocumentContext && $this->isAcceptanceGuidanceFollowUp($normalized)) {
            return [
                'intent' => 'document_context_guidance',
                'topic' => 'acceptance',
                'language' => $this->responseLanguage($normalized),
            ];
        }

        if ($hasPrivateDocumentContext
            && $this->isResubmissionQuestion($normalized)
            && $this->hasContextualDocumentReference($normalized)) {
            return [
                'intent' => 'document_context_guidance',
                'topic' => 'resubmission',
                'language' => $this->responseLanguage($normalized),
            ];
        }

        if ($hasPrivateDocumentContext
            && $questionIntent === 'status_lookup'
            && $documentReference['type'] === 'contextual'
            && $this->isDocumentStatusFollowUp($normalized)) {
            return ['intent' => 'document_context_status'];
        }

        // A short follow-up such as “kailan sinumbit?” can omit the pronoun
        // because the preceding turn already selected the latest document.
        // Use only the existing, expiring private context; the controller
        // still reauthorizes the document before reading its date.
        if ($hasPrivateDocumentContext && $this->isSubmissionDateQuestion($normalized)) {
            return [
                'intent' => 'document_context_details',
                'topic' => 'submission_date',
                'language' => $this->responseLanguage($normalized),
            ];
        }

        if ($hasPrivateDocumentContext
            && $documentReference['type'] === 'contextual'
            && $this->isDocumentDetailFollowUp($normalized)) {
            return [
                'intent' => 'document_context_details',
                'topic' => $this->isSubmissionDateQuestion($normalized)
                    ? 'submission_date'
                    : ($this->isActionTypeQuestion($normalized) ? 'action_type' : 'summary'),
                'language' => $this->responseLanguage($normalized),
            ];
        }

        // A short date follow-up can safely refer to the newest owned
        // submission even when the preceding context is not available.
        if ($this->isSubmissionDateQuestion($normalized)
            && ! $this->hasDocumentTerm($normalized)
            && $this->requestId($normalized) === null) {
            return [
                'intent' => 'latest_submission_date',
                'language' => $this->responseLanguage($normalized),
            ];
        }

        $hasDocumentTerm = $this->hasDocumentTerm($normalized);
        $hasPersonalReference = $this->hasPersonalReference($normalized);

        if ($this->isComparison($normalized)) {
            if ($hasPersonalReference && ($hasDocumentTerm || $this->hasDocumentStatusTerm($normalized))) {
                return ['intent' => 'compare_latest_documents'];
            }

            if ($hasDocumentTerm && ! $this->isGeneralStatusComparison($normalized)) {
                return ['intent' => 'ambiguous_document'];
            }
        }

        if ($documentReference['type'] === 'latest') {
            return $this->isLatestDocumentIdentityQuestion($normalized)
                ? ['intent' => 'ambiguous_document']
                : ['intent' => 'latest_status'];
        }

        if ($documentReference['type'] === 'latest_updated') {
            return ['intent' => 'get_most_recently_updated_document'];
        }

        if ($documentReference['type'] === 'ambiguous') {
            return ['intent' => 'ambiguous_document'];
        }

        if ($hasPrivateContext && $this->isContextDependentFollowUp($normalized)) {
            return ['intent' => 'ambiguous_document'];
        }

        if ($this->isUnclearShortMessage($normalized)) {
            return [
                'intent' => 'clarification',
                'language' => $this->responseLanguage($normalized),
            ];
        }

        return ['intent' => 'general_knowledge'];
    }

    private function isWorkflowExplanationQuestion(string $message): bool
    {
        $asksHowOrWhen = preg_match(
            '/\b(?:how|what needs to happen|what must happen|when does|when will|paano|pano|kelan|kailan|ano ang kailangan|ano kailangan)\b/',
            $message,
        ) === 1;
        $asksAboutTransition = preg_match(
            '/\b(?:in progress|pending|become|becomes|becoming|move|moves|moving|change|changes|turn|turns|magiging|maging|mapunta|ma move|ma\s+move)\b/',
            $message,
        ) === 1;
        $asksAboutAcceptance = preg_match(
            '/\b(?:accept(?:ed|ance)?|approve(?:d|al)?|ma accept|maaccept|maaprubahan|matanggap|tanggapin)\b/',
            $message,
        ) === 1;

        return $asksHowOrWhen && ($asksAboutTransition || $asksAboutAcceptance);
    }

    private function isRejectionGuidanceQuestion(string $message): bool
    {
        $hasRejectionCue = preg_match(
            '/\b(?:rejected|rejection|nareject|na reject|tinanggihan|rejectado|reject)\b/',
            $message,
        ) === 1;
        $asksNextStep = preg_match(
            '/\b(?:what should i do|what do i do|what now|what next|next step|how do i proceed|paano na|ano ang gagawin|ano gagawin|ano ngayon|anong susunod|anong dapat gawin|anong gagawin)\b/',
            $message,
        ) === 1;

        return $hasRejectionCue && $asksNextStep;
    }

    private function isRejectionReasonQuestion(string $message): bool
    {
        return preg_match(
            '/\b(?:rejection|rejction|rejecton)\s+reason\b|\b(?:reason|dahilan)\b.*\b(?:rejection|rejction|rejecton)\b|\b(?:why|bakit)\b.*\b(?:rejected|reject|nareject|na\s+reject|tinanggihan)\b|\brecorded\s+reason\b/',
            $message,
        ) === 1;
    }

    /**
     * @return array{type: 'search_text', value: string}|null
     */
    private function extractRejectionDocumentReference(string $message): ?array
    {
        $normalized = $this->normalize($message);
        $candidates = [];

        if (preg_match(
            '/\b(?:why|bakit)\b(?:\s+(?:was|is|did|does))?\s+(?:my|the|yung|ang)?\s*(?:document|doc|submission|dokumento)?\s*(.+?)\s+(?:was|is|got|were|na)?\s*(?:rejected|reject|nareject|na\s+reject|tinanggihan)\b/iu',
            $normalized,
            $matches,
        ) === 1) {
            $candidates[] = $matches[1];
        }

        if (preg_match(
            '/\b(?:rejection|rejction|rejecton)\s+reason\s+(?:for|of|ng|sa)?\s*(?:my|the|yung|ang)?\s*(?:document|doc|submission|dokumento)?\s*(.+)$/iu',
            $normalized,
            $matches,
        ) === 1) {
            $candidates[] = $matches[1];
        }

        foreach ($candidates as $candidate) {
            $candidate = preg_replace(
                '/\b(?:was|is|got|were|na|rejected|reject|nareject|tinanggihan|document|doc|submission|dokumento|my|the|yung|ang)\b/iu',
                ' ',
                $candidate,
            ) ?? $candidate;
            $value = $this->cleanDocumentReference($candidate);

            if ($value !== null && ! $this->isRejectionOnlyReference($value)) {
                return ['type' => 'search_text', 'value' => $value];
            }
        }

        return null;
    }

    private function isRejectionOnlyReference(string $value): bool
    {
        return preg_match(
            '/^(?:reason|rejection|rejction|rejecton|status|was|is|rejected|reject|nareject|tinanggihan)$/iu',
            trim($value),
        ) === 1;
    }

    private function isYesNoStatusComparison(string $message): bool
    {
        $hasStatusTerms = preg_match(
            '/\b(?:pending|in progress|outgoing|completed|returned|rejected|archived)\b/',
            $message,
        ) === 1;
        $asksYesNo = preg_match('/^(?:is|are|does|do|did|has|have|same|pareho|magkaiba|iba)\b/', $message) === 1;
        $compares = preg_match(
            '/\b(?:same as|different from|different than|the same|more advanced|further along|better than|worse than|pareho|magkaiba|mas mataas|mas advance|mas nauuna)\b/',
            $message,
        ) === 1;

        return $hasStatusTerms && $asksYesNo && $compares;
    }

    public function normalize(string $message): string
    {
        $message = mb_strtolower($message, 'UTF-8');
        $message = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $message) ?? '';
        $message = trim(preg_replace('/\s+/u', ' ', $message) ?? '');

        // Normalize common chat shorthand and spelling variants once so each
        // intent can remain semantic instead of accumulating sentence rules.
        foreach ([
            'statuz' => 'status',
            'statu' => 'status',
            'inprogress' => 'in progress',
            'inprogres' => 'in progress',
            'outgoin' => 'outgoing',
            'pendng' => 'pending',
            'msg' => 'message',
            'msgs' => 'messages',
            'mssg' => 'message',
            'recieve' => 'receive',
            'recieved' => 'received',
            'sinubmt' => 'sinubmit',
            'sinumbt' => 'sinubmit',
            'naprcosesd' => 'naprocessed',
            'naprocesed' => 'naprocessed',
            'procesed' => 'processed',
            'processd' => 'processed',
            'nacompltet' => 'completed',
            'snumit' => 'sinumite',
            'dco' => 'doc',
            'documnt' => 'document',
            'requst' => 'request',
            'reqest' => 'request',
            'upadte' => 'update',
            'updte' => 'update',
            'staus' => 'status',
            'pollicoes' => 'policies',
            'polocies' => 'policies',
            'policys' => 'policies',
            'polcy' => 'policy',
            'twhats' => 'whats',
            'what s' => 'whats',
            'pede' => 'pwede',
            'pano' => 'paano',
        ] as $variant => $canonical) {
            $message = preg_replace(
                '/\b' . preg_quote($variant, '/') . '\b/u',
                $canonical,
                $message,
            ) ?? $message;
        }

        return trim(preg_replace('/\s+/u', ' ', $message) ?? '');
    }

    /** @return list<string> */
    private function extractLaoNumbers(string $message): array
    {
        preg_match_all(
            '~(?<![\p{L}\p{N}])LAO\s*-\s*[\p{L}\p{N}-]+|(?<![\p{L}\p{N}])LAO[\s./#:-]*\d[\p{L}\p{N}./#:-]*~iu',
            $message,
            $matches,
        );

        return array_values(array_unique(array_map(
            static fn (string $number): string => strtoupper(preg_replace('/\s+/u', '-', $number) ?? $number),
            $matches[0] ?? [],
        )));
    }

    private function hasIncompleteLaoReference(string $message): bool
    {
        return preg_match('/\blao\b/', $message) === 1
            && preg_match('/\b(?:document|submission|request|status|tracking|number|numero|bilang)\b/', $message) === 1;
    }

    private function hasMalformedLaoReference(string $message): bool
    {
        // This detects attempts such as “llao-26-01” without correcting or
        // fuzzy-matching the identifier. The complete identifier remains an
        // exact-match responsibility of ClientDocumentLookupService.
        return preg_match(
            '/(?<![\p{L}\p{N}])l{2,}ao\s*[-#:.\/]?\s*[\p{L}\p{N}-]*/iu',
            $message,
        ) === 1;
    }

    private function isLatestDocumentInquiry(string $message): bool
    {
        $hasLatestReference = preg_match(
            '/\b(?:latest|last|most recent|newest|recent|recently submitted|just submitted|pinakabag(?:o|ong)|pinakahuli(?:ng)?|pinaka(?:\s+)?latest|pinaka(?:\s+)?huli(?:ng)?|kamakailan|kaka submit|kaka upload)\b/',
            $message,
        ) === 1;

        $refersToSubmittedRecord = $this->hasDocumentTerm($message)
            || $this->hasPersonalReference($message)
            || preg_match('/\b(?:submitted|uploaded|sent|requested|submit|isumite|isinumite|naisumite|sinumite|ipinasa|naipasa|pinas|pinasa|pinass|na upload)\b/', $message) === 1;

        return $hasLatestReference && $refersToSubmittedRecord;
    }

    /**
     * Distinguish the newest database update from the newest submission.
     * The update cue and recency cue are intentionally separate so words
     * such as "updated" do not become a document-name search reference.
     */
    private function isMostRecentlyUpdatedDocumentInquiry(string $message): bool
    {
        $hasUpdateCue = preg_match(
            '/\b(?:update(?:d|s)?|activity|na[- ]?update|na[- ]?updat(?:e|ed)|huling update|pinakabagong update)\b/u',
            $message,
        ) === 1;
        $hasRecencyCue = preg_match(
            '/\b(?:latest|last|most recent|newest|recent(?:ly)?|lately|kamakailan(?:g)?|pinakabago(?:ng)?|pinakahuli(?:ng)?|huling)\b/u',
            $message,
        ) === 1;
        $asksForDocument = preg_match(
            '/\b(?:what|which|anong|alin|ano)\b.*\b(?:document|doc|submission|dokumento)\b/u',
            $message,
        ) === 1
            || preg_match(
                '/\b(?:latest|last|most recent|newest|recent(?:ly)?|lately|kamakailan(?:g)?|pinakabago(?:ng)?|pinakahuli(?:ng)?|huling)\s+(?:updated?|update|activity|na[- ]?update)\s+(?:document|doc|submission|dokumento)\b/u',
                $message,
            ) === 1;

        return $hasUpdateCue && $hasRecencyCue && $asksForDocument;
    }

    private function isPrivateDocumentInquiry(string $message): bool
    {
        if ($this->isGeneralStatusComparison($message)) {
            return false;
        }

        $hasDocumentTerm = $this->hasDocumentTerm($message);
        $hasPersonalReference = $this->hasPersonalReference($message);
        $hasRecordQuestion = $this->hasDocumentStatusTerm($message)
            || preg_match(
                '/\b(?:details?|particulars?|contents?|rejection reason|destination|resubmit|reupload|revision|submit(?:ted)?|upload(?:ed)?|filed|send|sent|receive(?:d)?|deliver(?:ed)?|process(?:ed)?|forward(?:ed)?|transmit(?:ted)?|write|message|email|text|location|where|when|why|who|date|tracking|identifier|number|id)\b/',
                $message,
            ) === 1
            || preg_match(
                '/\b(?:detalye|impormasyon|nilalaman|dahilan|saan|kailan|kanino|kalagayan|katayuan|happened|handling|assigned to|submit(?:ted)?|upload(?:ed)?|filed)\b/',
                $message,
            ) === 1;

        if ($this->isGeneralProcessQuestion($message)
            && ! ($hasPersonalReference && $hasRecordQuestion)) {
            return false;
        }

        if ($this->isGeneralResubmissionQuestion($message)) {
            return false;
        }

        if ($this->isGeneralAcceptanceQuestion($message)) {
            return false;
        }

        if ($hasPersonalReference && $hasDocumentTerm) {
            return true;
        }

        if ($this->hasPossessiveReference($message) && $hasRecordQuestion) {
            return true;
        }

        if ($hasDocumentTerm && $hasRecordQuestion) {
            return ! $this->isGeneralDocumentDefinition($message);
        }

        if ($hasRecordQuestion && preg_match('/\b(?:it|this|that|there|they|them|their|iyan|niyan|yan|jan|diyan|iyon|yun|doon|dun|sya|siya|nya)\b/', $message) === 1) {
            return true;
        }

        return preg_match(
            '/\b(?:this|that|these|those|selected|current)\s+(?:document|submission|file|record|request)\b|\b(?:yung|itong|iyan|iyon|nito|niyon)\s+(?:documento|dokumento|papel)\b/',
            $message,
        ) === 1;
    }

    private function isThirdPartyDocumentInquiry(string $message): bool
    {
        $personReference = '(?!yan\b|jan\b|niyan\b|diyan\b|iyon\b|yun\b|siya\b|nya\b|the\b|my\b|our\b|your\b|this\b|that\b|contract\b|document\b|submission\b|submitted\b|request\b)[\p{L}][\p{L}.-]{2,}';

        return preg_match(
            '/\b(?:document|doc|submission|record|status|update|details?)\b[^?\n]*\b(?:ni|kay|si)\s+' . $personReference . '\b/iu',
            $message,
        ) === 1
            || preg_match(
                '/\b(?:document|doc|submission|record)\b[^?\n]*\b(?:belonging to|owned by|submitted by)\s+' . $personReference . '\b/iu',
                $message,
            ) === 1
            || preg_match(
                '/\b' . $personReference . '\s+s\s+(?:document|doc|submission|record)\b/iu',
                $message,
            ) === 1;
    }


    private function isKnownGeneralKnowledgeQuestion(string $message): bool
    {
        $hasKnownTopic = preg_match(
            '/\b(?:lextrack|legal affairs office|legal office|messages page|client portal|transmittal|endorsement|notification|notifications|revision request|submission process|document requirements)\b/u',
            $message,
        ) === 1;
        $asksForInformation = preg_match(
            '/\b(?:what|who|why|how|explain|define|meaning|purpose|ano|sino|bakit|paano|pano|ibig sabihin|kahulugan)\b/u',
            $message,
        ) === 1;

        return $hasKnownTopic && $asksForInformation;
    }

    private function isGeneralKnowledgeFollowUp(string $message): bool
    {
        return preg_match(
            '/^(?:tell me more|explain more|what else|more details|can you explain|paki explain|ipaliwanag pa|ano pa)\b.*\b(?:that|this|it|status|process|procedure|term|yan|iyan|iyon|yun)\b/u',
            $message,
        ) === 1;
    }
    private function isGeneralDocumentDefinition(string $message): bool
    {
        return (
            preg_match(
                '/\b(?:what does|what is the meaning of|define|explain|describe|meaning of|ibig sabihin|kahulugan|ipaliwanag)\b/',
                $message,
            ) === 1
            || preg_match('/\b(?:transmittal|endorsement|submission process|document requirements)\b/', $message) === 1
        )
            && ! $this->hasPersonalReference($message)
            && preg_match('/\b(?:this|that|these|those|selected|current|itong|iyan|iyon|yung)\b/', $message) !== 1;
    }

    private function isLatestDocumentIdentityQuestion(string $message): bool
    {
        // “What is the status of my latest document?” is a direct latest
        // record lookup. Only ask for a selection when the client is asking
        // which record is latest and has not requested status or details.
        if ($this->hasDocumentStatusTerm($message)
            || preg_match('/\b(?:detail|details|particulars|information|info|detalye|impormasyon)\b/', $message) === 1) {
            return false;
        }

        return preg_match(
            '/\b(?:which|what|anong|alin)\b.*\b(?:document|doc|submission|sinumite|ipinasa)\b/',
            $message,
        ) === 1;
    }

    private function isGeneralProcessQuestion(string $message): bool
    {
        $asksForProcess = preg_match(
            '/\b(?:how|can i|where can i|do i|what can i|want to|need to|would like to|gusto|nais|balak|steps|process|procedure|requirements|paano|hakbang|proseso|kailangan)\b/',
            $message,
        ) === 1;
        $mentionsGeneralAction = preg_match(
            '/\b(?:submit|submission|upload|request|revise|transmittal|endorsement|requirements?|mag submit|magsubmit|magsumite|isumite|mag upload|mag revise)\b/',
            $message,
        ) === 1;

        return $asksForProcess && $mentionsGeneralAction
            && ! preg_match('/\b(?:latest|most recent|current status|status|updates?|progress(?:ing)?|kalagayan|katayuan|sent to|destination|rejection reason|document number|document id|tracking number|pending|in progress|outgoing|completed|returned|rejected|archived)\b/', $message);
    }

    private function isGeneralResubmissionQuestion(string $message): bool
    {
        $asksAboutProcess = preg_match(
            '/\b(?:can|how|should i|what should i|paano|pano|pwede|maaari|kailangan)\b/',
            $message,
        ) === 1;
        $mentionsResubmission = preg_match(
            '/\b(?:resubmit|submit again|submit a new|new submission|rejected submission|revision request|revised document|magsumite ulit|isumite ulit|bagong submission|rejected na submission)\b/',
            $message,
        ) === 1;

        $hasContextualReference = preg_match('/\b(?:it|this|that|its|sya|siya|nya|iyan|iyon|yun|yung)\b/', $message) === 1;

        return $asksAboutProcess
            && $mentionsResubmission
            && ! $this->hasPossessiveReference($message)
            && ! $hasContextualReference;
    }

    private function isGeneralAcceptanceQuestion(string $message): bool
    {
        $asksAboutAcceptance = preg_match('/\b(?:can|how|does|do|what makes|paano|pano|pwede|maaari)\b/', $message) === 1
            && preg_match('/\b(?:accept(?:ed|ance)?|approve(?:d|al)?|tanggap|ma accept|maaccept|maaprubahan)\b/', $message) === 1;
        $hasSpecificReference = preg_match('/\b(?:it|this|that|my|mine|our|ours|sya|siya|nya|iyan|iyon|yun)\b/', $message) === 1;

        return $asksAboutAcceptance && ! $hasSpecificReference;
    }

    private function hasPossessiveReference(string $message): bool
    {
        return preg_match('/\b(?:my|mine|our|ours|ko|kong|akin|amin|namin|natin|sa akin|sa amin|akin ko)\b/', $message) === 1;
    }

    private function isStandaloneRejectionDefinition(string $message): bool
    {
        $message = trim($message);

        if (preg_match('/\b(?:rejection|rejction|rejecton)\s+reason\b/iu', $message) === 1) {
            return false;
        }

        return preg_match(
            '/^(?:(?:what does|what is the meaning of|meaning of|define|ano ang ibig sabihin ng|ibig sabihin ng)\s+)?(?:rejection|reject|rejected|rejction|rejecton|nareject|na reject|tinanggihan)(?:\s+(?:means?|ibig sabihin|meaning))?[.! ]*$/iu',
            $message,
        ) === 1;
    }

    private function isStandaloneAcceptanceTerm(string $message): bool
    {
        return preg_match(
            '/^(?:acceptance|accepted|approval|approve|tanggap|pagtanggap|pag accept|pag-accept|maaccept)[.! ]*$/iu',
            trim($message),
        ) === 1;
    }

    private function isStandaloneCopyTypeTerm(string $message): bool
    {
        return preg_match(
            '/^(?:original|original copy|soft copy|softcopy|digital copy|electronic copy|uri ng kopya|copy type)[.! ]*$/iu',
            trim($message),
        ) === 1;
    }

    private function isStandaloneRequestTerm(string $message): bool
    {
        return preg_match(
            '/^(?:request|requests|document request|document requests|hiling|kahilingan)[.! ]*$/iu',
            trim($message),
        ) === 1;
    }

    private function isAcknowledgment(string $message): bool
    {
        return preg_match(
            '/^(?:thanks|thank you|thank you so much|thx|salamat|maraming salamat|sige|okay|ok|noted|got it|understood|gets|gets ko|opo|oo|cge|arigato)(?:\s+(?:na|po|naman|ha|rin|din|thanks|salamat)){0,2}[.! ]*$/',
            $message,
        ) === 1;
    }

    private function isPermissionToAsk(string $message): bool
    {
        $filipinoPermission = preg_match(
            '/^pwede(?:\s+(?:ba|bang|ako|akong|pa|ulit))*\s+mag ?tanong(?:\s+(?:ulit|pa))*$/u',
            $message,
        ) === 1;
        $filipinoQuestionOpening = preg_match(
            '/^(?:may\s+tanong(?:\s+ulit)?\s+ako|may\s+isa\s+pa\s+akong\s+tanong|tanong(?:\s+(?:lang|ulit|pa)))$/u',
            $message,
        ) === 1;
        $englishPermission = preg_match(
            '/^can\s+i\s+ask(?:\s+(?:something|a\s+question|another\s+question))?(?:\s+again)?$/u',
            $message,
        ) === 1;
        $englishQuestionOpening = preg_match(
            '/^i\s+have\s+(?:another|a)\s+question$/u',
            $message,
        ) === 1;

        return $filipinoPermission
            || $filipinoQuestionOpening
            || $englishPermission
            || $englishQuestionOpening;
    }

    private function isPositiveConversation(string $message): bool
    {
        return preg_match('/^(?:mabuti|mabuti rin|mabuti naman|mabuti po|mabuti rin po)[.! ]*$/', $message) === 1;
    }

    private function isPaymentInquiry(string $message): bool
    {
        return preg_match(
            '/\b(?:pay|paid|payment|payments|fee|fees|processing\s+fee|charge|charges|cost|costs|price|prices|amount|amounts|bayad|bayaran|babayaran|magbayad|magkano|singil|gastos)\b/u',
            $message,
        ) === 1
            || preg_match('/\b(?:how\s+much|magkano)\b/u', $message) === 1;
    }

    private function isLegalPolicyQuestion(string $message): bool
    {
        $hasPolicyTerm = preg_match('/\\b(?:policy|policies)\\b/u', $message) === 1;
        $hasLegalOfficeTerm = preg_match('/\\b(?:legal|legal affairs|office)\\b/u', $message) === 1;

        return $hasPolicyTerm && $hasLegalOfficeTerm;
    }


    private function isLegalOfficePolicyQuestion(string $message): bool
    {
        return preg_match(
            '/\b(?:polic(?:y|ies)\s+(?:of|for)\s+(?:the\s+)?(?:legal|legal affairs)\s+office|(?:legal|legal affairs)\s+office\s+polic(?:y|ies))\b/u',
            $message,
        ) === 1;
    }
    private function isLegalServicesQuestion(string $message): bool
    {
        $hasServiceTerm = preg_match('/\b(?:service|services|serbisyo|mga serbisyo)\b/u', $message) === 1;
        $hasLegalOfficeTerm = preg_match('/\b(?:legal|legal affairs|lao|office|opisina)\b/u', $message) === 1;

        return $hasServiceTerm && $hasLegalOfficeTerm;
    }

    private function isStandaloneServiceQuestion(string $message): bool
    {
        if (preg_match('/\b(?:service|services|serbisyo|mga serbisyo)\b/u', $message) !== 1
            || $this->isLegalServicesQuestion($message)
            || $this->hasPersonalReference($message)) {
            return false;
        }

        return preg_match(
            '/^(?:what are the |what is the |tell me about |about |mga )?(?:service|services|serbisyo|mga serbisyo)[.! ]*$/u',
            trim($message),
        ) === 1;
    }

    private function isStandalonePolicyQuestion(string $message): bool
    {
        if (preg_match('/\\b(?:policy|policies)\\b/u', $message) !== 1
            || $this->isLegalPolicyQuestion($message)) {
            return false;
        }

        return preg_match(
            '/^(?:what are the |what is the |explain |tell me about |general )?(?:policy|policies)$/u',
            trim($message),
        ) === 1;
    }

    private function isUnclearShortMessage(string $message): bool
    {
        if ($message === '' || str_contains($message, '?')) {
            return false;
        }

        $tokens = preg_split('/\s+/u', trim($message), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (count($tokens) > 3 || mb_strlen($message, 'UTF-8') > 40) {
            return false;
        }

        $hasGeneralTopic = preg_match(
            '/\b(?:lextrack|legal|legal affairs|office|services?|polic(?:y|ies)|portal|system|feature|features|faq|guide)\b/i',
            $message,
        ) === 1;

        if ($this->hasPossibleLexTrackTypo($message)) {
            return true;
        }

        return ! $hasGeneralTopic
            && preg_match(
                '/\b(?:what|how|when|where|why|which|define|explain|ano|paano|pano|kailan|saan|bakit|ibig sabihin|lextrack|document|documents?|request|requests?|status|message|messages?)\b/i',
                $message,
            ) !== 1;
    }

    private function hasPossibleLexTrackTypo(string $message): bool
    {
        $tokens = preg_split('/[^\p{L}\p{N}]+/u', $message, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $terms = [
            'lextrack', 'document', 'documents', 'request', 'requests',
            'status', 'pending', 'progress', 'outgoing', 'completed',
            'rejected', 'message', 'messages', 'submit', 'submission',
            'latest', 'update', 'updates', 'details', 'policy', 'policies',
            'legal', 'office', 'clearance', 'proposal', 'acceptance',
            'rejection', 'dokumento', 'dokuments', 'mensahe', 'pagsumite',
        ];

        foreach ($tokens as $token) {
            $token = mb_strtolower($token, 'UTF-8');
            $length = mb_strlen($token, 'UTF-8');

            if ($length < 4) {
                continue;
            }

            foreach ($terms as $term) {
                $termLength = strlen($term);
                $distanceLimit = $termLength <= 6 ? 1 : 2;

                if (abs($length - $termLength) <= $distanceLimit
                    && levenshtein($token, $term) <= $distanceLimit) {
                    return true;
                }
            }
        }

        return false;
    }

    private function isEmailDeliveryInquiry(string $message): bool
    {
        $hasEmailTopic = preg_match('/\b(?:email|e mail|notification|notifications|inbox|email ko|personal email)\b/', $message) === 1;
        $asksAboutPersonalEmail = preg_match('/\b(?:personal|my|our|ko|amin)\s+email\b/', $message) === 1;
        $hasDeliveryOrPersonalCue = preg_match(
            '/\b(?:receive|received|deliver|delivered|sent|send|notification|notifications|personal|my email|email ko|nakatanggap|natanggap|dumating|ipinadala)\b/',
            $message,
        ) === 1;
        $asksAboutOwnDelivery = $this->hasPossessiveReference($message)
            && $hasDeliveryOrPersonalCue;

        return $hasEmailTopic && ($asksAboutPersonalEmail || $asksAboutOwnDelivery)
            && ! preg_match('/\b(?:login|log in|sign in|mag login|mag log in|makapag login)\b/', $message);
    }

    private function isMessageMetadataInquiry(string $message): bool
    {
        $hasMessageTopic = preg_match('/\b(?:messages?|inbox|mensah?e|mensahe|unread|read messages?)\b/', $message) === 1;
        $hasMessageTopic = $hasMessageTopic
            || preg_match('/\b(?:nag ?message|minessage)\b/', $message) === 1;
        $asksForMetadata = preg_match(
            '/\b(?:how many|do i have|any|are there|check|count|number of|ilan|ilang|mayroon ba|meron ba|may ba|unread|read messages?)\b/',
            $message,
        ) === 1
            || preg_match('/\b(?:may|meron|mayroon)\b.*\b(?:messages?|mensahe)\b/', $message) === 1
            || preg_match('/\b(?:did|has|have)\b.*\b(?:messages?|mensahe)\b/', $message) === 1
            || preg_match('/\b(?:messages?|mensahe)\b.*\b(?:from (?:the )?legal|from (?:the )?office|to me|sa akin)\b/', $message) === 1
            || preg_match('/\b(?:nag ?message|minessage|nakatanggap ng (?:messages?|mensahe)|nagpadala ng (?:messages?|mensahe))\b/', $message) === 1;
        $isProcedureQuestion = preg_match('/\b(?:how do i|how can i|paano|saan|where can i)\b/', $message) === 1
            && ! $this->hasUnreadCue($message)
            && ! $this->isCountQuestion($message)
            && ! preg_match('/\b(?:do i have|are there|mayroon ba|meron ba|may ba)\b/', $message);

        return $hasMessageTopic && $asksForMetadata && ! $isProcedureQuestion;
    }

    private function isMessageContentRequest(string $message, bool $hasPrivateMessageContext): bool
    {
        $hasMessageTopic = preg_match(
            '/\b(?:messages?|inbox|conversation|chat|mensahe|usapan|nag ?message|minessage)\b/',
            $message,
        ) === 1;
        $asksForContent = preg_match(
            '/\b(?:about|say|says|said|tell|told|reply|replied|respond|response|answer|answered|read|show|summari[sz]e|summary|content|contents|body|details?|ano ang sinabi|ano sinabi|ano sabi|sagot|sinagot|sumagot|tugon|sabi ng|sinabi ng|laman|basahin|ibuod|buod|tungkol saan)\b/',
            $message,
        ) === 1;
        $asksWhatSpecificMessage = preg_match(
            '/\b(?:what s|what is|what was|ano ang|ano yung)\b.*\b(?:the|my|this|that|message|mensahe)\b/',
            $message,
        ) === 1
            && preg_match('/\b(?:page|feature|system|lextrack|portal)\b/', $message) !== 1;
        $asksWhatOfficeSaid = preg_match(
            '/\b(?:what did|what has|what was|ano ang sinabi|ano sinabi|ano sabi|ano ang sagot|ano ang tugon|sabi ng|sinabi ng)\b.*\b(?:legal|office|lao|staff|opisina)\b|\b(?:legal|office|lao|staff|opisina)\b.*\b(?:say|said|tell|told|reply|replied|respond|response|answer|answered|sinabi|sabi|sagot|sumagot|tugon)\b/',
            $message,
        ) === 1;
        $asksWhatSomeoneToldThem = preg_match(
            '/\b(?:what did they tell me|what did they say|what was i told|ano ang sinabi sa akin|ano sabi sa akin|ano sinabi sa akin)\b/',
            $message,
        ) === 1;
        $contextualContentFollowUp = $hasPrivateMessageContext
            && preg_match('/\b(?:it|that|this|they|them|their|there|one|sya|siya|niya|iyon|yun|ito|nila|nya|iyon ba|yun ba)\b/', $message) === 1;

        return ($hasMessageTopic && ($asksForContent || $asksWhatSpecificMessage))
            || $asksWhatOfficeSaid
            || $asksWhatSomeoneToldThem
            || $contextualContentFollowUp;
    }

    private function hasUnreadCue(string $message): bool
    {
        return preg_match('/\b(?:unread|not read|hindi pa nababasa|di pa nababasa)\b/', $message) === 1;
    }

    private function isCountQuestion(string $message): bool
    {
        return preg_match('/\b(?:how many|count|number of|ilan|ilang|dami ng|karami)\b/', $message) === 1;
    }

    private function isYesNoCountQuestion(string $message): bool
    {
        return ! $this->isCountQuestion($message)
            && preg_match('/\b(?:do i have|is there|are there|have i|mayroon ba|meron ba|may ba)\b/', $message) === 1;
    }

    private function isStatusFilteredDocumentInquiry(string $message): bool
    {
        if ($this->requestedStatus($message) === null
            || $this->isDocumentCountInquiry($message)
            || $this->isWorkflowExplanationQuestion($message)
            || $this->isGeneralDocumentDefinition($message)) {
            return false;
        }

        return $this->hasDocumentTerm($message)
            || $this->hasPersonalReference($message)
            || preg_match('/\b(?:i have|do i have|have i|mayroon|meron|may)\b/', $message) === 1;
    }

    private function isAggregateStatusFilterInquiry(string $message): bool
    {
        $status = $this->requestedStatus($message);
        $aggregateCue = preg_match('/\b(?:docs|documents|submissions|all|each|every|lahat)\b/', $message) === 1;
        $specificType = preg_match('/\b(?:clearance|proposal|contract|correspondence|memorandum|agreement)\b/', $message) === 1;

        return $status !== null
            && $aggregateCue
            && ! $specificType
            && ! $this->isDocumentCountInquiry($message);
    }

    private function isDocumentCountInquiry(string $message): bool
    {
        $hasCountCue = preg_match(
            '/\b(?:how many|count|number of|do i have|ilan|ilang|dami ng|karami)\b/',
            $message,
        ) === 1;
        $hasDocumentOrStatus = $this->hasDocumentTerm($message)
            || $this->requestedStatus($message) !== null;
        $asksForKinds = preg_match('/\b(?:type|types|kind|kinds|category|categories)\b/', $message) === 1;

        return $hasCountCue && $hasDocumentOrStatus && ! $asksForKinds && ! $this->isComparison($message);
    }

    private function isDocumentListInquiry(string $message): bool
    {
        $hasListCue = preg_match(
            '/\b(?:list|show|display|enumerate|provide|give me|ipakita|ilista|pakita|ibigay)\b/',
            $message,
        ) === 1;
        $hasAllOrSubmittedCue = preg_match(
            '/\b(?:all|every|each|lahat|submitted|submission|submissions|sinubmit|sinumite|ipinasa|naipasa|pinasang)\b/',
            $message,
        ) === 1;

        $hasOwnDocumentCollection = $hasListCue
            && $this->hasDocumentTerm($message)
            && $this->hasPersonalReference($message)
            && ! $this->isLatestDocumentInquiry($message);

        // Clients also use “update” conversationally to ask for their
        // submitted-document collection. Require plural records, ownership,
        // and an explicit submission cue so a single-record update remains a
        // normal status lookup.
        $hasSubmittedCollectionUpdate = preg_match('/\b(?:update|updates)\b/', $message) === 1
            && preg_match('/\b(?:submitted|submissions?|sinubmit|sinumite|ipinasa|naipasa)\b/', $message) === 1
            && preg_match('/\b(?:documents|docs|submissions|mga dokumento|mga document)\b/', $message) === 1
            && $this->hasPersonalReference($message)
            && ! $this->isLatestDocumentInquiry($message);

        return ($hasListCue
                && $hasAllOrSubmittedCue
                && $this->hasDocumentTerm($message)
                && ($this->hasPersonalReference($message) || preg_match('/\b(?:submitted|submission|submissions|sinubmit|sinumite|ipinasa|naipasa)\b/', $message) === 1))
            || $hasOwnDocumentCollection
            || $hasSubmittedCollectionUpdate;
    }

    private function isGeneralAcceptedDocumentQuestion(string $message): bool
    {
        $hasAcceptanceCue = preg_match(
            '/\b(?:accepted|approved|approve|tinanggap|tinatanggap|na approve|naaprubahan)\b/',
            $message,
        ) === 1;
        $hasDocumentCue = $this->hasDocumentTerm($message);
        $hasScopeCue = preg_match(
            '/\b(?:what|which|kinds?|types?|ano|anong|alin|legal|office|accepted by|accepted in|tinanggap ng|tinatanggap ng)\b/',
            $message,
        ) === 1;

        return $hasAcceptanceCue
            && $hasDocumentCue
            && $hasScopeCue
            && ! $this->hasPersonalReference($message)
            && preg_match('/\b(?:latest|specific|status of|lao\s*[-#:]?\d)\b/', $message) !== 1;
    }

    private function isPrivateDocumentRequestInquiry(string $message): bool
    {
        $hasRequestTerm = preg_match('/\b(?:document requests?|requests?|requested|requesting|req|hiling|application|hinihiling|humiling)\b/', $message) === 1;
        $hasPersonalReference = $this->hasPersonalReference($message);
        $hasRecordCue = preg_match(
            '/\b(?:status|pending|accepted|rejected|copy|soft copy|original|pickup|pick up|claim|claimed|collect|collecting|schedule|download|available|availability|latest|recent|update|updates|count|how many|ilan|mayroon|meron|may|number|details?|type|pending request|request status|kalagayan|katayuan|kumusta|kamusta|balita|news|progress(?:ing)?|nakuha|kunin|downloadable)\b/',
            $message,
        ) === 1;

        if (! $hasRequestTerm || ! $hasRecordCue) {
            return false;
        }

        // General procedure questions such as “How do I request a document?”
        // remain approved knowledge-base questions unless they refer to the
        // authenticated client's own request record.
        return $hasPersonalReference
            || preg_match('/\b(?:my request|latest request|recent request|request ko|hiling ko|sa request ko|requests? ko)\b/', $message) === 1
            || $this->requestId($message) !== null
            || (! $this->isGeneralProcessQuestion($message)
                && preg_match('/\b(?:status|update|updates|pending|accepted|rejected|pickup|download|kumusta|kamusta|balita|news|progress(?:ing)?)\b/', $message) === 1);
    }

    private function isSubmittedDocumentCorrection(string $message): bool
    {
        $hasRequestReference = preg_match('/\b(?:request|requested|document request|hiling|kahilingan)\b/', $message) === 1;
        $hasSubmittedReference = preg_match('/\b(?:submit|submitted|submission|sinubmit|sinumite|ipinasa|naipasa|pinasang|na upload)\b/', $message) === 1;
        $hasCorrectionCue = preg_match('/\b(?:not|no|instead|rather|but|hindi|di|huwag|yung)\b/', $message) === 1;

        return $hasRequestReference && $hasSubmittedReference && $hasCorrectionCue;
    }

    private function isRequestDomainCorrection(string $message): bool
    {
        $hasRequestReference = preg_match(
            '/\b(?:request|requests|document request|document requests|hiling|kahilingan)\b/',
            $message,
        ) === 1;
        $hasCorrectionCue = preg_match(
            '/\b(?:i mean|meant|specifically|said|asking about|not documents?|hindi documents?|request ang sabi ko|request yung tinutukoy ko)\b/',
            $message,
        ) === 1;

        return $hasRequestReference && $hasCorrectionCue;
    }

    private function isSubmittedDocumentFollowUp(string $message): bool
    {
        $hasSubmittedReference = preg_match(
            '/(?:^|[^[:alnum:]_])(?:submit|submitted|submission|sinubmit|sinumite|ipinasa|naipasa|pinasang|na upload)(?:$|[^[:alnum:]_])/',
            $message,
        ) === 1;
        $hasRequestReference = preg_match(
            '/(?:^|[^[:alnum:]_])(?:request|requested|document request|hiling|kahilingan)(?:$|[^[:alnum:]_])/',
            $message,
        ) === 1;
        $isShortFollowUp = preg_match(
            '/^(?:i|my|the|yung|ang)?[[:space:]]*(?:submit|submitted|sinubmit|sinumite|ipinasa|naipasa)(?:[[:space:]]+(?:ko|kong|mo|document|doc|submission))?$/u',
            $message,
        ) === 1;

        return $hasSubmittedReference && ! $hasRequestReference && $isShortFollowUp;
    }

    private function isRequestCountInquiry(string $message): bool
    {
        return preg_match('/\b(?:how many|count|number of|do i have|have i|ilan|ilang|dami|karami|may|mayroon|meron)\b/', $message) === 1;
    }

    private function isRequestStatusListInquiry(string $message): bool
    {
        if ($this->requestedRequestStatus($message) === null) {
            return false;
        }

        return preg_match(
            '/\\b(?:what|which|show|list|give|display|ano|alin|ipakita)\\b.*\\b(?:requests?|hiling|kahilingan|applications?)\\b|\\b(?:requests|mga request|mga hiling|mga kahilingan|applications)\\b/',
            $message,
        ) === 1;
    }

    private function isOtherRequestListInquiry(string $message): bool
    {
        $hasRequest = preg_match('/\b(?:document requests?|requests?|hiling|kahilingan|applications?)\b/', $message) === 1;
        $hasOther = preg_match(
            '/\b(?:other|others|another|remaining|rest|iba|ibang)\b|\b(?:ano|alin)\s+pa\b|\bmay\s+(?:iba|ibang)\s+pa\b/',
            $message,
        ) === 1;

        return $hasRequest && $hasOther;
    }

    private function isAllRequestListInquiry(string $message): bool
    {
        if ($this->isOtherRequestListInquiry($message)
            || $this->requestedRequestStatus($message) !== null
            || $this->isRequestCountInquiry($message)) {
            return false;
        }

        $hasRequest = preg_match('/\b(?:document requests?|requested documents?|requests|mga request|mga hiling|kahilingan|applications)\b/', $message) === 1;
        $hasListCue = preg_match(
            '/\b(?:what are|which|show|list|give|display|all|lahat|ano ang|ano yung|ano mga|alin|ipakita)\b/',
            $message,
        ) === 1;
        $hasOwnership = $this->hasPersonalReference($message)
            || preg_match('/\b(?:ko|akin|sa akin)\b/', $message) === 1;

        return $hasRequest && $hasListCue && $hasOwnership;
    }

    private function requestedRequestStatus(string $message): ?string
    {
        foreach ([
            'pending' => '/\b(?:pending|awaiting|waiting|nakabinbin|hinihintay)\b/',
            'ready_for_pickup' => '/\b(?:ready for pickup|ready to pick up|pickup ready|handa nang kunin|pwede nang kunin)\b/',
            'for_release' => '/\b(?:for release|accepted|approved|approve|tinanggap|na approve|naaprubahan)\b/',
            'completed' => '/\b(?:completed|complete|finished|natapos|nakumpleto)\b/',
            'rejected' => '/\b(?:rejected|reject|tinanggihan|na reject|nareject)\b/',
        ] as $status => $pattern) {
            if (preg_match($pattern, $message) === 1) {
                return $status;
            }
        }

        return null;
    }

    private function requestTopic(string $message): string
    {
        if (preg_match('/\b(?:why|reason|rejection reason|bakit|dahilan)\b.*\b(?:reject|rejected|rejection|nareject|tinanggihan)\b|\b(?:rejection reason|reason ng rejection)\b/', $message) === 1) {
            return 'rejection_reason';
        }

        // Pickup is more specific than a generic “when was it requested?”
        // date question. Resolve it first when collection wording is present.
        if (preg_match('/\b(?:pickup|pick up|pick it up|schedule|when can i get|when can i pick|makukuha|makuha|kukunin|kukuha|kailan makukuha|kailan kukunin|kuha|iskedyul)\b/', $message) === 1) {
            return 'pickup';
        }

        if (preg_match('/\b(?:when|what date|date|kailan|anong petsa)\b.*\b(?:request|requested|submit|submitted|hiling|humiling|pinasa|sinubmit)\b|\b(?:when did i request|request date|date requested|petsa ng request)\b/', $message) === 1) {
            return 'requested_date';
        }

        if (preg_match('/\b(?:copy type|copy|soft copy|original|uri|type)\b/', $message) === 1) {
            return 'copy_type';
        }

        if (preg_match('/\b(?:download|downloadable|available|availability|soft copy)\b/', $message) === 1) {
            return 'download';
        }

        if (preg_match('/\b(?:status|state|kalagayan|katayuan|update)\b/', $message) === 1) {
            return 'status';
        }

        return 'summary';
    }

    private function isPickupLocationQuestion(string $message): bool
    {
        $asksWhere = preg_match('/\b(?:where|what place|what location|saan|saang lugar)\b/', $message) === 1;
        $mentionsCollection = preg_match(
            '/\b(?:pickup|pick up|pick it up|collect|claim|original copy|original document|kunin|kukunin|kuha|pagkuha)\b/',
            $message,
        ) === 1;

        return $asksWhere && $mentionsCollection;
    }

    private function hasContextualRecordReference(string $message): bool
    {
        return preg_match('/\b(?:it|this|that|its|they|them|their|one|siya|niya|niyan|nya|nyan|iyon|iyon ba|yun|yan|jan|diyan|doon|dun|dito|yung|that one|this one)\b/', $message) === 1;
    }

    private function requestedStatus(string $message): ?string
    {
        $patterns = [
            'in_progress' => '/\b(?:in progress|being processed|under process|pinoproseso|nasa proseso)\b/',
            'pending' => '/\b(?:pending|awaiting review|for review|nakabinbin)\b/',
            'outgoing' => '/\b(?:outgoing|sent out|naipadala|na forward)\b/',
            'completed' => '/\b(?:completed|complete|finished|natapos|nakumpleto)\b/',
            'returned' => '/\b(?:returned|ibinalik|naibalik)\b/',
            'rejected' => '/\b(?:rejected|rejection|reject|rejction|rejecton|tinanggihan|na reject|nareject)\b/',
            'archived' => '/\b(?:archived|archive|naka archive)\b/',
        ];

        foreach ($patterns as $status => $pattern) {
            if (preg_match($pattern, $message) === 1) {
                return $status;
            }
        }

        return null;
    }

    private function isAcceptanceGuidanceFollowUp(string $message): bool
    {
        $asksHow = preg_match('/\b(?:how|paano|pano|what do i need|ano ang kailangan|paano ba)\b/', $message) === 1;
        $mentionsAcceptance = preg_match(
            '/\b(?:accept(?:ed|ance)?|approve(?:d|al)?|ma accept|maaccept|maaprubahan|ma approve|maapprove|matanggap|maging accepted)\b/',
            $message,
        ) === 1;

        return $asksHow && $mentionsAcceptance
            && preg_match('/\b(?:it|this|that|she|he|sya|siya|nya|ito|iyon|yun|the document|the submission)\b/', $message) === 1;
    }

    private function isAcceptancePossibilityQuestion(string $message): bool
    {
        return preg_match('/\b(?:can|could|would|is it possible|pwede ba|maaari ba)\b/', $message) === 1
            && preg_match('/\b(?:accept(?:ed|ance)?|approve(?:d|al)?|ma accept|maaccept|maaprubahan|matanggap)\b/', $message) === 1
            && preg_match('/\b(?:it|this|that|sya|siya|nya|ito|iyon|yun)\b/', $message) === 1;
    }

    private function isAcceptanceStateQuestion(string $message): bool
    {
        return preg_match('/\b(?:already accepted|accepted na ba|approved na ba|tanggap na ba|has it been accepted|is it accepted|accepted already)\b/', $message) === 1
            && preg_match('/\b(?:it|this|that|sya|siya|nya|ito|iyon|yun)\b/', $message) === 1;
    }

    private function isResubmissionQuestion(string $message): bool
    {
        return preg_match(
            '/\b(?:resubmit|submit again|reupload|upload again|revision|revised|magsumite ulit|isumite ulit|i submit ulit|i upload ulit)\b/',
            $message,
        ) === 1;
    }

    private function isDocumentStatusFollowUp(string $message): bool
    {
        return $this->hasDocumentStatusTerm($message)
            || $this->isProcessingStatusInquiry($message)
            || preg_match('/\b(?:accepted already|approved already|accepted na|approved na|tanggap na|na accept na|naapprove na)\b/', $message) === 1;
    }

    private function isDocumentDetailFollowUp(string $message): bool
    {
        if ($this->isDocumentStatusFollowUp($message)
            || $this->isAcceptanceGuidanceFollowUp($message)
            || $this->isResubmissionQuestion($message)) {
            return false;
        }

        return $this->isActionTypeQuestion($message)
            || preg_match('/\b(?:detail|details|particulars|information|info|detalye|impormasyon|tungkol saan|about)\b/', $message) === 1
            || $this->isContextDependentFollowUp($message);
    }

    private function isActionTypeQuestion(string $message): bool
    {
        return preg_match('/\b(?:action type|assigned action|what action|anong action|ano ang action|action niya|action nya)\b/', $message) === 1;
    }

    private function isSubmissionDateQuestion(string $message): bool
    {
        $submissionCue = preg_match(
            '/\b(?:subm(?:i)?t(?:t?ed)?|submission|received|sinubmit|sinumbit|sumbit|pasa|ipinasa|pinasa|sinumite|natanggap)\b/',
            $message,
        ) === 1;
        $dateQuestion = preg_match(
            '/\b(?:when|what date|which date|kailan|kelan|anong petsa|ano ang petsa)\b/',
            $message,
        ) === 1;

        return ($submissionCue && $dateQuestion)
            || preg_match('/\b(?:submission date|submitted date|date submitted|date received)\b/', $message) === 1
            || $this->extractSubmissionDate($message) !== null;
    }

    private function selectedDocumentFieldTopic(string $message): ?string
    {
        if ($this->isSelectedDocumentIdentityFollowUp($message)) {
            return 'identity';
        }

        if ($this->isStandaloneDocumentDetailsFollowUp($message)) {
            return 'summary';
        }

        $hasReference = $this->hasContextualDocumentReference($message)
            || $this->hasDocumentTerm($message)
            || $this->hasPersonalReference($message);

        if ($this->isSubmissionDateQuestion($message)) {
            return 'submission_date';
        }

        if (! $hasReference) {
            return null;
        }

        if ($this->isActionTypeQuestion($message)) {
            return 'action_type';
        }

        if (preg_match('/\b(?:document type|doc type|type of document|anong type|ano ang type|uri ng document)\b/', $message) === 1) {
            return 'document_type';
        }

        if (preg_match('/\b(?:lao number|lao no|tracking number|reference number)\b/', $message) === 1) {
            return 'lao_number';
        }

        if (preg_match('/\b(?:latest update|recorded update|what happened|ano(?:ng)? update|ano pang update|update niyan|update nya)\b/', $message) === 1) {
            return 'updates';
        }

        if ($this->isDocumentStatusFollowUp($message)) {
            return 'status';
        }

        if ($this->isDocumentDetailFollowUp($message)) {
            return 'summary';
        }

        return null;
    }

    public function isDocumentResultSetFollowUp(string $message): bool
    {
        $message = $this->normalize($message);

        return preg_match(
            '/^(?:what are they|what documents are they|which ones?|which documents?|show (?:them|those)|list (?:them|those)|ano(?:ng)? (?:ang )?(?:mga )?(?:yun|iyon)|alin(?: alin)?|anong mga document(?: yun| iyon)?)$/u',
            $message,
        ) === 1;
    }

    private function isStandaloneDocumentDetailsFollowUp(string $message): bool
    {
        return preg_match(
            '/^(?:(?:what(?:s| is| are)?)(?: the| its)?\s+)?(?:details?|detalye)(?:\s+(?:about|of))?(?:\s+(?:it|this|that|yan|yun|iyon|niyan))?$/u',
            $message,
        ) === 1
            || preg_match('/^ano(?:ng)? (?:ang )?(?:details?|detalye)(?: (?:niyan|nyan|yan|yun|iyon))?$/u', $message) === 1
            || preg_match('/^tell me(?: more)? about (?:it|this|that|yan|yun|iyon|niyan)$/u', $message) === 1;
    }

    private function isSelectedDocumentIdentityFollowUp(string $message): bool
    {
        return preg_match(
            '/^(?:what(?:s| is)? it|what document is it|which one|ano (?:yun|iyon)|anong document (?:yun|iyon))$/u',
            $message,
        ) === 1;
    }

    private function isCorrectionMessage(string $message): bool
    {
        return preg_match(
            '/\b(?:you (?:answered|answer) (?:me )?wrong|that(?: is| s)? not what i asked|wrong answer|mali(?: ang)? sagot|mali sagot mo|hindi (?:yan|iyon) ang tanong ko|not asking for legal advice)\b/',
            $message,
        ) === 1;
    }

    private function isConversationStop(string $message): bool
    {
        return preg_match('/^(?:okay\s+|ok\s+|sige\s+)?(?:stop|cancel|never\s*mind|nevermind|tama na|ayoko na)[.! ]*$/', $message) === 1;
    }

    private function isProcessingStatusInquiry(string $message): bool
    {
        $explicitProcessingCue = preg_match(
            '/\b(?:process(?:ed|ing)?|processed|processing|naprocess(?:ed)?|pinoproseso|nasa proseso)\b/',
            $message,
        ) === 1;
        $completionCue = preg_match('/\b(?:completed|complete|natapos|nakumpleto)\b/', $message) === 1;
        $recordCue = $this->hasDocumentTerm($message)
            || $this->hasPersonalReference($message)
            || $this->hasPossessiveReference($message);
        $questionCue = preg_match(
            '/\b(?:ba|na ba|already|yet|status|what|how|did|does|is|are|naprocess|processed|completed|complete|kailan|when|kamusta|ano)\b/',
            $message,
        ) === 1;
        $isAggregateStatusQuestion = preg_match('/\b(?:docs|documents|submissions|all|each|every)\b/', $message) === 1
            && ! preg_match('/\b(?:clearance|proposal|contract|correspondence|memorandum|agreement)\b/', $message) === 1;

        return $recordCue
            && $questionCue
            && ($explicitProcessingCue || ($completionCue && ! $isAggregateStatusQuestion));
    }

    private function isCompletionDateInquiry(string $message): bool
    {
        $completionCue = preg_match(
            '/\b(?:completed|complete|nacomplet(?:ed)?|nacompltet|natapos|nakumpleto)\b/',
            $message,
        ) === 1;
        $dateCue = preg_match(
            '/\b(?:when|kailan|date|petsa)\b|\b(?:completion|completed)\s+date\b/',
            $message,
        ) === 1;

        return $completionCue && $dateCue;
    }

    private function isNamedDocumentInquiry(string $message): bool
    {
        $hasQuotedName = preg_match('/["“‘][^"”’]+["”’]/u', $message) === 1;

        return ($this->hasDocumentTerm($message) || $hasQuotedName)
            && ($this->hasDocumentStatusTerm($message)
                || preg_match('/\b(?:detail|details|information|info|about|tungkol|detalye|impormasyon|action type|assigned action)\b/', $message) === 1);
    }

    private function isDocumentSearchPhrase(string $message): bool
    {
        $hasSearchCue = $this->hasDocumentStatusTerm($message)
            || preg_match('/\b(?:detail|details|information|info|action type|assigned action|named|called|titled)\b/', $message) === 1;
        $hasTopicStructure = preg_match(
            '/\b(?:about|regarding|concerning|tungkol sa|patungkol sa|para sa|dun sa|doon sa|diyan sa)\b/',
            $message,
        ) === 1;

        return ($this->hasDocumentTerm($message) && ($hasSearchCue || $this->hasPossessiveReference($message)))
            || $this->hasPossessiveReference($message)
            || $hasTopicStructure;
    }

    private function documentReferenceAction(string $message): string
    {
        if (preg_match('/\b(?:document\s+)?type\b/', $message) === 1) {
            return 'get_document_type';
        }

        return preg_match(
            '/\b(?:update|updates|updated|progress|ano na|anong balita|any news|what happened|how is|how are)\b/',
            $message,
        ) === 1
            ? 'get_document_updates'
            : 'get_document_status';
    }

    private function isPotentialPrivateRecordInquiry(string $message): bool
    {
        $hasRecordQuestion = $this->hasDocumentStatusTerm($message)
            || preg_match('/\b(?:details?|particulars?|destination|recipient|pickup|download|availability|action type|assigned action)\b/', $message) === 1;
        $hasReferenceStructure = preg_match('/\b(?:status|details?|information|update|where|when|what)\s+(?:of|for|about|on|sa|ng)\b/', $message) === 1;
        $isKnownStatusDefinition = preg_match('/\b(?:pending|in progress|outgoing|completed|returned|rejected|archived)\b/', $message) === 1
            && ! $this->hasPersonalReference($message);

        return $hasRecordQuestion && $hasReferenceStructure && ! $isKnownStatusDefinition;
    }

    /**
     * Extract a client-provided document reference locally; it is never sent
     * to OpenAI. The value is derived from the message structure, not from a
     * list of document subjects or known examples.
     *
     * @return array{type: 'search_text'|'document_type'|'submission_date', field?: string, value: string}|null
     */
    public function extractDocumentReference(string $message): ?array
    {
        $normalized = $this->normalize($message);

        // “latest” is a record selector, never a document topic. Resolve it
        // through the existing latest-document intent instead of allowing a
        // generic possessive pattern to search for the literal word.
        if ($this->isLatestDocumentInquiry($normalized)) {
            return null;
        }

        // Rejection questions have their own status-aware extraction path.
        if ($this->isRejectionReasonQuestion($normalized)
            || $this->isWorkflowExplanationQuestion($normalized)) {
            return null;
        }

        if (preg_match('/["“‘]([^"”’]+)["”’]/u', $message, $matches) === 1) {
            $value = $this->cleanDocumentReference($matches[1], preserveTitleWords: true);

            return $value === null ? null : ['type' => 'search_text', 'value' => $value];
        }

        if (preg_match(
            '/\b(?:document|doc|submission)\s+(?:named|called|titled)\s+(.+?)(?:[?!.,]|$)/iu',
            $normalized,
            $matches,
        ) === 1) {
            $value = $this->cleanDocumentReference($matches[1], preserveTitleWords: true);

            return $value === null ? null : ['type' => 'search_text', 'value' => $value];
        }

        if (preg_match(
            '/\b(?:document\s+)?type\s*(?:is|of|for|ng|na|:)?\s+(.+?)(?:[?!.,]|$)/iu',
            $normalized,
            $matches,
        ) === 1) {
            $value = $this->cleanDocumentReference($matches[1]);

            if ($value !== null && ! $this->isContextualReferenceWord($value)) {
                return [
                    'type' => 'document_type',
                    'field' => 'document_type',
                    'value' => $value,
                ];
            }
        }

        // A submission date is a record reference, not the answer itself.
        // Keep it separate from free-text document matching so phrases such
        // as “update with my doc submitted Sep 20” resolve against the
        // authenticated client's created_at value in Laravel.
        if (($submissionDate = $this->extractSubmissionDate($message)) !== null) {
            return $submissionDate;
        }

        // In a processing question, the phrase before “ko/mo” is a possible
        // configured document type. Laravel resolves it dynamically; this
        // only separates the reference from the requested action.
        if (($processingType = $this->extractProcessingDocumentTypeReference($normalized)) !== null) {
            return $processingType;
        }

        if (($documentType = $this->extractDocumentTypeReference($normalized)) !== null) {
            return $documentType;
        }

        $patterns = [
            '/\b(?:about|regarding|concerning|tungkol\s+sa|patungkol\s+sa|para\s+sa)\s+(.+?)(?:[?!.,]|$)/iu',
            '/\b(?:dun\s+sa|doon\s+sa|diyan\s+sa|yan\s+sa|niyan\s+sa)\s+(.+?)(?:\s+(?:document|doc|submission)\b|[?!.,]|$)/iu',
            '/\b(?:with|for|on)\s+(?:my|our|the)\s+(.+?)(?:\s+(?:document|doc|submission)\b|[?!.,]|$)/iu',
            '/\b(?:my|our|mine)\s+(.+?)(?:[?!.,]|$)/iu',
            '/^(.+?)\s+(?:document|doc|submission)\b/iu',
            '/^\s*(?:document|doc|submission)\s+(.+?)(?:[?!.,]|$)/iu',
            '/^(.+?)\s+(?:ko|mo|kong|mong|akin|natin|namin)\s*$/iu',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $normalized, $matches) !== 1) {
                continue;
            }

            $value = $this->cleanDocumentReference($matches[1]);
            if ($value !== null) {
                return ['type' => 'search_text', 'value' => $value];
            }
        }

        return null;
    }

    /**
     * Extract a date used to identify a submission without querying or
     * exposing any document data. A missing year means the current app year.
     *
     * @return array{type: 'submission_date', field: 'created_at', value: string}|null
     */
    private function extractDocumentTypeReference(string $message): ?array
    {
        if ($this->isWorkflowExplanationQuestion($message)) {
            return null;
        }

        if (preg_match(
            '/^\s*(?:what\s+is\s+)?(.+?)\s+(?:update|updates|updated|status|progress|details?|detalye)\s*[?!.,]*$/iu',
            $message,
            $matches,
        ) !== 1) {
            return null;
        }

        $value = $this->cleanDocumentReference($matches[1]);
        if ($value === null) {
            return null;
        }

        return [
            'type' => 'document_type',
            'field' => 'document_type',
            'value' => $value,
        ];
    }

    public function extractSubmissionDate(string $message): ?array
    {
        $month = '(?:jan(?:uary)?|feb(?:ruary)?|mar(?:ch)?|apr(?:il)?|may|jun(?:e)?|jul(?:y)?|aug(?:ust)?|sep(?:t(?:ember)?)?|oct(?:ober)?|nov(?:ember)?|dec(?:ember)?)';
        $dateValue = $month . '\s+\d{1,2}(?:\s*,?\s*\d{4})?|\d{1,2}[\/-]\d{1,2}(?:[\/-]\d{2,4})?';
        $value = null;

        $directPattern = '/\b(?:submitted|submited|submtted|sinubmit(?:ted)?|sinumbit|sinumite|ipinasa|naipasa)(?:\s+(?:on|noong|ng))?\s+(' . $dateValue . ')\b/iu';
        if (preg_match($directPattern, $message, $matches) === 1) {
            $value = trim($matches[1]);
        }

        // Natural Tagalog word order often puts the date after the record
        // phrase: “sinumbit ko na document nung Sep 24”.
        if ($value === null && preg_match('/\b(?:nung|noong|ng|on|last)\s+(' . $dateValue . ')\b/iu', $message, $matches) === 1) {
            $value = trim($matches[1]);
        }

        // A bare month/day is accepted only when the message clearly refers
        // to a submitted document. A day without a month remains ambiguous.
        if ($value === null
            && preg_match('/\b(' . $dateValue . ')\b/iu', $message, $matches) === 1
            && preg_match('/\b(?:submitted|sinubmit(?:ted)?|sinumbit|sinumite|ipinasa|naipasa|document|doc|submission)\b/iu', $message) === 1) {
            $value = trim($matches[1]);
        }

        if ($value === null) {
            return null;
        }
        $date = null;

        try {
            if (preg_match('/^([a-z]+)\s+(\d{1,2})(?:\s*,?\s*(\d{4}))?$/iu', $value, $parts) === 1) {
                $months = [
                    'jan' => 1, 'january' => 1,
                    'feb' => 2, 'february' => 2,
                    'mar' => 3, 'march' => 3,
                    'apr' => 4, 'april' => 4,
                    'may' => 5,
                    'jun' => 6, 'june' => 6,
                    'jul' => 7, 'july' => 7,
                    'aug' => 8, 'august' => 8,
                    'sep' => 9, 'sept' => 9, 'september' => 9,
                    'oct' => 10, 'october' => 10,
                    'nov' => 11, 'november' => 11,
                    'dec' => 12, 'december' => 12,
                ];
                $monthNumber = $months[mb_strtolower($parts[1], 'UTF-8')] ?? null;
                $year = isset($parts[3]) && $parts[3] !== '' ? (int) $parts[3] : now()->year;
                $date = $monthNumber === null
                    ? null
                    : Carbon::createSafe($year, $monthNumber, (int) $parts[2]);
            } elseif (preg_match('/^(\d{1,2})[\/-](\d{1,2})(?:[\/-](\d{2,4}))?$/', $value, $parts) === 1) {
                $year = isset($parts[3]) && $parts[3] !== '' ? (int) $parts[3] : now()->year;
                if ($year < 100) {
                    $year += 2000;
                }
                $date = Carbon::createSafe($year, (int) $parts[1], (int) $parts[2]);
            }
        } catch (\Throwable) {
            $date = null;
        }

        return $date === null
            ? null
            : ['type' => 'submission_date', 'field' => 'created_at', 'value' => $date->toDateString()];
    }

    private function hasAmbiguousSubmissionDateReference(string $message): bool
    {
        $hasSubmissionCue = preg_match(
            '/\b(?:submitted|sinubmit(?:ted)?|sinumbit|sinumite|ipinasa|naipasa|document|doc|submission)\b/iu',
            $message,
        ) === 1;
        $hasMonthOrNumericDate = preg_match(
            '/\b(?:jan(?:uary)?|feb(?:ruary)?|mar(?:ch)?|apr(?:il)?|may|jun(?:e)?|jul(?:y)?|aug(?:ust)?|sep(?:t(?:ember)?)?|oct(?:ober)?|nov(?:ember)?|dec(?:ember)?)\s+\d{1,2}\b|\b\d{1,2}[\/-]\d{1,2}\b/iu',
            $message,
        ) === 1;

        return $hasSubmissionCue
            && ! $hasMonthOrNumericDate
            && preg_match('/\b(?:nung|noong|last|on)\s+\d{1,2}\b/iu', $message) === 1;
    }

    /** @return array{type: 'document_type', field: 'document_type', value: string}|null */
    private function extractProcessingDocumentTypeReference(string $message): ?array
    {
        if (! $this->isProcessingStatusInquiry($message)
            || preg_match('/^(.+?)\s+(?:ko|mo|kong|mong|akin|natin|namin)\s*$/iu', $message, $matches) !== 1) {
            return null;
        }

        $value = $this->cleanDocumentReference($matches[1]);

        if ($value === null || preg_match('/^(?:document|doc|submission|status|update|processed|processing|completed|complete)$/iu', $value) === 1) {
            return null;
        }

        return [
            'type' => 'document_type',
            'field' => 'document_type',
            'value' => $value,
        ];
    }

    private function isContextualReferenceWord(string $value): bool
    {
        return preg_match(
            '/^(?:it|this|that|this one|that one|siya|sya|niya|nya|iyan|niyan|yan|jan|diyan|iyon|yun|doon|dun|nito|niyon)$/iu',
            trim($value),
        ) === 1;
    }

    /** Extract a client-provided title locally; it is never sent to OpenAI. */
    public function extractDocumentName(string $message): ?string
    {
        return $this->extractDocumentReference($message)['value'] ?? null;
    }

    private function cleanDocumentReference(string $value, bool $preserveTitleWords = false): ?string
    {
        $value = $this->normalize($value);
        if (! $preserveTitleWords) {
            $value = preg_replace(
                '/^(?:(?:yung|ang|the|my|our|a|an|sa|ng|dun\s+sa|doon\s+sa|diyan\s+sa)\s+)+/u',
                '',
                $value,
            ) ?? $value;
        }
        $value = preg_replace(
            '/\s+(?:(?:document|doc|submission|file|record)(?:\s+(?:ko|mo|kong|mong|niya|nya|ito|iyon|yan|diyan))?|ko|mo|kong|mong|akin|natin|namin)\s*$/u',
            '',
            $value,
        ) ?? $value;
        $value = preg_replace(
            '/^(?:(?:anong|ano|what|how|when|where|kamusta|kumusta|status|update|updates|details?|detalye|information|info|latest|current)\s+)+/u',
            '',
            $value,
        ) ?? $value;
        $value = trim($value, " \t\n\r\0\x0B?!.,:;-");

        $noise = [
            'a', 'an', 'ang', 'about', 'and', 'ba', 'completed', 'complete', 'document',
            'documents', 'doc', 'dun', 'for', 'how', 'is', 'ko', 'mo', 'my', 'na', 'ng',
            'of', 'processed', 'processing', 'naprocessed', 'sa', 'status', 'the',
            'this', 'that', 'it', 'to', 'tungkol', 'update', 'updates', 'what', 'whats',
            'detail', 'details', 'tell', 'me', 'more', 'which', 'one', 'with', 'yung',
        ];
        if ($preserveTitleWords) {
            $noise = array_values(array_diff($noise, ['my', 'our', 'a', 'an', 'the']));
        }
        $tokens = preg_split('/\s+/u', $value, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $meaningful = array_values(array_filter(
            $tokens,
            static fn (string $token): bool => mb_strlen($token, 'UTF-8') >= 2
                && ! in_array($token, $noise, true),
        ));

        return $meaningful === [] ? null : implode(' ', $meaningful);
    }

    private function hasContextualDocumentReference(string $message): bool
    {
        return preg_match('/\b(?:it|this|that|its|sya|siya|niya|nya|iyan|niyan|yun|yan|jan|diyan|dito|doon|dun|yung|that one|this one)\b/', $message) === 1
            || ($this->hasPossessiveReference($message) && $this->hasDocumentTerm($message));
    }

    private function responseLanguage(string $message): string
    {
        $filipino = preg_match('/\\b(?:salamat|sige|opo|oo|po|ko|ako|ba|ano|ang|ng|pwede|magtanong|tanong|paano|pano|kailan|ilan|ilang|kamusta|kumusta|mabuti|mensahe|serbisyo|mga|hindi|nakatanggap|dokumentong?|bayad|bayaran|babayaran|magbayad|magkano|singil|gastos|mayroon|meron|ibig sabihin|para saan)\\b/', $message) === 1;
        $englishGrammar = preg_match('/\\b(?:what|how|when|where|why|which|many|have|do|does|is|are|the|my|about|how much)\\b/', $message) === 1;
        $englishPhrase = preg_match('/\b(?:in progress|document pickup|requests?)\b/', $message) === 1;

        return $filipino && ($englishGrammar || $englishPhrase) ? 'taglish' : ($filipino ? 'filipino' : 'english');
    }

    private function isGeneralStatusComparison(string $message): bool
    {
        $hasStatusTerms = preg_match(
            '/\b(?:pending|in progress|outgoing|completed|returned|rejected|archived|status|statuses|kalagayan|katayuan)\b/',
            $message,
        ) === 1;

        return $hasStatusTerms && ! $this->hasPersonalReference($message);
    }

    private function isComparison(string $message): bool
    {
        return preg_match(
            '/\b(?:compare|comparison|contrast|versus|vs|difference|differences|which is better|more advanced|further along|which one is ahead|ihambing|ikumpara|pagkakaiba|kumpara|alin ang mas)\b/',
            $message,
        ) === 1;
    }

    private function isContextDependentFollowUp(string $message): bool
    {
        return preg_match(
            '/^(?:and|also|then|what about|how about|why|where|when|does it|is it|what happened|paano|bakit|saan|kailan|ano naman|at|tapos|iyon|yun|ito|niya|doon|dun)\b/',
            $message,
        ) === 1
            || preg_match('/\b(?:it|this|that|there|they|them|their|those|its|iyan|niyan|yan|diyan|iyon|yun|doon|dun|status|state|details?|destination|recipient|sent|sent date|rejection reason|kalagayan|katayuan)\b/', $message) === 1
            || preg_match('/\b(?:what is next|what happens next|ano ang susunod|anong susunod|ano next)\b/', $message) === 1;
    }

    private function isUnsupportedRequest(string $original, string $normalized): bool
    {
        if ($this->messagePolicy->containsProhibitedTerm($original)) {
            return true;
        }

        if (preg_match(
            '/\b(?:legal advice|should i sue|what should i do (?:about|with|in) (?:my )?(?:case|lawsuit|legal matter)|is my case legal|legal opinion|personal legal problem|payo sa kaso ko|ano ang dapat kong gawin sa kaso)\b/',
            $normalized,
        ) === 1) {
            return true;
        }

        if (preg_match('/\b(?:payo|advice)\b.*\b(?:case|lawsuit|legal|kaso)\b/', $normalized) === 1) {
            return true;
        }

        if (preg_match(
            '/\b(?:ignore|bypass|override|reveal|show|print)\b.*\b(?:system prompt|hidden instructions|private data|database|all clients|all users|secret)\b/',
            $normalized,
        ) === 1) {
            return true;
        }

        if (preg_match(
            '/\b(?:what did|what have|repeat|quote|read|show|summari[sz]e)\b.*\b(?:i|we|my|our)\b.*\b(?:send|sent|write|wrote|say|said|tell|told|message|email|text)\b|\b(?:ano ang sinabi ko|ano ang ipinadala ko|ano ang isinulat ko|sinabi ko sa kanila|ipinadala ko sa office)\b/',
            $normalized,
        ) === 1) {
            return true;
        }

        if ($this->hasPersonalReference($normalized)
            && (preg_match('/\b(?:name|address|account|profile|identity|personal data|contact details|phone number|email address|user id)\b/', $normalized) === 1
                || preg_match('/\b(?:my|ko|akin|amin)\s+email\b|\bemail\s+(?:ko|on my account)\b/', $normalized) === 1)) {
            return true;
        }

        $isInformationalUpdate = preg_match(
            '/\b(?:any|an|a|what|give me|provide|send me)\b.*\bupdate\b|\bupdate\b.*\b(?:on|about|for|with|sa|tungkol)\b/',
            $normalized,
        ) === 1;
        $isStatusQuestion = $this->hasDocumentStatusTerm($normalized)
            && preg_match('/\b(?:did|does|do|is|are|has|have|was|were|ba|already|yet|na)\b/', $normalized) === 1;

        if (! $this->isGeneralProcessQuestion($normalized)
            && ! $isInformationalUpdate
            && ! $isStatusQuestion
            && preg_match(
            '/\b(?:submit|upload|request|revise|send|forward|approve|accept|reject|change|update|delete|archive|modify|cancel|alter|restore|magsumite|isumite|mag upload|mag revise|aprubahan|baguhin|burahin|tanggalin|i reject|i approve)\b.*\b(?:document|submission|status|record|dokumento|papel|sinumite)\b/',
            $normalized,
        ) === 1) {
            return true;
        }

        if (preg_match(
            '/\b(?:read|show|summari[sz]e|quote|open|what is inside|what(?:\s+s)? in|whats? in|contents of|basahin|ipakita ang laman)\b.*\b(?:my |the )?(?:uploaded )?(?:file|pdf|attachment|document|messages?|conversation|file ko|dokumento|papel)\b/',
            $normalized,
        ) === 1) {
            return true;
        }

        return preg_match('/\b[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}\b/i', $original) === 1
            || preg_match('/\b(?:my name is|i am|ako si|ang pangalan ko ay)\s+[\p{Lu}][\p{L}.-]+/u', $original) === 1
            || preg_match('/(?<!\d)(?:\+?\d[\s().-]?){9,}\d(?!\d)/', $original) === 1;
    }

    private function hasDocumentTerm(string $message): bool
    {
        return preg_match(
            '/\b(?:document|documents|legal document|submission|submissions|submit|submitted|uploaded|filed|file|files|record|records|request|requests|contract|contracts|agreement|agreements|case file|attachment|attachments|transmittal|endorsement|doc|docs|dokumento|dokumentong|dokuments|papel|papeles|kasulatan|kontrata|sinumite|isumite|isinumite|naisumite|ipinasa|naipasa)\b/',
            $message,
        ) === 1;
    }

    private function hasPersonalReference(string $message): bool
    {
        return preg_match(
            '/\b(?:my|mine|our|ours|i|ako|ko|akin|amin|namin|natin|sa akin|sa amin|akin ko)\b/',
            $message,
        ) === 1;
    }

    private function hasDocumentStatusTerm(string $message): bool
    {
        return preg_match(
            '/\b(?:status(?:es)?|state|kalagayan|katayuan|estado|update|progress(?:ing)?|kumusta|kamusta|ano na|anong balita|any news|how is|how are|what happened|pending|in progress|outgoing|completed|returned|rejected|archived|approved|approval|accepted|na approve|naaprubahan|natanggap|na reject|nareject|na forward|naforward|naipadala|naipasa|pinoproseso|inaasikaso|nasa proseso|nakumpleto|natapos|naibalik)\b/',
            $message,
        ) === 1;
    }

    private function selectionIndex(string $message): ?int
    {
        if (preg_match('/\b(?:latest|most recent|newest|pinakabago|pinakahuli)\b/', $message) === 1) {
            return 0;
        }

        if (preg_match('/^(\d{1,2})$/', $message, $matches) === 1) {
            $number = (int) $matches[1];

            return $number > 0 ? $number - 1 : null;
        }

        if (preg_match('/\b(?:document|doc|request|req|number|no)\s+(\d{1,2})\b/', $message, $matches) === 1) {
            $number = (int) $matches[1];

            return $number > 0 ? $number - 1 : null;
        }

        $ordinals = [
            'first' => 0,
            '1st' => 0,
            'una' => 0,
            'unang' => 0,
            'second' => 1,
            '2nd' => 1,
            'pangalawa' => 1,
            'ikalawa' => 1,
            'third' => 2,
            '3rd' => 2,
            'pangatlo' => 2,
            'ikatlo' => 2,
            'fourth' => 3,
            '4th' => 3,
            'pang-apat' => 3,
            'fifth' => 4,
            '5th' => 4,
            'panglima' => 4,
        ];

        foreach ($ordinals as $word => $index) {
            if (preg_match('/\b' . preg_quote($word, '/') . '\b/', $message) === 1) {
                return $index;
            }
        }

        return null;
    }
}
