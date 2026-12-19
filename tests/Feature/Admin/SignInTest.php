<?php

use App\Auth\AdminAppAuthentication;
use App\Auth\CodeStep;
use App\Filament\Auth\SignIn;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;

/*
| Sign-in at /admin (docs/decisions.md, "Sign-in and people"): admins need a code from an authenticator app as well as the
| password, editors the password only, and an admin gets nothing until this session has entered a code.
*/

const APP_SECRET = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';

beforeEach(function () {
    Filament::setCurrentPanel('admin');
});

function currentCode(string $secret = APP_SECRET): string
{
    return app(Google2FA::class)->getCurrentOtp($secret);
}

function wrongCode(string $secret = APP_SECRET): string
{
    return currentCode($secret) === '123456' ? '654321' : '123456';
}

it('signs an editor in with the password alone', function () {
    $editor = User::factory()->editor()->create(['password' => 'a long password']);

    Livewire::test(SignIn::class)
        ->set('data.email', $editor->email)
        ->set('data.password', 'a long password')
        ->call('authenticate')
        ->assertHasNoErrors()
        ->assertRedirect();

    expect(auth()->user()?->is($editor))->toBeTrue();
});

it('has no "Remember me", so the session limits hold', function () {
    Livewire::test(SignIn::class)
        ->assertSee('Password')
        ->assertDontSee('Remember me');
});

it('asks an admin with an app for a code, and marks the session once the code is right', function () {
    $admin = User::factory()->admin()->withApp()->create(['password' => 'a long password']);

    $page = Livewire::test(SignIn::class)
        ->set('data.email', $admin->email)
        ->set('data.password', 'a long password')
        ->call('authenticate')
        ->assertNoRedirect();

    expect(auth()->check())->toBeFalse();

    $page->set('data.multiFactor.app.code', wrongCode())
        ->call('authenticate')
        ->assertHasErrors()
        ->assertNoRedirect();

    expect(auth()->check())->toBeFalse();

    $page->set('data.multiFactor.app.code', currentCode())
        ->call('authenticate')
        ->assertHasNoErrors()
        ->assertRedirect();

    expect(auth()->user()?->is($admin))->toBeTrue()
        ->and(CodeStep::isFinished(app('session')->driver(), $admin))->toBeTrue();
});

it('signs an admin without an app in with the password, then sends them to set one up', function () {
    $admin = User::factory()->admin()->create(['password' => 'a long password']);

    Livewire::test(SignIn::class)
        ->set('data.email', $admin->email)
        ->set('data.password', 'a long password')
        ->call('authenticate')
        ->assertHasNoErrors()
        ->assertRedirect();

    expect(CodeStep::isFinished(app('session')->driver(), $admin))->toBeFalse();

    $this->get('/admin')->assertRedirect('/admin/multi-factor-authentication/set-up');
    $this->get('/admin/people')->assertRedirect('/admin/multi-factor-authentication/set-up');
});

it('refuses a wrong password and a switched-off person', function () {
    $editor = User::factory()->editor()->create(['password' => 'a long password']);
    $switchedOff = User::factory()->editor()->switchedOff()->create(['password' => 'a long password']);

    Livewire::test(SignIn::class)
        ->set('data.email', $editor->email)
        ->set('data.password', 'not the password')
        ->call('authenticate')
        ->assertHasErrors('data.email');

    Livewire::test(SignIn::class)
        ->set('data.email', $switchedOff->email)
        ->set('data.password', 'a long password')
        ->call('authenticate')
        ->assertHasErrors('data.email');

    expect(auth()->check())->toBeFalse();
});

it('signs out an admin whose session has not entered a code', function () {
    $admin = User::factory()->admin()->withApp()->create();

    $this->actingAs($admin)->get('/admin')->assertRedirect('/admin/login');

    expect(auth()->check())->toBeFalse();
});

it('lets an admin with a finished code in', function () {
    $admin = User::factory()->admin()->withApp()->create();
    $this->actingAs($admin);
    CodeStep::passed(app('session')->driver(), $admin);

    $this->get('/admin')->assertOk();
    $this->get('/admin/people')->assertOk()->assertSee($admin->email);
});

it('no longer counts a code entered for an app that has since been set up again', function () {
    $admin = User::factory()->admin()->withApp()->create();
    $this->actingAs($admin);
    CodeStep::passed(app('session')->driver(), $admin);

    $admin->saveAppAuthenticationSecret('KRSXG5CTMVRXEZLUKRSXG5CTMVRXEZLU');

    $this->get('/admin')->assertRedirect('/admin/login');
    expect(auth()->check())->toBeFalse();
});

it('keeps editors out of People and away from the app set-up', function () {
    $editor = User::factory()->editor()->create();

    $this->actingAs($editor)->get('/admin')->assertOk();
    $this->get('/admin/people')->assertForbidden();
    $this->get('/admin/multi-factor-authentication/set-up')->assertRedirect('/admin');
});

it('sends people who are signed out to sign in', function () {
    $this->get('/admin')->assertRedirect('/admin/login');
    $this->get('/admin/people')->assertRedirect('/admin/login');
    $this->get('/admin/multi-factor-authentication/set-up')->assertRedirect('/admin/login');
});

it('offers only "Set up": an admin cannot turn their own app off', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    $actions = AdminAppAuthentication::make()->getActions();

    expect($actions)->toHaveCount(1)
        ->and($actions[0]->getName())->toBe('setUpAppAuthentication');
});

it('draws the QR code for the set-up without any outside service', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    $qr = AdminAppAuthentication::make()->generateQrCodeDataUri(APP_SECRET);

    expect($qr)->toStartWith('data:image/');
});

it('marks the session when people set up their own app, never when somebody else\'s is set', function () {
    $admin = User::factory()->admin()->create();
    $other = User::factory()->admin()->create();
    $this->actingAs($admin);
    $session = app('session')->driver();

    AdminAppAuthentication::make()->saveSecret($other, APP_SECRET);
    expect(CodeStep::isFinished($session, $admin))->toBeFalse();

    AdminAppAuthentication::make()->saveSecret($admin, APP_SECRET);
    expect(CodeStep::isFinished($session, $admin->refresh()))->toBeTrue();
});
