<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\SupportConversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupportConversationTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $role): User
    {
        return User::factory()->create([
            'role_id' => Role::firstOrCreate(['slug' => $role], ['name' => $role])->id,
        ]);
    }

    public function test_sender_and_admin_can_exchange_and_resolve_messages(): void
    {
        $admin = $this->account(User::ROLE_ADMIN);
        $sender = $this->account(User::ROLE_EMPLOYEE);
        $other = $this->account(User::ROLE_EMPLOYEE);
        $this->get(route('about'))->assertOk()->assertSee(route('support.index'), false);
        $this->actingAs($sender)->get(route('support.index'))
            ->assertOk()->assertSeeText($admin->name)->assertSeeText($admin->email);

        $this->post(route('support.store'), [
            'name' => 'Forged name', 'email' => 'someone@example.com',
            'subject' => 'Equipment question', 'body' => 'Can you help with my laptop?',
        ])->assertSessionHasNoErrors();
        $ticket = SupportConversation::sole();
        $this->assertEquals($sender->id, $ticket->user_id);
        $this->assertSame($sender->email, $ticket->email);
        $this->post(route('support.reply', $ticket), ['body' => 'Second message before admin responds'])
            ->assertSessionHasErrors('body');
        $this->get(route('support.show', $ticket))->assertSeeText('Waiting for an administrator to reply.');

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertDontSeeText('Support inbox');
        $this->get(route('operations.notifications'))
            ->assertOk()->assertSeeText('Support inbox')->assertSeeText('Equipment question')->assertSeeText('Can you help with my laptop?')
            ->assertSee('<details class="support-inbox-toggle">', false);
        $this->get(route('support.index'))->assertOk()
            ->assertDontSeeText('New message')->assertDontSee('action="'.route('support.store').'"', false);
        $this->post(route('support.store'), [
            'name' => $admin->name, 'email' => $admin->email,
            'subject' => 'Admin message', 'body' => 'Should not create a ticket.',
        ])->assertForbidden();
        $this->post(route('support.reply', $ticket), ['body' => 'Please bring it to the asset desk.'])->assertRedirect();
        $this->patch(route('support.status', $ticket), ['status' => 'resolved'])->assertRedirect();
        $this->assertSame('resolved', $ticket->fresh()->status);
        $this->assertTrue($ticket->messages()->get()->last()->from_admin);

        $this->flushSession();
        $this->actingAs($other)->get(route('support.show', $ticket))->assertForbidden();
        $this->post(route('support.reply', $ticket), ['body' => 'Unauthorized'])->assertForbidden();
        $this->patch(route('support.status', $ticket), ['status' => 'open'])->assertForbidden();
        $this->get(route('support.index'))->assertDontSeeText('Equipment question');

        $this->actingAs($sender)->get(route('support.show', $ticket))
            ->assertOk()->assertSeeText('Please bring it to the asset desk.');
        $this->post(route('support.reply', $ticket), ['body' => 'Thank you.'])->assertRedirect();
        $this->assertSame('open', $ticket->fresh()->status);
        $this->assertDatabaseCount('support_messages', 3);
        $this->post(route('support.reply', $ticket), ['body' => 'Another message'])
            ->assertSessionHasErrors('body');
        $this->assertDatabaseCount('support_messages', 3);
    }

    public function test_guest_can_access_only_their_browser_conversations(): void
    {
        $this->post(route('support.store'), [
            'name' => 'Guest', 'email' => 'guest@example.com',
            'subject' => 'Sign-in help', 'body' => '<script>alert(1)</script>',
        ])->assertSessionHasNoErrors();
        $ticket = SupportConversation::sole();
        $this->get(route('support.show', $ticket))->assertOk()
            ->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
        $this->flushSession();
        $this->get(route('support.show', $ticket))->assertForbidden();
        $this->get(route('support.index'))->assertDontSeeText('Sign-in help');
    }

    public function test_invalid_message_does_not_create_partial_conversation(): void
    {
        $this->post(route('support.store'), ['email' => 'invalid'])
            ->assertSessionHasErrors(['name', 'email', 'subject', 'body']);
        $this->assertDatabaseCount('support_conversations', 0);
        $this->assertDatabaseCount('support_messages', 0);
    }
}
