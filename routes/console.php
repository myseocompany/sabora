<?php

use App\Jobs\Campaigns\SendBirthdayCampaignJob;
use App\Jobs\Campaigns\SendPostVisitNpsJob;
use App\Jobs\Campaigns\SendReactivationCampaignJob;
use Illuminate\Support\Facades\Schedule;

Schedule::job(new SendBirthdayCampaignJob)->dailyAt('08:00');
Schedule::job(new SendReactivationCampaignJob)->dailyAt('09:00');
Schedule::job(new SendPostVisitNpsJob)->hourly();
