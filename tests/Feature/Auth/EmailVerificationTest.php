<?php

test('signed verification routes are unavailable because login codes verify email addresses', function () {
    $this->get('/email/verify')->assertNotFound();
    $this->get('/email/verify/1/invalid-hash')->assertNotFound();
    $this->post('/email/verification-notification')->assertNotFound();
});
