<?php

namespace App\Enums;

enum WifiRequestStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Successful = 'successful';
    case Failed = 'failed';
    case TimedOut = 'timed_out';
    case Cancelled = 'cancelled';

    /**
     * Determine whether the request has not reached a terminal state.
     */
    public function isActive(): bool
    {
        return match ($this) {
            self::Pending, self::Processing => true,
            self::Successful, self::Failed, self::TimedOut, self::Cancelled => false,
        };
    }
}
