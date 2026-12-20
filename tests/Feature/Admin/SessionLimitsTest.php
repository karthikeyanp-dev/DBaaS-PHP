<?php

use App\Auth\CodeStep;
use App\Auth\ResetPasswordNotification;
use App\Auth\SignInLimits;
use App\Filament\Auth\RequestReset;
use App\Filament\Auth\SignIn;
use App\Http\Middleware\EndStaleSessions;
use App\Http\Middleware\RequireFinishedCode;
use App\Models\User;
use Filament\Auth\Pages\PasswordReset\ResetPassword;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Illuminate\Cache\ArrayStore;
use Illuminate\Support\Collection;
use Illuminate\Support\Defer\DeferredCallbackCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Email;

/*
| Limits on top of Filament's sign-in (docs/decisions.md, "Sign-in and people"; BUILD-PLAN.md, "Security").
*/

beforeEach(function () {
    Filament::setCurrentPanel('admin');
});

/** What the mailer has been given: phpunit.xml sends mail to the array mailer. */
function mailSent(): Collection
{
    return Mail::mailer('array')->getSymfonyTransport()->messages();
}

/**
 * The email and the token in the link of a reset email: what the page behind the link is opened with.
 *
 * @return array{email: string, token: string}
 */
function resetLinkOf(Email $email): array
{
    preg_match('~https?://\S+/password-reset/reset\?[^\s<>"\')]+~', (string) $email->getTextBody(), $found);
    parse_str((string) parse_url(html_entity_decode($found[0] ?? ''), PHP_URL_QUERY), $query);

    return ['email' => (string) ($query['email'] ?? ''), 'token' => (string) ($query['token'] ?? '')];
}

function signInAs(User $person, string $password): Testable
{
    return Livewire::test(SignIn::class)
        ->set('data.email', $person->email)
        ->set('data.password', $password)
        ->call('authenticate');
}

function signedInFor(User $person): void
{
    test()->actingAs($person);
    $session = app('session')->driver();
    EndStaleSessions::start($session);
    CodeStep::passed($session, $person);
}

describe('sign-in limits', function () {
    it('allows 5 failed tries for one address from one place, then refuses even the right password', function () {
        $editor = User::factory()->editor()->create(['password' => 'the right password']);

        foreach (range(1, 5) as $try) {
            signInAs($editor, 'a wrong password')->assertHasErrors('data.email');
        }

        signInAs($editor, 'the right password')
            ->assertHasErrors('data.email')
            ->assertSee('Too many tries. Try again in 15 minutes.');

        expect(auth()->check())->toBeFalse();

        $this->travel(SignInLimits::MINUTES)->minutes();
        $this->travel(1)->seconds();

        signInAs($editor, 'the right password')->assertHasNoErrors();
        expect(auth()->user()?->is($editor))->toBeTrue();
    });

    it('counts a wrong authenticator code as a try', function () {
        $admin = User::factory()->admin()->withApp()->create(['password' => 'the right password']);
        $right = app(Google2FA::class)->getCurrentOtp('JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP');
        $wrong = $right === '123456' ? '654321' : '123456';

        foreach (range(1, 5) as $try) {
            signInAs($admin, 'the right password')
                ->set('data.multiFactor.app.code', $wrong)
                ->call('authenticate')
                ->assertHasErrors();

            // Past Filament's own limit of 5 sign-in submissions a minute from one place.
            $this->travel(61)->seconds();
        }

        signInAs($admin, 'the right password')->assertSee('Too many tries.');
        expect(auth()->check())->toBeFalse();
    });

    it('allows 20 tries for one address from all places, and 30 from one place for all addresses', function () {
        foreach (range(1, 20) as $try) {
            expect((new SignInLimits('Somebody@Example.com', "10.0.0.{$try}"))->wait())->toBe(0);
            (new SignInLimits('somebody@example.com ', "10.0.0.{$try}"))->failed();
        }

        expect((new SignInLimits('somebody@example.com', '10.0.0.99'))->wait())->toBeGreaterThan(0)
            ->and((new SignInLimits('somebody.else@example.com', '10.0.0.99'))->wait())->toBe(0);

        foreach (range(1, 30) as $try) {
            expect((new SignInLimits("person{$try}@example.com", '192.0.2.1'))->wait())->toBe(0);
            (new SignInLimits("person{$try}@example.com", '192.0.2.1'))->failed();
        }

        expect((new SignInLimits('a.new.person@example.com', '192.0.2.1'))->wait())->toBeGreaterThan(0)
            ->and((new SignInLimits('a.new.person@example.com', '192.0.2.2'))->wait())->toBe(0);
    });

    it('clears the tries for an address and place after signing in', function () {
        $editor = User::factory()->editor()->create(['password' => 'the right password']);

        foreach (range(1, 4) as $try) {
            signInAs($editor, 'a wrong password');
        }

        signInAs($editor, 'the right password')->assertHasNoErrors();
        auth()->logout();
        $this->travel(2)->minutes();

        foreach (range(1, 4) as $try) {
            signInAs($editor, 'a wrong password')->assertDontSee('Too many tries');
        }
    });

    it('keeps neither the email address nor the network address in the cache keys', function () {
        (new SignInLimits('somebody@example.com', '203.0.113.7'))->failed();

        $store = app('cache')->store()->getStore();
        $keys = $store instanceof ArrayStore
            ? implode(' ', array_keys((fn () => $this->storage)->call($store)))
            : DB::table('cache')->pluck('key')->implode(' ');

        expect($keys)->toContain('sign-in:pair:')
            ->and($keys)->not->toContain('somebody')
            ->and($keys)->not->toContain('203.0.113.7');
    });
});

describe('password reset', function () {
    it('sends 3 reset emails an hour to one address, then says to wait', function () {
        Notification::fake();
        $editor = User::factory()->editor()->create();

        foreach (range(1, 3) as $try) {
            Livewire::test(RequestReset::class)
                ->set('data.email', $editor->email)
                ->call('request')
                ->assertNotified(__(Password::RESET_LINK_SENT));

            // Laravel's own rule allows one email a minute.
            $this->travel(2)->minutes();
        }

        Livewire::test(RequestReset::class)
            ->set('data.email', $editor->email)
            ->call('request')
            ->assertNotified('Too many reset emails');

        Notification::assertSentToTimes($editor, ResetPasswordNotification::class, 3);
    });

    it('gives the same answer for an address that nobody has', function () {
        Notification::fake();

        Livewire::test(RequestReset::class)
            ->set('data.email', 'nobody@example.com')
            ->call('request')
            ->assertNotified(__(Password::RESET_LINK_SENT));

        Notification::assertNothingSent();
    });

    it('sends no link to a switched-off person, with the same answer', function () {
        Notification::fake();
        $person = User::factory()->editor()->switchedOff()->create();

        Livewire::test(RequestReset::class)
            ->set('data.email', $person->email)
            ->call('request')
            ->assertNotified(__(Password::RESET_LINK_SENT));

        Notification::assertNothingSent();
    });

    // These tests do not fake notifications: the email goes through the mailer the way it does for a person, with the
    // site's own queue setting (the database, which nothing runs on a shared host).
    it('sends the reset email after the page has answered, with no queue worker', function () {
        config(['queue.default' => 'database']);
        $editor = User::factory()->editor()->create();

        Livewire::test(RequestReset::class)
            ->set('data.email', $editor->email)
            ->call('request')
            ->assertNotified(__(Password::RESET_LINK_SENT));

        // Not in the way of the answer, and not waiting in a queue for a worker that is not there.
        expect(mailSent())->toHaveCount(0)
            ->and(DB::table('jobs')->count())->toBe(0);

        app(DeferredCallbackCollection::class)->invoke();

        $email = mailSent()->sole()->getOriginalMessage();
        expect($email->getTo()[0]->getAddress())->toBe($editor->email)
            ->and(resetLinkOf($email)['email'])->toBe($editor->email)
            ->and(resetLinkOf($email)['token'])->not->toBe('')
            ->and(DB::table('jobs')->count())->toBe(0);
    });

    it('sends no email at all for an address nobody has, and answers the same', function () {
        config(['queue.default' => 'database']);

        Livewire::test(RequestReset::class)
            ->set('data.email', 'nobody@example.com')
            ->call('request')
            ->assertNotified(__(Password::RESET_LINK_SENT));

        app(DeferredCallbackCollection::class)->invoke();

        expect(mailSent())->toHaveCount(0)->and(DB::table('jobs')->count())->toBe(0);
    });

    it('takes a person from the email to a new password: the link works once, and every session ends', function () {
        config(['queue.default' => 'database']);
        $editor = User::factory()->editor()->create();
        DB::table('sessions')->insert([
            ['id' => Str::random(40), 'user_id' => $editor->id, 'payload' => '', 'last_activity' => now()->getTimestamp()],
            ['id' => Str::random(40), 'user_id' => $editor->id, 'payload' => '', 'last_activity' => now()->getTimestamp()],
        ]);

        Livewire::test(RequestReset::class)->set('data.email', $editor->email)->call('request');
        app(DeferredCallbackCollection::class)->invoke();

        // What the link in the email opens: the page that sets the new password.
        $link = resetLinkOf(mailSent()->sole()->getOriginalMessage());
        $reset = fn (string $password) => Livewire::test(ResetPassword::class, $link)
            ->set('password', $password)
            ->set('passwordConfirmation', $password)
            ->call('resetPassword');

        $reset('a new long password')->assertHasNoErrors();

        expect(Hash::check('a new long password', (string) $editor->fresh()?->password))->toBeTrue()
            ->and(DB::table('sessions')->where('user_id', $editor->id)->count())->toBe(0);

        // The same link a second time changes nothing.
        $reset('somebody else, using the link again');

        expect(Hash::check('a new long password', (string) $editor->fresh()?->password))->toBeTrue()
            ->and(Hash::check('somebody else, using the link again', (string) $editor->fresh()?->password))->toBeFalse();
    });

    it('keeps the answer the same, and reports the failure, when the email cannot be sent', function () {
        config(['queue.default' => 'database', 'mail.default' => 'unreachable', 'mail.mailers.unreachable' => ['transport' => 'unreachable']]);
        Mail::extend('unreachable', fn () => new class extends AbstractTransport
        {
            protected function doSend(SentMessage $message): void
            {
                throw new RuntimeException('The mail server is not there.');
            }

            public function __toString(): string
            {
                return 'unreachable://';
            }
        });
        Exceptions::fake();
        $editor = User::factory()->editor()->create();

        Livewire::test(RequestReset::class)
            ->set('data.email', $editor->email)
            ->call('request')
            ->assertNotified(__(Password::RESET_LINK_SENT));

        app(DeferredCallbackCollection::class)->invoke();

        Exceptions::assertReported(fn (RuntimeException $e): bool => $e->getMessage() === 'The mail server is not there.');
    });

    it('makes links that work once, for 60 minutes', function () {
        $editor = User::factory()->editor()->create();
        $broker = Password::broker();

        $token = $broker->createToken($editor);
        $this->travel(59)->minutes();
        expect($broker->tokenExists($editor, $token))->toBeTrue();

        $this->travel(2)->minutes();
        expect($broker->tokenExists($editor, $token))->toBeFalse();

        $token = $broker->createToken($editor);
        $status = $broker->reset(
            ['email' => $editor->email, 'token' => $token, 'password' => 'a new long password', 'password_confirmation' => 'a new long password'],
            fn (User $user, string $password) => $user->forceFill(['password' => $password])->save(),
        );

        expect($status)->toBe(Password::PASSWORD_RESET)
            ->and($broker->tokenExists($editor, $token))->toBeFalse();
    });

    it('signs out everywhere when the password is reset', function () {
        $editor = User::factory()->editor()->create();
        $other = User::factory()->editor()->create();

        foreach ([$editor, $editor, $other] as $person) {
            DB::table('sessions')->insert([
                'id' => Str::random(40),
                'user_id' => $person->id,
                'payload' => '',
                'last_activity' => now()->getTimestamp(),
            ]);
        }

        $token = Password::broker()->createToken($editor);

        Livewire::test(ResetPassword::class, ['email' => $editor->email, 'token' => $token])
            ->set('password', 'a new long password')
            ->set('passwordConfirmation', 'a new long password')
            ->call('resetPassword')
            ->assertHasNoErrors();

        expect(DB::table('sessions')->where('user_id', $editor->id)->count())->toBe(0)
            ->and(DB::table('sessions')->where('user_id', $other->id)->count())->toBe(1);
    });
});

describe('sessions', function () {
    it('ends after 12 hours without use', function () {
        $editor = User::factory()->editor()->create();
        signedInFor($editor);

        $this->travel(11)->hours();
        $this->get('/admin')->assertOk();

        $this->travel(12)->hours();
        $this->travel(1)->minutes();
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->assertGuest();
    });

    it('ends 7 days after signing in, however much it is used', function () {
        $admin = User::factory()->admin()->withApp()->create();
        signedInFor($admin);

        foreach (range(1, 15) as $halfDay) {
            $this->travel(11)->hours();
            $this->get('/admin')->assertOk();
        }

        $this->travel(11)->hours();
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->assertGuest();
    });

    it('signs a switched-off person out at the next request', function () {
        $editor = User::factory()->editor()->create();
        signedInFor($editor);
        $this->get('/admin')->assertOk();

        $editor->forceFill(['switched_off_at' => now()])->save();

        $this->get('/admin')->assertRedirect('/admin/login');
        $this->assertGuest();
    });

    it('counts a new role at once', function () {
        $admin = User::factory()->admin()->withApp()->create();
        signedInFor($admin);
        $this->get('/admin/people')->assertOk();

        $admin->forceFill(['role' => 'editor'])->save();

        $this->get('/admin/people')->assertForbidden();
    });

    it('also checks Livewire\'s requests from the admin pages', function () {
        $persistent = Livewire::getPersistentMiddleware();

        expect($persistent)->toContain(EndStaleSessions::class)
            ->and($persistent)->toContain(Authenticate::class)
            ->and($persistent)->toContain(RequireFinishedCode::class);
    });

    it('answers our own JSON addresses with a refusal instead of a page', function () {
        Route::middleware(['web', 'admin'])->post('/admin/test-only/operations', fn () => ['ok' => true]);

        $this->postJson('/admin/test-only/operations')->assertUnauthorized();

        $admin = User::factory()->admin()->withApp()->create();
        $this->actingAs($admin);
        EndStaleSessions::start(app('session')->driver());
        $this->postJson('/admin/test-only/operations')->assertForbidden();
        $this->assertGuest();

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        EndStaleSessions::start(app('session')->driver());
        $this->postJson('/admin/test-only/operations')->assertForbidden();

        $editor = User::factory()->editor()->create();
        signedInFor($editor);
        $this->travel(13)->hours();
        $this->postJson('/admin/test-only/operations')->assertUnauthorized();
    });
});
