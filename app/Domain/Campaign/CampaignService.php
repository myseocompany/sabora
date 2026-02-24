<?php

namespace App\Domain\Campaign;

use App\Enums\CampaignType;
use App\Jobs\Campaigns\SendBirthdayCampaignJob;
use App\Jobs\Campaigns\SendPostVisitNpsJob;
use App\Jobs\Campaigns\SendReactivationCampaignJob;
use App\Models\Campaign;

class CampaignService
{
    public function create(array $attributes): Campaign
    {
        return Campaign::query()->create($attributes);
    }

    public function dispatchMvpAutomations(?int $tenantId = null): void
    {
        SendBirthdayCampaignJob::dispatch($tenantId);
        SendReactivationCampaignJob::dispatch($tenantId);
        SendPostVisitNpsJob::dispatch($tenantId);
    }

    public function automationTypes(): array
    {
        return array_map(fn (CampaignType $type) => $type->value, CampaignType::cases());
    }
}
