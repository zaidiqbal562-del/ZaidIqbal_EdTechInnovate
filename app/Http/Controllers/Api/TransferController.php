<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TransferService;
use Illuminate\Http\Request;

class TransferController extends Controller
{
    protected TransferService $transferService;

    public function __construct(TransferService $transferService)
    {
        $this->transferService = $transferService;
    }

    /**
     * Transfer money to another user.
     */
    public function transfer(Request $request)
    {
        try {
            $validated = $request->validate([
                'recipient_id' => 'required|exists:users,id',
                'amount' => 'required|numeric|min:0.01',
                'description' => 'nullable|string|max:255',
            ]);

            $sender = $request->user();
            $recipient = User::find($validated['recipient_id']);

            if ($sender->id === $recipient->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot transfer to yourself',
                ], 400);
            }

            $result = $this->transferService->transfer(
                $sender,
                $recipient,
                (float) $validated['amount'],
                $validated['description'] ?? null
            );

            return response()->json([
                'success' => true,
                'message' => 'Transfer completed successfully',
                'data' => $result,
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
