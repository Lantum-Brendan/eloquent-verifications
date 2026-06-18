<?php

namespace Whilesmart\Verifications\Enums;

enum VerificationStatus: string
{
    case Unverified = 'unverified';
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function isTerminal(): bool
    {
        return $this === self::Approved || $this === self::Rejected;
    }
}
