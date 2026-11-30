<?php

namespace Tests\Unit;

use App\Ai\Agents\LexTrackAssistant;
use App\Services\ActionTypeKnowledgeService;
use App\Services\LexTrackKnowledgeBaseService;
use Tests\TestCase;

class KnowledgeBaseConfigurationTest extends TestCase
{
    /** @var list<string> */
    private array $temporaryPaths = [];

    public function test_configured_approved_file_is_used_by_the_assistant_and_action_type_service(): void
    {
        $path = $this->temporaryKnowledgeBase(<<<'KNOWLEDGE'
Status: Approved

# 8. Document Action Types
## 8.1 For Review
# 9. Status Definitions
KNOWLEDGE
        );
        config(['chatbot.knowledge_base_path' => $path]);

        $assistant = new LexTrackAssistant;
        $actionTypes = new ActionTypeKnowledgeService(new LexTrackKnowledgeBaseService);

        $this->assertTrue($assistant->hasApprovedKnowledgeBase());
        $this->assertStringContainsString('For Review', $assistant->instructions());
        $this->assertSame(['For Review'], $actionTypes->approvedActionTypes());
    }

    public function test_render_secret_path_is_a_runtime_fallback_when_no_override_is_set(): void
    {
        $path = $this->temporaryKnowledgeBase("Status: Approved\n");
        config([
            'chatbot.knowledge_base_path' => null,
            'chatbot.knowledge_base_local_path' => $path . '.missing',
            'chatbot.knowledge_base_render_secret_path' => $path,
        ]);

        $knowledgeBase = new LexTrackKnowledgeBaseService;

        $this->assertSame($path, $knowledgeBase->path());
        $this->assertSame("Status: Approved\n", $knowledgeBase->approvedContent());
    }

    public function test_missing_or_unapproved_file_returns_controlled_unavailable_state(): void
    {
        config([
            'chatbot.knowledge_base_path' => sys_get_temp_dir() . '/lextrack-guide-does-not-exist-' . bin2hex(random_bytes(4)),
        ]);

        $assistant = new LexTrackAssistant;
        $actionTypes = new ActionTypeKnowledgeService(new LexTrackKnowledgeBaseService);

        $this->assertFalse($assistant->hasApprovedKnowledgeBase());
        $this->assertStringContainsString('temporarily', $assistant->instructions());
        $this->assertStringContainsString('unavailable', $assistant->instructions());
        $this->assertSame([], $actionTypes->approvedActionTypes());
    }

    protected function tearDown(): void
    {
        foreach ($this->temporaryPaths as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }

        parent::tearDown();
    }

    private function temporaryKnowledgeBase(string $contents): string
    {
        $path = tempnam(sys_get_temp_dir(), 'lextrack-guide-');
        $this->assertNotFalse($path);
        file_put_contents($path, $contents);
        $this->temporaryPaths[] = $path;

        return $path;
    }
}
