<?php

use App\Mail\LoginOtpMail;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

test('login screen can be rendered', function () {
    $response = $this->get(route('login'));

    $response->assertOk()->assertDontSee('Password')->assertSee('one-time sign-in code');
});

test('existing users can authenticate using an emailed one-time code', function () {
    Mail::fake();
    $user = User::factory()->create(['email' => 'existing@example.com']);

    $this->post(route('login.store'), ['email' => $user->email])
        ->assertRedirect(route('login.verify', ['email' => $user->email]));

    $code = null;
    Mail::assertSent(LoginOtpMail::class, function (LoginOtpMail $mail) use (&$code, $user): bool {
        $code = $mail->code;

        return $mail->hasTo($user->email);
    });

    $response = $this->post(route('login.verify.store'), [
        'email' => $user->email,
        'code' => $code,
    ]);

    $response->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
});

test('users cannot authenticate without a valid one-time code', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.verify.store'), [
        'email' => $user->email,
        'code' => '000000',
    ]);

    $response->assertSessionHasErrors('code');

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $response->assertRedirect(route('home'));

    $this->assertGuest();
});
