<?php

namespace App\Jobs\Campaigns;

use App\Enums\CampaignType;
use App\Models\CampaignEvent;
use App\Models\Customer;
use App\Models\Tenant;
use App\Support\Tenancy\TenantContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendReactivationCampaignJob implements ShouldQueue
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

            $threshold = now()->subDays((int) config('sabora.reactivation_days'));

            Customer::query()
                ->whereNotNull('whatsapp')
                ->where(function ($query) use ($threshold): void {
                    $query->whereNull('last_visit_at')->orWhere('last_visit_at', '<=', $threshold);
                })
                ->each(function (Customer $customer): void {
                    CampaignEvent::query()->create([
                        'campaign_id' => null,
                        'customer_id' => $customer->id,
                        'event_type' => CampaignType::Reactivation->value,
                        'occurred_at' => now(),
                        'payload' => ['message' => 'Te extranan en Sabora'],
                    ]);
                });
        }

        TenantContext::clear();
    }
}
