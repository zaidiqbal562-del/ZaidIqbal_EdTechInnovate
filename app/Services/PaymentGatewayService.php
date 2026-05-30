<?php

namespace App\Services;

use App\Models\PaymentRequest;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Exception;

class PaymentGatewayService
{
    protected WalletService $walletService;

    public function __construct(WalletService $walletService)
    {
        $this->walletService = $walletService;
    }

    /**
     * Create a payment request.
     */
    public function createPaymentRequest(User $user, float $amount): PaymentRequest
    {
        if ($amount <= 0) {
            throw new Exception('Amount must be greater than 0');
        }

        return PaymentRequest::create([
            'user_id' => $user->id,
            'amount' => $amount,
            'status' => 'pending',
            'callback_token' => Str::random(64),
            'callback_count' => 0,
        ]);
    }

    /**
     * Simulate a payment gateway callback.
     * Handles duplicate callbacks properly.
     */
    public function handlePaymentCallback(string $callbackToken, string $status): array
    {
        $paymentRequest = PaymentRequest::where('callback_token', $callbackToken)->first();

        if (!$paymentRequest) {
            throw new Exception('Payment request not found');
        }

        // Handle idempotency - if already processed, return the cached result
        if ($paymentRequest->status !== 'pending') {
            return [
                'success' => true,
                'message' => 'Payment already processed',
                'status' => $paymentRequest->status,
                'was_duplicate' => true,
                'duplicate_count' => $paymentRequest->callback_count,
            ];
        }

        if (!in_array($status, ['success', 'failed'])) {
            throw new Exception('Invalid payment status');
        }

        $result = null;

        DB::transaction(function () use ($paymentRequest, $status, &$result) {
            // Increment callback count
            $paymentRequest->increment('callback_count');

            if ($status === 'success') {
                // Add money to wallet
                $transaction = $this->walletService->addMoney(
                    $paymentRequest->user,
                    (float) $paymentRequest->amount,
                    'main',
                    'Payment Gateway Credit',
                    'PAYMENT_' . $paymentRequest->id
                );

                $paymentRequest->update([
                    'status' => 'success',
                    'transaction_id' => $transaction->id,
                    'completed_at' => now(),
                ]);

                $result = [
                    'success' => true,
                    'message' => 'Payment processed successfully',
                    'transaction_id' => $transaction->id,
                ];
            } else {
                $paymentRequest->update([
                    'status' => 'failed',
                    'completed_at' => now(),
                ]);

                $result = [
                    'success' => false,
                    'message' => 'Payment failed',
                ];
            }
        });

        return $result;
    }

    /**
     * Get payment request details.
     */
    public function getPaymentDetails(string $callbackToken): ?PaymentRequest
    {
        return PaymentRequest::where('callback_token', $callbackToken)->first();
    }

    /**
     * Simulate payment processing.
     * This would typically be called by a queued job after a delay.
     */
    public function processPayment(PaymentRequest $paymentRequest, bool $shouldSucceed = true): array
    {
        $status = $shouldSucceed ? 'success' : 'failed';
        return $this->handlePaymentCallback($paymentRequest->callback_token, $status);
    }
}
