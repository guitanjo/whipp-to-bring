<?php

use App\Mail\LoginOtpMail;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

test('creates and authenticates a user only after verifying an emailed one-time code', function () {
    Mail::fake();
    $email = 'New.User@example.com';

    $this->post(route('login.store'), ['email' => $email])
        ->assertRedirect(route('login.verify', ['email' => 'new.user@example.com']));

    $this->assertDatabaseMissing('users', ['email' => 'new.user@example.com']);

    $code = null;
    Mail::assertSent(LoginOtpMail::class, function (LoginOtpMail $mail) use (&$code): bool {
        $code = $mail->code;

        return $mail->hasTo('new.user@example.com');
    });

    expect($code)->toMatch('/^\d{6}$/');

    $this->post(route('login.verify.store'), [
        'email' => 'new.user@example.com',
        'code' => $code,
    ])->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();

    $user = User::query()->where('email', 'new.user@example.com')->firstOrFail();
    expect($user->email_verified_at)->not->toBeNull();

    $this->post(route('logout'));
    $this->post(route('login.verify.store'), [
        'email' => 'new.user@example.com',
        'code' => $code,
    ])->assertSessionHasErrors('code');

    $this->assertGuest();
});

test('rejects invalid codes without creating an account', function () {
    Mail::fake();

    $this->post(route('login.store'), ['email' => 'invalid@example.com']);
    $this->post(route('login.verify.store'), [
        'email' => 'invalid@example.com',
        'code' => '000000',
    ])->assertSessionHasErrors('code');

    $this->assertDatabaseMissing('users', ['email' => 'invalid@example.com']);
    $this->assertGuest();
});

test('rejects an expired one-time code', function () {
    Mail::fake();
    $this->post(route('login.store'), ['email' => 'expired@example.com']);

    $code = null;
    Mail::assertSent(LoginOtpMail::class, function (LoginOtpMail $mail) use (&$code): bool {
        $code = $mail->code;

        return true;
    });

    $this->travel(11)->minutes();

    $this->post(route('login.verify.store'), [
        'email' => 'expired@example.com',
        'code' => $code,
    ])->assertSessionHasErrors('code');

    $this->assertGuest();
});

test('does not expose password login or reset routes', function () {
    $this->get(route('login'))->assertOk()->assertDontSee('Password');
    $this->get('/forgot-password')->assertNotFound();
    $this->get('/user/confirm-password')->assertNotFound();
});
