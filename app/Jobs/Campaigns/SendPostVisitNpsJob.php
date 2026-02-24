<?php

namespace App\Jobs\Campaigns;

use App\Enums\CampaignType;
use App\Models\CampaignEvent;
use App\Models\NpsSurvey;
use App\Models\Tenant;
use App\Models\Visit;
use App\Support\Tenancy\TenantContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendPostVisitNpsJob implements ShouldQueue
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

            Visit::query()
                ->whereNotNull('closed_at')
                ->where('closed_at', '<=', now()->subMinutes(30))
                ->each(function (Visit $visit): void {
                    $survey = NpsSurvey::query()->firstOrCreate(
                        [
                            'visit_id' => $visit->id,
                        ],
                        [
                            'customer_id' => $visit->customer_id,
                            'status' => 'sent',
                            'sent_at' => now(),
                        ]
                    );

                    CampaignEvent::query()->create([
                        'campaign_id' => null,
                        'customer_id' => $visit->customer_id,
                        'event_type' => CampaignType::PostVisitNps->value,
                        'occurred_at' => now(),
                        'payload' => ['nps_survey_id' => $survey->id],
                    ]);
                });
        }

        TenantContext::clear();
    }
}
