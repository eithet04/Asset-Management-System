<?php

namespace Tests\Feature;

use App\Actions\Auth\SendLoginCode;
use App\Models\Role;
use App\Models\User;
use App\Notifications\LoginCodeNotification;
use App\Support\Sms\SmsSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use RuntimeException;
use Tests\TestCase;

/**
 * Phase 9: two-factor sign-in. After the password, a 6-digit code goes to the
 * Gmail address (Gmail sign-in) or the phone (phone sign-in).
 */
class TwoFactorLoginTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<array{to: string, message: string}> */
    private array $sentTexts = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['auth.two_factor.enabled' => true]);
        $this->app->instance(SmsSender::class, new class($this->sentTexts) implements SmsSender
        {
            public function __construct(private array &$sent) {}

            public function send(string $to, string $message): void
            {
                $this->sent[] = ['to' => $to, 'message' => $message];
            }
        });
    }

    public function test_gmail_sign_in_sends_a_code_by_email_and_signs_in_only_after_the_code(): void
    {
        Notification::fake();
        $user = $this->employee();

        $this->signIn('worker@gmail.com')->assertRedirect(route('login.verify'));
        $this->assertGuest();

        $code = $this->sentCode($user, 'mail');
        $this->get(route('login.verify'))->assertOk()->assertSeeText('Check your email')->assertSeeText('wo•••');

        $this->post(route('login.verify.store'), ['code' => $code])->assertRedirect(route('employee.dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertNull(session(SendLoginCode::SESSION_KEY));
    }

    public function test_phone_sign_in_sends_the_code_by_text_message(): void
    {
        $user = $this->employee();

        $this->signIn('09761234567')->assertRedirect(route('login.verify'));
        $this->get(route('login.verify'))->assertOk()->assertSeeText('Check your phone')->assertSeeText('No text message? Send it to my email');

        $this->assertCount(1, $this->sentTexts);
        $this->assertSame('+959761234567', $this->sentTexts[0]['to']);
        preg_match('/\b(\d{6})\b/', $this->sentTexts[0]['message'], $matches);
        $this->post(route('login.verify.store'), ['code' => $matches[1]])->assertRedirect(route('employee.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_a_wrong_code_counts_down_and_five_wrong_codes_start_over(): void
    {
        Notification::fake();
        $this->employee();
        $this->signIn('worker@gmail.com');

        $this->from(route('login.verify'))->post(route('login.verify.store'), ['code' => '000000'])
            ->assertRedirect(route('login.verify'))
            ->assertSessionHasErrors(['code' => 'That code is not right. You have 4 tries left.']);
        foreach (range(1, 3) as $ignored) {
            $this->post(route('login.verify.store'), ['code' => '000000']);
        }
        $this->post(route('login.verify.store'), ['code' => '000000'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('identifier');

        $this->assertGuest();
        $this->get(route('login.verify'))->assertRedirect(route('login'));
    }

    public function test_an_expired_code_is_refused(): void
    {
        Notification::fake();
        $user = $this->employee();
        $this->signIn('worker@gmail.com');
        $code = $this->sentCode($user, 'mail');

        $this->travel(11)->minutes();

        $this->post(route('login.verify.store'), ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_a_new_code_can_be_sent_after_a_minute_and_replaces_the_old_one(): void
    {
        Notification::fake();
        $user = $this->employee();
        $this->signIn('worker@gmail.com');
        $oldCode = $this->sentCode($user, 'mail');

        $this->post(route('login.verify.resend'))->assertSessionHasErrors('code');
        Notification::assertSentToTimes($user, LoginCodeNotification::class, 1);

        $this->travel(61)->seconds();
        $this->post(route('login.verify.resend'))->assertRedirect(route('login.verify'));
        Notification::assertSentToTimes($user, LoginCodeNotification::class, 2);

        $newCode = $this->sentCode($user, 'mail', last: true);
        if ($newCode !== $oldCode) {
            $this->post(route('login.verify.store'), ['code' => $oldCode])->assertSessionHasErrors('code');
        }
        $this->post(route('login.verify.store'), ['code' => $newCode])->assertRedirect(route('employee.dashboard'));
    }

    public function test_a_phone_sign_in_can_switch_the_code_to_email(): void
    {
        Notification::fake();
        $user = $this->employee();
        $this->signIn('09761234567');
        $this->travel(61)->seconds();

        $this->post(route('login.verify.email'))->assertRedirect(route('login.verify'));

        $code = $this->sentCode($user, 'mail');
        $this->post(route('login.verify.store'), ['code' => $code])->assertRedirect(route('employee.dashboard'));
    }

    public function test_an_account_deactivated_between_the_two_steps_cannot_finish_signing_in(): void
    {
        Notification::fake();
        $user = $this->employee();
        $this->signIn('worker@gmail.com');
        $code = $this->sentCode($user, 'mail');
        $user->update(['is_active' => false]);

        $this->post(route('login.verify.store'), ['code' => $code])->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_a_failed_text_message_keeps_the_person_on_the_sign_in_page(): void
    {
        $this->employee();
        $this->app->instance(SmsSender::class, new class implements SmsSender
        {
            public function send(string $to, string $message): void
            {
                throw new RuntimeException('Gateway is down.');
            }
        });

        $this->from(route('login'))->signIn('09761234567')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('identifier');
        $this->assertNull(session(SendLoginCode::SESSION_KEY));
    }

    public function test_the_code_page_needs_a_password_first_and_remember_me_is_kept(): void
    {
        Notification::fake();
        $this->get(route('login.verify'))->assertRedirect(route('login'));

        $user = $this->employee();
        $this->post(route('login.store'), ['identifier' => 'worker@gmail.com', 'password' => 'Secure-password1!', 'remember' => '1']);
        $this->post(route('login.verify.store'), ['code' => $this->sentCode($user, 'mail')]);

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->remember_token);
    }

    public function test_switching_two_factor_off_signs_in_after_the_password(): void
    {
        config(['auth.two_factor.enabled' => false]);
        $user = $this->employee();

        $this->signIn('worker@gmail.com')->assertRedirect(route('employee.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    private function employee(): User
    {
        $role = Role::query()->firstOrCreate(['slug' => User::ROLE_EMPLOYEE], ['name' => 'Employee']);

        return User::factory()->create([
            'role_id' => $role->id,
            'email' => 'worker@gmail.com',
            'phone' => '+959761234567',
            'password' => 'Secure-password1!',
            'is_active' => true,
        ]);
    }

    private function signIn(string $identifier): TestResponse
    {
        return $this->post(route('login.store'), ['identifier' => $identifier, 'password' => 'Secure-password1!']);
    }

    /**
     * The code inside the LoginCodeNotification sent to the user (the first one, or the last one).
     */
    private function sentCode(User $user, string $channel, bool $last = false): string
    {
        $sent = Notification::sent($user, LoginCodeNotification::class)
            ->filter(fn (LoginCodeNotification $notification) => $notification->channel === $channel);
        $this->assertNotEmpty($sent, "No {$channel} sign-in code was sent.");

        return ($last ? $sent->last() : $sent->first())->code;
    }
}
