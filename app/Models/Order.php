<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'status',
        'total_amount',
        'notes',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'total_amount' => 'decimal:2',
    ];

    /**
     * Order status constants.
     */
    public const STATUS_PENDING = 'pending';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_CANCELLED = 'cancelled';

    /**
     * Get the user that owns the order.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the items for the order.
     */
    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Get the payments for the order.
     */
    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Check if the order has any payments.
     *
     * @return bool
     */
    public function hasPayments(): bool
    {
        return $this->payments()->exists();
    }

    /**
     * Check if the order can be deleted.
     *
     * @return bool
     */
    public function canBeDeleted(): bool
    {
        return !$this->hasPayments();
    }

    /**
     * Check if the order can accept payments.
     *
     * @return bool
     */
    public function canAcceptPayment(): bool
    {
        return $this->status === self::STATUS_CONFIRMED;
    }

    /**
     * Calculate and update the total amount based on order items.
     *
     * @return void
     */
    public function calculateTotal(): void
    {
        $this->total_amount = $this->items()->sum('subtotal');
        $this->save();
    }
}

