<?php

namespace App\Services;

use App\Models\Wallet;
use App\Models\User;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;
use Exception;

class WalletService
{
    /**
     * Get or create wallet for user.
     */
    public function getOrCreateWallet(User $user): Wallet
    {
        return Wallet::firstOrCreate(
            ['user_id' => $user->id],
            ['main_balance' => 0, 'reward_balance' => 0]
        );
    }

    /**
     * Get wallet balance.
     */
    public function getBalance(User $user, string $type = 'main'): float
    {
        $wallet = $this->getOrCreateWallet($user);
        
        if ($type === 'main') {
            return (float) $wallet->main_balance;
        } elseif ($type === 'reward') {
            return (float) $wallet->reward_balance;
        }
        
        return 0;
    }

    /**
     * Add money to wallet (Credit).
     * 
     * @throws Exception
     */
    public function addMoney(User $user, float $amount, string $type = 'main', string $description = null, string $referenceId = null): Transaction
    {
        if ($amount <= 0) {
            throw new Exception('Amount must be greater than 0');
        }

        $transaction = null;

        DB::transaction(function () use ($user, $amount, $type, $description, $referenceId, &$transaction) {
            $wallet = $this->getOrCreateWallet($user);

            // Lock the wallet row to prevent race conditions
            $wallet = Wallet::lockForUpdate()->find($wallet->id);

            $balanceBefore = $type === 'main' ? $wallet->main_balance : $wallet->reward_balance;

            // Update wallet balance
            if ($type === 'main') {
                $wallet->main_balance += $amount;
            } else {
                $wallet->reward_balance += $amount;
            }

            $wallet->save();

            $balanceAfter = $type === 'main' ? $wallet->main_balance : $wallet->reward_balance;

            // Record transaction
            $transaction = Transaction::create([
                'user_id' => $user->id,
                'type' => 'credit',
                'balance_type' => $type,
                'amount' => $amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'description' => $description,
                'reference_id' => $referenceId,
            ]);
        });

        return $transaction;
    }

    /**
     * Deduct money from wallet (Debit).
     * 
     * @throws Exception
     */
    public function deductMoney(User $user, float $amount, string $type = 'main', string $description = null, string $referenceId = null): Transaction
    {
        if ($amount <= 0) {
            throw new Exception('Amount must be greater than 0');
        }

        $transaction = null;

        DB::transaction(function () use ($user, $amount, $type, $description, $referenceId, &$transaction) {
            $wallet = $this->getOrCreateWallet($user);

            // Lock the wallet row to prevent race conditions
            $wallet = Wallet::lockForUpdate()->find($wallet->id);

            $currentBalance = $type === 'main' ? $wallet->main_balance : $wallet->reward_balance;

            // Check if sufficient balance exists
            if ($currentBalance < $amount) {
                throw new Exception('Insufficient balance. Available: ' . $currentBalance . ', Required: ' . $amount);
            }

            // Update wallet balance
            if ($type === 'main') {
                $wallet->main_balance -= $amount;
            } else {
                $wallet->reward_balance -= $amount;
            }

            $wallet->save();

            $balanceAfter = $type === 'main' ? $wallet->main_balance : $wallet->reward_balance;

            // Record transaction
            $transaction = Transaction::create([
                'user_id' => $user->id,
                'type' => 'debit',
                'balance_type' => $type,
                'amount' => $amount,
                'balance_before' => $currentBalance,
                'balance_after' => $balanceAfter,
                'description' => $description,
                'reference_id' => $referenceId,
            ]);
        });

        return $transaction;
    }

    /**
     * Get total wallet balance.
     */
    public function getTotalBalance(User $user): float
    {
        $wallet = $this->getOrCreateWallet($user);
        return (float) ($wallet->main_balance + $wallet->reward_balance);
    }
}
