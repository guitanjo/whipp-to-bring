<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class EmailOtpService
{
    public function issue(string $email): string
    {
        $code = (string) random_int(100000, 999999);

        Cache::put($this->cacheKey($email), Hash::make($code), now()->addMinutes(10));

        return $code;
    }

    public function consume(string $email, string $code): bool
    {
        return Cache::lock($this->cacheKey($email).':lock', 5)->block(2, function () use ($email, $code): bool {
            $hashedCode = Cache::get($this->cacheKey($email));

            if (! is_string($hashedCode) || ! Hash::check($code, $hashedCode)) {
                return false;
            }

            Cache::forget($this->cacheKey($email));

            return true;
        });
    }

    private function cacheKey(string $email): string
    {
        return 'email_otp_'.hash('sha256', mb_strtolower($email));
    }
}
