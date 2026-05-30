<?php

namespace App\Services;

use App\Models\User;
use App\Models\Transaction;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use Exception;
use Illuminate\Support\Str;

class TransferService
{
    protected WalletService $walletService;

    public function __construct(WalletService $walletService)
    {
        $this->walletService = $walletService;
    }

    /**
     * Transfer money from one user to another.
     * Uses database transactions and row locking to prevent double spending.
     * 
     * @throws Exception
     */
    public function transfer(
        User $sender,
        User $recipient,
        float $amount,
        string $description = null
    ): array {
        if ($amount <= 0) {
            throw new Exception('Transfer amount must be greater than 0');
        }

        if ($sender->id === $recipient->id) {
            throw new Exception('Cannot transfer to yourself');
        }

        $referenceId = 'TRANSFER_' . Str::random(32);
        $senderTransaction = null;
        $recipientTransaction = null;

        DB::transaction(function () use (
            $sender,
            $recipient,
            $amount,
            $description,
            $referenceId,
            &$senderTransaction,
            &$recipientTransaction
        ) {
            // Lock both wallets in a consistent order (by user_id) to prevent deadlocks
            $userIds = [$sender->id, $recipient->id];
            sort($userIds);

            $wallets = Wallet::lockForUpdate()
                ->whereIn('user_id', $userIds)
                ->orderBy('user_id')
                ->get();

            if ($wallets->count() !== 2) {
                // Create missing wallets
                foreach ($userIds as $userId) {
                    $this->walletService->getOrCreateWallet(User::find($userId));
                }

                // Lock again
                $wallets = Wallet::lockForUpdate()
                    ->whereIn('user_id', $userIds)
                    ->orderBy('user_id')
                    ->get();
            }

            // Get sender and recipient wallets
            $senderWallet = $wallets->where('user_id', $sender->id)->first();
            $recipientWallet = $wallets->where('user_id', $recipient->id)->first();

            // Check sender has sufficient balance
            if ($senderWallet->main_balance < $amount) {
                throw new Exception('Insufficient balance for transfer. Available: ' . $senderWallet->main_balance . ', Required: ' . $amount);
            }

            // Deduct from sender
            $senderBalanceBefore = $senderWallet->main_balance;
            $senderWallet->main_balance -= $amount;
            $senderWallet->save();

            // Add to recipient
            $recipientBalanceBefore = $recipientWallet->main_balance;
            $recipientWallet->main_balance += $amount;
            $recipientWallet->save();

            // Record sender transaction
            $senderTransaction = Transaction::create([
                'user_id' => $sender->id,
                'type' => 'transfer',
                'balance_type' => 'main',
                'amount' => $amount,
                'balance_before' => $senderBalanceBefore,
                'balance_after' => $senderWallet->main_balance,
                'description' => $description ?? "Transfer to {$recipient->name}",
                'related_user_id' => $recipient->id,
                'reference_id' => $referenceId,
            ]);

            // Record recipient transaction
            $recipientTransaction = Transaction::create([
                'user_id' => $recipient->id,
                'type' => 'transfer',
                'balance_type' => 'main',
                'amount' => $amount,
                'balance_before' => $recipientBalanceBefore,
                'balance_after' => $recipientWallet->main_balance,
                'description' => "Received transfer from {$sender->name}",
                'related_user_id' => $sender->id,
                'related_transaction_id' => $senderTransaction->id,
                'reference_id' => $referenceId,
            ]);

            // Link transactions together
            $senderTransaction->update(['related_transaction_id' => $recipientTransaction->id]);
        });

        return [
            'success' => true,
            'reference_id' => $referenceId,
            'sender_transaction_id' => $senderTransaction->id,
            'recipient_transaction_id' => $recipientTransaction->id,
            'amount' => $amount,
            'message' => 'Transfer successful',
        ];
    }

    /**
     * Refund a failed transfer.
     * 
     * @throws Exception
     */
    public function refundTransfer(Transaction $originalTransaction): Transaction
    {
        if ($originalTransaction->type !== 'transfer') {
            throw new Exception('Only transfer transactions can be refunded');
        }

        // Check if refund already exists
        $existingRefund = Transaction::where('related_transaction_id', $originalTransaction->id)
            ->where('type', 'refund')
            ->first();

        if ($existingRefund) {
            throw new Exception('Refund already processed for this transaction');
        }

        $refundTransaction = null;

        DB::transaction(function () use ($originalTransaction, &$refundTransaction) {
            $sender = $originalTransaction->user;
            $senderWallet = Wallet::lockForUpdate()->where('user_id', $sender->id)->first();

            if (!$senderWallet) {
                throw new Exception('Sender wallet not found');
            }

            $balanceBefore = $senderWallet->main_balance;
            $senderWallet->main_balance += $originalTransaction->amount;
            $senderWallet->save();

            $refundTransaction = Transaction::create([
                'user_id' => $sender->id,
                'type' => 'refund',
                'balance_type' => 'main',
                'amount' => $originalTransaction->amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $senderWallet->main_balance,
                'description' => 'Refund for failed transfer',
                'related_user_id' => $originalTransaction->related_user_id,
                'related_transaction_id' => $originalTransaction->id,
                'reference_id' => 'REFUND_' . $originalTransaction->reference_id,
            ]);
        });

        return $refundTransaction;
    }
}
