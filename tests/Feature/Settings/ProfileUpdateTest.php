<?php

use App\Models\User;
use Livewire\Livewire;

test('profile page is displayed', function () {
    $this->actingAs($user = User::factory()->create());

    $this->get(route('profile.edit'))->assertOk();
});

test('profile name can be updated without changing its login email', function () {
    $user = User::factory()->create();
    $originalEmail = $user->email;

    $this->actingAs($user);

    $response = Livewire::test('pages::settings.profile')
        ->set('name', 'Test User')
        ->set('email', 'test@example.com')
        ->call('updateProfileInformation');

    $response->assertHasNoErrors();

    $user->refresh();

    expect($user->name)->toEqual('Test User');
    expect($user->email)->toEqual($originalEmail);
    expect($user->email_verified_at)->not->toBeNull();
});

test('account email cannot be changed through profile settings', function () {
    $user = User::factory()->create();
    $originalEmail = $user->email;

    $this->actingAs($user);

    Livewire::test('pages::settings.profile')
        ->set('name', 'Test User')
        ->set('email', 'Test@Example.com')
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    expect($user->refresh()->email)->toEqual($originalEmail);
});

test('email remains the original unique identifier even when another address is submitted', function () {
    User::factory()->create(['email' => 'taken@example.com']);
    $user = User::factory()->create();
    $originalEmail = $user->email;
    $this->actingAs($user);

    Livewire::test('pages::settings.profile')
        ->set('name', 'Test User')
        ->set('email', 'Taken@Example.com')
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    expect($user->refresh()->email)->toEqual($originalEmail);
});

test('email verification status remains set when profile information changes', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Livewire::test('pages::settings.profile')
        ->set('name', 'Test User')
        ->set('email', $user->email)
        ->call('updateProfileInformation');

    $response->assertHasNoErrors();

    expect($user->refresh()->email_verified_at)->not->toBeNull();
});

test('user can delete their account by confirming its email address', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Livewire::test('pages::settings.delete-user-modal')
        ->set('emailConfirmation', $user->email)
        ->call('deleteUser');

    $response
        ->assertHasNoErrors()
        ->assertRedirect('/');

    expect($user->fresh())->toBeNull();
    expect(auth()->check())->toBeFalse();
});

test('account deletion requires the correct email confirmation', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Livewire::test('pages::settings.delete-user-modal')
        ->set('emailConfirmation', 'wrong@example.com')
        ->call('deleteUser');

    $response->assertHasErrors(['emailConfirmation']);

    expect($user->fresh())->not->toBeNull();
});
