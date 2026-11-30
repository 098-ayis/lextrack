<?php

namespace App\Services;

/**
 * Conservative local gate for text that could be sent to an external AI
 * provider. This is intentionally fail-closed for likely pasted records or
 * personal data; it is not a claim that arbitrary natural language can be
 * classified perfectly.
 */
class ChatbotPromptSafetyService
{
    public function isSafeGeneralQuestion(string $message): bool
    {
        if ($this->containsPotentialConfidentialContent($message)) {
            return false;
        }

        $normalized = trim(mb_strtolower($message, 'UTF-8'));
        $wordCount = count(preg_split('/\s+/u', $normalized, -1, PREG_SPLIT_NO_EMPTY) ?: []);

        // Only a short, single, question-shaped LexTrack request may use
        // external general assistance. This keeps ambiguous pasted text out
        // even when it has no recognizable identifier or privacy keyword.
        if ($wordCount > 30 || preg_match('/["“”‘’;:]/u', $message) === 1) {
            return false;
        }

        $hasQuestionCue = preg_match(
            '/^(?:what|who|why|how|when|where|which|can|could|do|does|is|are|compare|tell\s+me|explain|define|meaning|ano|sino|bakit|paano|pano|saan|kailan|ibig\s+sabihin|para\s+saan)\b/iu',
            $normalized,
        ) === 1;
        $hasLexTrackTopic = preg_match(
            '/\b(?:lextrack|documents?|submissions?|submit|uploads?|requests?|revisions?|transmittal|endorsement|notifications?|messages?|portal|statuses?|status|pending|in\s+progress|completed|outgoing|rejected|accepted|action|comments?|information|review|filing|signature|legal\s+opinion|legal\s+affairs|legal\s+office|login|sign\s+in|email|account|client|workflow|process|procedure|requirements?|system|office\s+hours?)\b/iu',
            $normalized,
        ) === 1;

        return $hasQuestionCue && $hasLexTrackTopic;
    }

    public function containsPotentialConfidentialContent(string $message): bool
    {
        $message = trim($message);

        if ($message === '') {
            return true;
        }

        // The chatbot accepts at most 1,000 characters. A large or multiline
        // submission is more likely to be pasted source text than a question.
        if (mb_strlen($message, 'UTF-8') > 500 || preg_match('/\R/u', $message) === 1) {
            return true;
        }

        if ($this->containsIdentifier($message)) {
            return true;
        }

        return preg_match(
            '/\b(?:confidential|private|personal(?:\s+data)?|sensitive|secret|restricted|internal\s+use|do\s+not\s+share|password|passcode|otp|one[- ]time\s+password|date\s+of\s+birth|birthdate|home\s+address|account\s+number|employee\s+(?:number|id)|student\s+(?:number|id)|signature|bank|salary|medical|diagnosis|case\s+details?)\b/iu',
            $message,
        ) === 1 || preg_match(
            '/\b(?:document|request|message|conversation|record|file|attachment)\s*(?:id|number|no\.?|#)?\s*[:#-]?\s*\d/iu',
            $message,
        ) === 1 || preg_match(
            '/\b(?:document_id|request_id|user_id|lao_number|rejection_reason|created_at|updated_at)\b/iu',
            $message,
        ) === 1 || preg_match(
            '/\b(?:status|rejection\s+reason|purpose|pickup|copy\s+type|sent\s+to|particulars|recipient|sender)\s*:/iu',
            $message,
        ) === 1 || preg_match(
            '/(?:-----BEGIN|<\/?(?:document|record|message|private|confidential)|\{\s*["\'](?:id|name|email|status)|\b(?:here\s+is|below\s+is|following\s+is|contents?\s+of|text\s+of)\b)/iu',
            $message,
        ) === 1;
    }

    private function containsIdentifier(string $message): bool
    {
        return preg_match('~\bLAO[\s./#:-]*\d[\p{L}\p{N}./#:-]*~iu', $message) === 1
            || preg_match('~\b(?:TRK|DOC|TRACKING)[\s#:-]*\d[\p{L}\p{N}-]*~iu', $message) === 1
            || preg_match('/\b[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}\b/i', $message) === 1
            || preg_match('/(?<!\d)(?:\+?\d[\s().-]?){9,}\d(?!\d)/', $message) === 1;
    }
}
