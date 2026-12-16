<?php

use App\Models\User;

test('password and passkey security pages are not exposed', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/settings/security')->assertNotFound();
    $this->get('/.well-known/passkey-endpoints')->assertNotFound();
});
