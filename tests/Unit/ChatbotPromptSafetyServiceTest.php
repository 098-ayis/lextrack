<?php

namespace Tests\Unit;

use App\Services\ChatbotPromptSafetyService;
use Tests\TestCase;

class ChatbotPromptSafetyServiceTest extends TestCase
{
    public function test_general_lextrack_questions_are_allowed(): void
    {
        $policy = new ChatbotPromptSafetyService;

        $this->assertTrue($policy->isSafeGeneralQuestion('What is LexTrack?'));
        $this->assertTrue($policy->isSafeGeneralQuestion('How do I submit a document?'));
        $this->assertTrue($policy->isSafeGeneralQuestion('What does For Review mean?'));
        $this->assertTrue($policy->isSafeGeneralQuestion('Compare Pending and Completed statuses.'));
        $this->assertTrue($policy->isSafeGeneralQuestion('Meaning of For Legal Opinion?'));
        $this->assertFalse($policy->containsPotentialConfidentialContent('What is LexTrack?'));
        $this->assertFalse($policy->containsPotentialConfidentialContent('How do I submit a document?'));
        $this->assertFalse($policy->containsPotentialConfidentialContent('What does For Review mean?'));
    }

    public function test_identifiers_pasted_records_and_confidential_text_are_blocked(): void
    {
        $policy = new ChatbotPromptSafetyService;

        foreach ([
            'What is the status of LAO-26-009?',
            'What is confidential information in LexTrack?',
            'Here is the text of my document: PRIVATE_DATABASE_RECORD',
            "status: PRIVATE_DATABASE_RECORD",
            'user_id: 17, document_id: 99',
            "first line\nsecond line",
        ] as $message) {
            $this->assertTrue(
                $policy->containsPotentialConfidentialContent($message),
                $message,
            );
        }
    }

    public function test_long_text_is_fail_closed(): void
    {
        $policy = new ChatbotPromptSafetyService;

        $this->assertTrue(
            $policy->containsPotentialConfidentialContent(str_repeat('LexTrack question ', 40)),
        );
        $this->assertFalse($policy->isSafeGeneralQuestion('Please explain the following text'));
    }
}
