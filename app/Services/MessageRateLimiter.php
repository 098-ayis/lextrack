<?php

namespace App\Services;

use Illuminate\Support\Facades\RateLimiter;

class MessageRateLimiter
{
    public const MAX_ATTEMPTS_PER_MINUTE = 20;

    private const DECAY_SECONDS = 60;

    /**
     * Consume one send attempt and return the retry delay when it is blocked.
     */
    public function consume(int $userId): ?int
    {
        $key = $this->key($userId);
        $attempts = RateLimiter::increment($key, self::DECAY_SECONDS);

        if ($attempts <= self::MAX_ATTEMPTS_PER_MINUTE) {
            return null;
        }

        return max(1, RateLimiter::availableIn($key));
    }

    private function key(int $userId): string
    {
        return 'message-send:user:'.$userId;
    }
}
