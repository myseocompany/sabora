<?php

namespace App\Models;

use App\Enums\MessageDirection;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    use HasFactory;
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'conversation_id',
        'direction',
        'content',
        'sent_at',
    ];

    protected $casts = [
        'direction' => MessageDirection::class,
        'sent_at' => 'datetime',
    ];
}
