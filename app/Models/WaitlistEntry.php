<?php

namespace App\Models;

use App\Enums\WaitlistStatus;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WaitlistEntry extends Model
{
    use HasFactory;
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'customer_id',
        'party_size',
        'status',
        'notes',
    ];

    protected $casts = [
        'status' => WaitlistStatus::class,
    ];
}
