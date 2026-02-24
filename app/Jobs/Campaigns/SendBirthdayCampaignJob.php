<?php

namespace App\Jobs\Campaigns;

use App\Enums\CampaignType;
use App\Models\CampaignEvent;
use App\Models\Customer;
use App\Models\Tenant;
use App\Support\Tenancy\TenantContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendBirthdayCampaignJob implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly ?int $tenantId = null)
    {
    }

    public function handle(): void
    {
        $tenantIds = $this->tenantId ? collect([$this->tenantId]) : Tenant::query()->pluck('id');

        foreach ($tenantIds as $tenantId) {
            TenantContext::setTenantId((int) $tenantId);

            $today = now()->format('m-d');

            Customer::query()
                ->whereRaw('strftime("%m-%d", birthday) = ?', [$today])
                ->whereNotNull('whatsapp')
                ->each(function (Customer $customer): void {
                    CampaignEvent::query()->create([
                        'campaign_id' => null,
                        'customer_id' => $customer->id,
                        'event_type' => CampaignType::Birthday->value,
                        'occurred_at' => now(),
                        'payload' => ['message' => 'Feliz cumpleanos'],
                    ]);
                });
        }

        TenantContext::clear();
    }
}
