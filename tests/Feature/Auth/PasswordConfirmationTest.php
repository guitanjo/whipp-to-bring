<?php

use App\Models\User;

test('password confirmation route is unavailable', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/user/confirm-password')->assertNotFound();
});
