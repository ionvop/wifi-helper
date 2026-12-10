<?php

namespace App\Enums;

enum AccountStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
    case Inactive = 'inactive';

    /**
     * Determine whether the account may submit Wi-Fi change requests.
     */
    public function isEligibleForWifiChanges(): bool
    {
        return $this === self::Active;
    }
}
