<?php

namespace Whilesmart\Verifications\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Whilesmart\Verifications\Models\Verification;

class VerificationSubmitted
{
    use Dispatchable, SerializesModels;

    public function __construct(public Verification $verification) {}
}
