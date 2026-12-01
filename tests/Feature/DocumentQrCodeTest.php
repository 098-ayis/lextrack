<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Services\DocumentQrToken;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RyanChandler\LaravelCloudflareTurnstile\Facades\Turnstile;
use Tests\TestCase;

class DocumentQrCodeTest extends TestCase
{
    public function test_qr_image_upload_without_turnstile_token_is_rejected(): void
    {
        Turnstile::fake();

        $this->postJson(route('public.track.qr'), [
            'qr_source' => 'image',
            'qr_token' => 'LEXTRACK-QR-1.invalid-token',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('cf-turnstile-response');
    }

    public function test_qr_image_upload_with_invalid_turnstile_token_is_rejected(): void
    {
        Turnstile::fake()->fail();

        $this->postJson(route('public.track.qr'), [
            'qr_source' => 'image',
            'qr_token' => 'LEXTRACK-QR-1.invalid-token',
            'cf-turnstile-response' => 'invalid-turnstile-token',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('cf-turnstile-response');
    }

    public function test_valid_turnstile_token_and_valid_qr_image_payload_are_accepted(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('documents', function (Blueprint $table) {
            $table->id('document_id');
            $table->string('lao_number')->nullable();
            $table->string('document_type')->nullable();
            $table->text('particulars')->nullable();
            $table->string('status')->nullable();
            $table->string('sent_to')->nullable();
            $table->timestamps();
        });
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id('log_id');
            $table->unsignedBigInteger('document_id');
            $table->string('action_type');
            $table->text('action_details');
            $table->text('old_value')->nullable();
            $table->text('new_value')->nullable();
            $table->timestamps();
        });

        $document = Document::query()->create([
            'lao_number' => 'LAO-26-001',
            'document_type' => 'Legal Document',
            'particulars' => 'Test document',
            'status' => 'outgoing',
            'sent_to' => 'Office of the President',
        ]);

        DB::table('activity_logs')->insert([
            'document_id' => $document->document_id,
            'action_type' => 'Document moved to outgoing',
            'action_details' => 'Sent to Office of the President on 2026-09-16.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('activity_logs')->insert([
            'document_id' => $document->document_id,
            'action_type' => 'Document updated',
            'action_details' => 'Returned From changed',
            'old_value' => json_encode(['returned_from' => null]),
            'new_value' => json_encode(['returned_from' => 'Office of the President']),
            'created_at' => now()->addMinute(),
            'updated_at' => now()->addMinute(),
        ]);

        Turnstile::fake();

        $this->postJson(route('public.track.qr'), [
            'qr_source' => 'image',
            'qr_token' => DocumentQrToken::encode($document),
            'cf-turnstile-response' => Turnstile::dummy(),
        ])->assertOk()
            ->assertJsonPath('document.tracking_number', 'LAO-26-001')
            ->assertJsonPath('document.status', 'in_progress')
            ->assertJsonPath('document.status_label', 'In Progress')
            ->assertJsonMissingPath('document.particulars')
            ->assertJsonMissingPath('document.document_type')
            ->assertJsonMissingPath('document.date_submitted')
            ->assertJsonMissingPath('document.timeline')
            ->assertDontSee('Test document')
            ->assertDontSee('Office of the President')
            ->assertDontSee('Document moved to outgoing');
    }

    public function test_valid_turnstile_token_and_invalid_qr_image_payload_use_existing_validation(): void
    {
        Turnstile::fake();

        $this->postJson(route('public.track.qr'), [
            'qr_source' => 'image',
            'qr_token' => 'not-a-lextrack-qr-token',
            'cf-turnstile-response' => Turnstile::dummy(),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('qr_token');
    }
}
