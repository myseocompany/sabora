<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Conversation extends Model
{
    use HasFactory;
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'customer_id',
        'first_incoming_at',
        'first_outgoing_at',
    ];

    protected $casts = [
        'first_incoming_at' => 'datetime',
        'first_outgoing_at' => 'datetime',
    ];
}
