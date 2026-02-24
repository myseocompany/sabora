<?php

namespace App\Models;

use App\Enums\CampaignType;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Campaign extends Model
{
    use HasFactory;
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'name',
        'type',
        'status',
    ];

    protected $casts = [
        'type' => CampaignType::class,
    ];
}
