<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TransactionService
{
    /**
     * Get paginated transaction history for a user.
     */
    public function getPaginatedHistory(
        User $user,
        int $perPage = 15,
        ?string $type = null,
        ?string $startDate = null,
        ?string $endDate = null,
        ?float $minAmount = null,
        ?float $maxAmount = null
    ) {
        $query = Transaction::where('user_id', $user->id);

        if ($type) {
            $query->where('type', $type);
        }

        if ($startDate) {
            $query->whereDate('created_at', '>=', $startDate);
        }

        if ($endDate) {
            $query->whereDate('created_at', '<=', $endDate);
        }

        if ($minAmount !== null) {
            $query->where('amount', '>=', $minAmount);
        }

        if ($maxAmount !== null) {
            $query->where('amount', '<=', $maxAmount);
        }

        return $query->orderBy('created_at', 'DESC')
            ->with('relatedUser:id,name,email')
            ->paginate($perPage);
    }

    /**
     * Get transaction summary for user.
     */
    public function getTransactionSummary(User $user)
    {
        return Transaction::where('user_id', $user->id)
            ->selectRaw('type, COUNT(*) as count, SUM(amount) as total')
            ->groupBy('type')
            ->get();
    }

    /**
     * Get transaction by reference ID.
     */
    public function getByReferenceId(string $referenceId): ?Transaction
    {
        return Transaction::where('reference_id', $referenceId)->first();
    }

    /**
     * Get transfer transactions between two users.
     */
    public function getTransfersBetween(User $user1, User $user2, int $perPage = 15)
    {
        return Transaction::where('type', 'transfer')
            ->where(function ($query) use ($user1, $user2) {
                $query->where('user_id', $user1->id)
                    ->where('related_user_id', $user2->id);
            })
            ->orWhere(function ($query) use ($user1, $user2) {
                $query->where('user_id', $user2->id)
                    ->where('related_user_id', $user1->id);
            })
            ->orderBy('created_at', 'DESC')
            ->paginate($perPage);
    }
}
