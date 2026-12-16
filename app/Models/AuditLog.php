<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'user_id',
        'action',
        'subject_type',
        'subject_id',
        'ip',
        'user_agent',
        'payload',
        'before',
        'after',
        'created_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'before' => 'array',
        'after' => 'array',
        'created_at' => 'datetime',
    ];
}
