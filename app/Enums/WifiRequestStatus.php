<?php

namespace App\Enums;

enum WifiRequestStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Successful = 'successful';
    case Failed = 'failed';
    case TimedOut = 'timed_out';

    /**
     * Determine whether the request has not reached a terminal state.
     */
    public function isActive(): bool
    {
        return match ($this) {
            self::Pending, self::Processing => true,
            self::Successful, self::Failed, self::TimedOut => false,
        };
    }

    /**
     * Get the internal label for the status.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Processing => 'Processing',
            self::Successful => 'Successful',
            self::Failed => 'Failed',
            self::TimedOut => 'Timed out',
        };
    }

    /**
     * Get the plain-language label shown to customers.
     */
    public function customerLabel(): string
    {
        return match ($this) {
            self::Pending => 'Waiting to start',
            self::Processing => 'Updating',
            self::Successful => 'Done',
            self::Failed => "Didn't work",
            self::TimedOut => 'Took too long',
        };
    }

    /**
     * Get a short plain-language explanation of the status.
     */
    public function customerDescription(): string
    {
        return match ($this) {
            self::Pending => 'We received your request. We are waiting for your router to become available, then we will start updating your Wi-Fi.',
            self::Processing => 'We are updating your Wi-Fi now. This usually takes less than a minute.',
            self::Successful => 'Your Wi-Fi has been updated.',
            self::Failed => 'We could not update your Wi-Fi. Please try again or contact your internet provider.',
            self::TimedOut => 'This is taking longer than expected. Please try again or contact your internet provider.',
        };
    }
}
