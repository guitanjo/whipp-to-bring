<?php

test('registration link redirects to passwordless email sign-in', function () {
    $this->get(route('register'))->assertRedirect('/login');
});

test('password-based registration cannot create a user', function () {
    $this->post('/register', [
        'name' => 'John Doe',
        'email' => 'test@example.com',
        'password' => 'password',
    ])->assertRedirect('/login');

    $this->assertGuest();
    $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
});
