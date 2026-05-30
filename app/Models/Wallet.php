<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Wallet extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'main_balance',
        'reward_balance',
    ];

    protected $casts = [
        'main_balance' => 'decimal:2',
        'reward_balance' => 'decimal:2',
    ];

    /**
     * Get the user that owns the wallet.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the total balance (main + reward).
     */
    public function getTotalBalance()
    {
        return $this->main_balance + $this->reward_balance;
    }

    /**
     * Check if wallet has sufficient balance.
     */
    public function hasSufficientBalance(float $amount, string $type = 'main'): bool
    {
        if ($type === 'main') {
            return $this->main_balance >= $amount;
        } elseif ($type === 'reward') {
            return $this->reward_balance >= $amount;
        }
        return false;
    }
}
