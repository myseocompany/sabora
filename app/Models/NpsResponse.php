<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NpsResponse extends Model
{
    use HasFactory;
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'nps_survey_id',
        'score',
        'comment',
        'response_at',
    ];

    protected $casts = [
        'response_at' => 'datetime',
    ];
}
