<?php

namespace Tests\Unit;

use App\Models\Document;
use PHPUnit\Framework\TestCase;

class DocumentParticularsFormattingTest extends TestCase
{
    public function test_particulars_are_saved_in_sentence_case(): void
    {
        $document = new Document([
            'particulars' => 'review of contract',
        ]);

        $this->assertSame('Review of contract', $document->particulars);
    }

    public function test_particulars_preserve_the_remaining_letter_case(): void
    {
        $document = new Document([
            'particulars' => 'review of MOA',
        ]);

        $this->assertSame('Review of MOA', $document->particulars);
    }

    public function test_existing_lowercase_particulars_are_displayed_in_sentence_case(): void
    {
        $document = new Document;
        $document->setRawAttributes([
            'particulars' => 'existing lowercase record',
        ]);

        $this->assertSame('Existing lowercase record', $document->particulars);
    }

    public function test_particulars_support_unicode_and_nullable_values(): void
    {
        $document = new Document([
            'particulars' => 'ñandú review',
        ]);

        $this->assertSame('Ñandú review', $document->particulars);

        $document->particulars = null;

        $this->assertNull($document->particulars);
    }
}
