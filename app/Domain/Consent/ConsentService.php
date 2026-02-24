<?php

namespace App\Domain\Consent;

use App\Models\Consent;

class ConsentService
{
    public function grant(int $customerId, string $channel, string $purpose): Consent
    {
        return Consent::query()->updateOrCreate(
            [
                'customer_id' => $customerId,
                'channel' => $channel,
                'purpose' => $purpose,
            ],
            [
                'granted_at' => now(),
                'revoked_at' => null,
            ]
        );
    }

    public function revoke(Consent $consent): Consent
    {
        $consent->update([
            'revoked_at' => now(),
        ]);

        return $consent->refresh();
    }
}
