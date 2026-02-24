<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SegmentMember extends Model
{
    use HasFactory;
    use BelongsToTenant;

    public $timestamps = false;

    protected $fillable = [
        'tenant_id',
        'segment_id',
        'customer_id',
        'score',
    ];

    protected $casts = [
        'score' => 'decimal:2',
    ];
}
