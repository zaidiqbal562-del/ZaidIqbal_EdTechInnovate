<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\TransactionService;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    protected TransactionService $transactionService;

    public function __construct(TransactionService $transactionService)
    {
        $this->transactionService = $transactionService;
    }

    /**
     * Get paginated transaction history.
     */
    public function history(Request $request)
    {
        try {
            $perPage = $request->query('per_page', 15);
            $type = $request->query('type');
            $startDate = $request->query('start_date');
            $endDate = $request->query('end_date');
            $minAmount = $request->query('min_amount');
            $maxAmount = $request->query('max_amount');

            $user = $request->user();

            $pagination = $this->transactionService->getPaginatedHistory(
                $user,
                $perPage,
                $type,
                $startDate,
                $endDate,
                $minAmount,
                $maxAmount
            );

            $transactions = $pagination->map(function ($transaction) {
                return [
                    'id' => $transaction->id,
                    'type' => $transaction->type,
                    'balance_type' => $transaction->balance_type,
                    'amount' => number_format($transaction->amount, 2),
                    'balance_before' => number_format($transaction->balance_before, 2),
                    'balance_after' => number_format($transaction->balance_after, 2),
                    'description' => $transaction->description,
                    'related_user' => $transaction->relatedUser ? [
                        'id' => $transaction->relatedUser->id,
                        'name' => $transaction->relatedUser->name,
                        'email' => $transaction->relatedUser->email,
                    ] : null,
                    'reference_id' => $transaction->reference_id,
                    'created_at' => $transaction->created_at->format('Y-m-d H:i:s'),
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $transactions,
                'pagination' => [
                    'total' => $pagination->total(),
                    'per_page' => $pagination->perPage(),
                    'current_page' => $pagination->currentPage(),
                    'last_page' => $pagination->lastPage(),
                    'from' => $pagination->firstItem(),
                    'to' => $pagination->lastItem(),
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
     * Get transaction summary.
     */
    public function summary(Request $request)
    {
        try {
            $user = $request->user();
            $summary = $this->transactionService->getTransactionSummary($user);

            $data = $summary->map(function ($item) {
                return [
                    'type' => $item->type,
                    'count' => $item->count,
                    'total' => number_format($item->total, 2),
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $data,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get a specific transaction by reference ID.
     */
    public function getByReference(Request $request, string $referenceId)
    {
        try {
            $transaction = $this->transactionService->getByReferenceId($referenceId);

            if (!$transaction) {
                return response()->json([
                    'success' => false,
                    'message' => 'Transaction not found',
                ], 404);
            }

            if ($transaction->user_id !== $request->user()->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized',
                ], 403);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $transaction->id,
                    'type' => $transaction->type,
                    'amount' => number_format($transaction->amount, 2),
                    'balance_before' => number_format($transaction->balance_before, 2),
                    'balance_after' => number_format($transaction->balance_after, 2),
                    'description' => $transaction->description,
                    'reference_id' => $transaction->reference_id,
                    'created_at' => $transaction->created_at->format('Y-m-d H:i:s'),
                ],
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
