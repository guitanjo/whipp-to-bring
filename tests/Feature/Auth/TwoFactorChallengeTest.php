<?php

test('two-factor challenge route is unavailable for email-only sign-in', function () {
    $this->get('/two-factor-challenge')->assertNotFound();
});
