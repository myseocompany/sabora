<?php

namespace App\Models;

use App\Enums\ReservationStatus;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Reservation extends Model
{
    use HasFactory;
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'customer_id',
        'table_id',
        'party_size',
        'reserved_for',
        'status',
        'notes',
    ];

    protected $casts = [
        'reserved_for' => 'datetime',
        'status' => ReservationStatus::class,
    ];
}
