<?php

namespace Tests\Feature;

use App\Filament\Client\Pages\Messages as ClientMessages;
use App\Filament\Pages\Messages as StaffMessages;
use App\Models\Conversation;
use App\Models\DocumentRequest;
use App\Models\User;
use App\Services\MessageRateLimiter;
use App\Support\RoleSecurity;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class MessageRateLimitingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function test_client_message_action_blocks_the_twenty_first_message(): void
    {
        [$client, $conversation] = $this->makeClientConversation();
        $this->actingAs($client);
        $this->consumeMessageAttempts($client, 19);

        $component = Livewire::test(ClientMessagesRateLimitHarness::class)
            ->set('selectedConversation', $conversation->getKey())
            ->set('newMessage', 'Twentieth message')
            ->call('sendMessage')
            ->assertHasNoErrors()
            ->set('newMessage', 'Twenty-first message')
            ->call('sendMessage')
            ->assertHasErrors(['newMessage']);

        $this->assertSame(1, $conversation->messages()->count());
        $component->assertSet('newMessage', 'Twenty-first message');
    }

    public function test_staff_message_action_blocks_the_twenty_first_message(): void
    {
        [, $conversation] = $this->makeClientConversation();
        $staff = $this->makeStaffUser();
        $conversation->participants()->attach($staff->getKey(), ['joined_at' => now()]);
        $this->actingAs($staff);
        $this->consumeMessageAttempts($staff, 19);

        $component = Livewire::test(StaffMessagesRateLimitHarness::class)
            ->set('selectedConversation', $conversation->getKey())
            ->set('newMessage', 'Twentieth message')
            ->call('sendMessage')
            ->assertHasNoErrors()
            ->set('newMessage', 'Twenty-first message')
            ->call('sendMessage')
            ->assertHasErrors(['newMessage']);

        $this->assertSame(1, $conversation->messages()->count());
        $component->assertSet('newMessage', 'Twenty-first message');
    }

    /**
     * @return array{User, Conversation}
     */
    private function makeClientConversation(): array
    {
        $client = User::factory()->create([
            'status' => User::DEFAULT_STATUS,
        ]);
        $documentRequest = DocumentRequest::create([
            'purpose' => 'Rate limiting test',
            'user_id' => $client->getKey(),
            'status' => 'pending',
            'date_of_request' => today(),
        ]);
        $conversation = Conversation::create([
            'document_request_id' => $documentRequest->getKey(),
            'created_by' => $client->getKey(),
            'status' => 'active',
        ]);
        $conversation->participants()->attach($client->getKey(), ['joined_at' => now()]);

        return [$client, $conversation];
    }

    private function makeStaffUser(): User
    {
        $permissions = collect(['view_shared_messages', 'reply_shared_messages'])
            ->map(fn (string $name): Permission => Permission::create([
                'name' => $name,
                'guard_name' => 'web',
            ]));
        $role = Role::create([
            'name' => RoleSecurity::LEGAL_STAFF,
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo($permissions);

        $staff = User::factory()->create([
            'status' => User::DEFAULT_STATUS,
        ]);
        $staff->assignRole($role);

        return $staff;
    }

    private function consumeMessageAttempts(User $user, int $attempts): void
    {
        $limiter = app(MessageRateLimiter::class);

        for ($attempt = 0; $attempt < $attempts; $attempt++) {
            $this->assertNull($limiter->consume((int) $user->getKey()));
        }
    }
}

trait RendersMessageRateLimitTestView
{
    public function render(): View
    {
        return view()->file(__DIR__.'/../Fixtures/empty.blade.php');
    }
}

class ClientMessagesRateLimitHarness extends ClientMessages
{
    use RendersMessageRateLimitTestView;
}

class StaffMessagesRateLimitHarness extends StaffMessages
{
    use RendersMessageRateLimitTestView;
}
