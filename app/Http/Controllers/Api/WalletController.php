<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\WalletService;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    protected WalletService $walletService;

    public function __construct(WalletService $walletService)
    {
        $this->walletService = $walletService;
    }

    /**
     * Get wallet balance.
     */
    public function getBalance(Request $request)
    {
        try {
            $user = $request->user();

            $mainBalance = $this->walletService->getBalance($user, 'main');
            $rewardBalance = $this->walletService->getBalance($user, 'reward');
            $totalBalance = $this->walletService->getTotalBalance($user);

            return response()->json([
                'success' => true,
                'data' => [
                    'user_id' => $user->id,
                    'main_balance' => number_format($mainBalance, 2),
                    'reward_balance' => number_format($rewardBalance, 2),
                    'total_balance' => number_format($totalBalance, 2),
                ],
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Add money to wallet.
     */
    public function addMoney(Request $request)
    {
        try {
            $validated = $request->validate([
                'amount' => 'required|numeric|min:0.01',
                'balance_type' => 'nullable|in:main,reward',
                'description' => 'nullable|string|max:255',
            ]);

            $user = $request->user();
            $type = $validated['balance_type'] ?? 'main';

            $transaction = $this->walletService->addMoney(
                $user,
                (float) $validated['amount'],
                $type,
                $validated['description'] ?? null
            );

            return response()->json([
                'success' => true,
                'message' => 'Money added successfully',
                'data' => [
                    'transaction_id' => $transaction->id,
                    'amount' => number_format($transaction->amount, 2),
                    'balance_before' => number_format($transaction->balance_before, 2),
                    'balance_after' => number_format($transaction->balance_after, 2),
                    'reference_id' => $transaction->reference_id,
                ],
            ], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Deduct money from wallet.
     */
    public function deductMoney(Request $request)
    {
        try {
            $validated = $request->validate([
                'amount' => 'required|numeric|min:0.01',
                'balance_type' => 'nullable|in:main,reward',
                'description' => 'nullable|string|max:255',
            ]);

            $user = $request->user();
            $type = $validated['balance_type'] ?? 'main';

            $transaction = $this->walletService->deductMoney(
                $user,
                (float) $validated['amount'],
                $type,
                $validated['description'] ?? null
            );

            return response()->json([
                'success' => true,
                'message' => 'Money deducted successfully',
                'data' => [
                    'transaction_id' => $transaction->id,
                    'amount' => number_format($transaction->amount, 2),
                    'balance_before' => number_format($transaction->balance_before, 2),
                    'balance_after' => number_format($transaction->balance_after, 2),
                    'reference_id' => $transaction->reference_id,
                ],
            ], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }
}
