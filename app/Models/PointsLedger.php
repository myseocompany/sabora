<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PointsLedger extends Model
{
    use HasFactory;
    use BelongsToTenant;

    protected $table = 'points_ledger';

    protected $fillable = [
        'tenant_id',
        'loyalty_account_id',
        'points',
        'reason',
        'related_id',
    ];
}
