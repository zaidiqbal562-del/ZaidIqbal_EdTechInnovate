<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    /**
     * Verify admin access.
     */
    protected function verifyAdmin(Request $request): bool
    {
        return $request->user()->isAdmin();
    }

    /**
     * Get all users with their wallet information.
     */
    public function getAllUsers(Request $request)
    {
        try {
            if (!$this->verifyAdmin($request)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized - Admin access required',
                ], 403);
            }

            $page = $request->query('page', 1);
            $perPage = $request->query('per_page', 20);

            $users = User::with('wallet')
                ->orderBy('created_at', 'DESC')
                ->paginate($perPage, ['*'], 'page', $page);

            $data = $users->map(function ($user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'mobile' => $user->mobile,
                    'wallet' => $user->wallet ? [
                        'main_balance' => number_format($user->wallet->main_balance, 2),
                        'reward_balance' => number_format($user->wallet->reward_balance, 2),
                        'total_balance' => number_format($user->wallet->main_balance + $user->wallet->reward_balance, 2),
                    ] : null,
                    'created_at' => $user->created_at->format('Y-m-d H:i:s'),
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $data,
                'pagination' => [
                    'total' => $users->total(),
                    'per_page' => $users->perPage(),
                    'current_page' => $users->currentPage(),
                    'last_page' => $users->lastPage(),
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
     * Get wallet balances for all users.
     */
    public function getWalletBalances(Request $request)
    {
        try {
            if (!$this->verifyAdmin($request)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized - Admin access required',
                ], 403);
            }

            $balances = DB::table('users')
                ->leftJoin('wallets', 'users.id', '=', 'wallets.user_id')
                ->select(
                    'users.id',
                    'users.name',
                    'users.email',
                    DB::raw('COALESCE(wallets.main_balance, 0) as main_balance'),
                    DB::raw('COALESCE(wallets.reward_balance, 0) as reward_balance'),
                    DB::raw('COALESCE(wallets.main_balance + wallets.reward_balance, 0) as total_balance')
                )
                ->orderByDesc('total_balance')
                ->paginate(20);

            $data = $balances->map(function ($user) {
                return [
                    'user_id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'main_balance' => number_format($user->main_balance, 2),
                    'reward_balance' => number_format($user->reward_balance, 2),
                    'total_balance' => number_format($user->total_balance, 2),
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $data,
                'pagination' => [
                    'total' => $balances->total(),
                    'per_page' => $balances->perPage(),
                    'current_page' => $balances->currentPage(),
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
     * Get top spenders.
     */
    public function getTopSpenders(Request $request)
    {
        try {
            if (!$this->verifyAdmin($request)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized - Admin access required',
                ], 403);
            }

            $limit = $request->query('limit', 10);

            $spenders = DB::table('transactions')
                ->where('type', 'debit')
                ->join('users', 'transactions.user_id', '=', 'users.id')
                ->select(
                    'users.id',
                    'users.name',
                    'users.email',
                    DB::raw('COUNT(*) as transaction_count'),
                    DB::raw('SUM(transactions.amount) as total_spent')
                )
                ->groupBy('users.id', 'users.name', 'users.email')
                ->orderByDesc('total_spent')
                ->limit($limit)
                ->get();

            $data = $spenders->map(function ($user) {
                return [
                    'user_id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'transaction_count' => $user->transaction_count,
                    'total_spent' => number_format($user->total_spent, 2),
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
     * Get failed transactions.
     */
    public function getFailedTransactions(Request $request)
    {
        try {
            if (!$this->verifyAdmin($request)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized - Admin access required',
                ], 403);
            }

            $page = $request->query('page', 1);
            $perPage = $request->query('per_page', 20);

            // For this example, we'll retrieve transfer transactions with related user information
            // In a real system, you might have a 'failed' status column
            $transactions = Transaction::where('type', 'transfer')
                ->with('user:id,name,email', 'relatedUser:id,name,email')
                ->orderBy('created_at', 'DESC')
                ->paginate($perPage, ['*'], 'page', $page);

            $data = $transactions->map(function ($transaction) {
                return [
                    'id' => $transaction->id,
                    'user' => [
                        'id' => $transaction->user->id,
                        'name' => $transaction->user->name,
                        'email' => $transaction->user->email,
                    ],
                    'related_user' => $transaction->relatedUser ? [
                        'id' => $transaction->relatedUser->id,
                        'name' => $transaction->relatedUser->name,
                        'email' => $transaction->relatedUser->email,
                    ] : null,
                    'amount' => number_format($transaction->amount, 2),
                    'reference_id' => $transaction->reference_id,
                    'created_at' => $transaction->created_at->format('Y-m-d H:i:s'),
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $data,
                'pagination' => [
                    'total' => $transactions->total(),
                    'per_page' => $transactions->perPage(),
                    'current_page' => $transactions->currentPage(),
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
     * Get total platform balance.
     */
    public function getPlatformBalance(Request $request)
    {
        try {
            if (!$this->verifyAdmin($request)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized - Admin access required',
                ], 403);
            }

            $stats = DB::table('wallets')
                ->select(
                    DB::raw('SUM(main_balance) as total_main_balance'),
                    DB::raw('SUM(reward_balance) as total_reward_balance'),
                    DB::raw('COUNT(*) as total_wallets')
                )
                ->first();

            $transactionStats = DB::table('transactions')
                ->select(
                    'type',
                    DB::raw('COUNT(*) as count'),
                    DB::raw('SUM(amount) as total_amount')
                )
                ->groupBy('type')
                ->get();

            return response()->json([
                'success' => true,
                'data' => [
                    'total_users_with_wallet' => $stats->total_wallets,
                    'total_main_balance' => number_format($stats->total_main_balance ?? 0, 2),
                    'total_reward_balance' => number_format($stats->total_reward_balance ?? 0, 2),
                    'total_platform_balance' => number_format(($stats->total_main_balance ?? 0) + ($stats->total_reward_balance ?? 0), 2),
                    'transaction_breakdown' => $transactionStats->map(function ($stat) {
                        return [
                            'type' => $stat->type,
                            'count' => $stat->count,
                            'total_amount' => number_format($stat->total_amount, 2),
                        ];
                    }),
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
     * Promote a user to admin.
     */
    public function promoteToAdmin(Request $request)
    {
        try {
            if (!$this->verifyAdmin($request)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized - Admin access required',
                ], 403);
            }

            $validated = $request->validate([
                'user_id' => 'required|exists:users,id',
                'role' => 'nullable|string|default:admin',
            ]);

            $user = User::find($validated['user_id']);

            $admin = AdminUser::firstOrCreate(
                ['user_id' => $user->id],
                ['role' => $validated['role'] ?? 'admin', 'is_active' => true]
            );

            return response()->json([
                'success' => true,
                'message' => 'User promoted to admin',
                'data' => [
                    'user_id' => $user->id,
                    'name' => $user->name,
                    'role' => $admin->role,
                    'is_active' => $admin->is_active,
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
