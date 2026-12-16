<?php

namespace App\Models;

use App\Enums\DeliveryStatus;
use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentStatus;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use BelongsToTenant;
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'table_id',
        'type',
        'customer_name',
        'customer_phone',
        'delivery_address',
        'delivery_notes',
        'delivery_fee',
        'delivery_status',
        'payment_status',
        'customer_id',
        'visit_id',
        'status',
        'active_table_key',
        'total',
        'opened_at',
        'closed_at',
    ];

    protected $casts = [
        'status' => OrderStatus::class,
        'type' => OrderType::class,
        'delivery_status' => DeliveryStatus::class,
        'payment_status' => PaymentStatus::class,
        'delivery_fee' => 'decimal:2',
        'opened_at' => 'datetime',
        'closed_at' => 'datetime',
        'total' => 'decimal:2',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function table(): BelongsTo
    {
        return $this->belongsTo(DiningTable::class, 'table_id');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(KitchenTicket::class);
    }

    /** Pedidos vigentes: abiertos, o pagados con entrega pendiente (domicilio/para llevar). */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where(function (Builder $q): void {
            $q->whereNot('status', OrderStatus::Closed->value)
                ->orWhereIn('delivery_status', array_map(fn (DeliveryStatus $s) => $s->value, DeliveryStatus::open()));
        });
    }

    public function label(): string
    {
        $type = $this->type ?? OrderType::Table;

        return match ($type) {
            OrderType::Table => $this->table?->name ?? 'Mesa',
            default => $type->label().($this->customer_name ? ' · '.$this->customer_name : ''),
        };
    }
}
