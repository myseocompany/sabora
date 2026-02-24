<?php

namespace App\Models;

use App\Enums\TableStatus;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DiningTable extends Model
{
    use HasFactory;
    use SoftDeletes;
    use BelongsToTenant;

    protected $table = 'tables';

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'name',
        'capacity',
        'status',
        'occupied_since',
    ];

    protected $casts = [
        'status' => TableStatus::class,
        'occupied_since' => 'datetime',
    ];
}
