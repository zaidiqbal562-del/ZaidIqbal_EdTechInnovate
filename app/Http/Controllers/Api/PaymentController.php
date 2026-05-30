<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\PaymentGatewayService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    protected PaymentGatewayService $paymentGatewayService;

    public function __construct(PaymentGatewayService $paymentGatewayService)
    {
        $this->paymentGatewayService = $paymentGatewayService;
    }

    /**
     * Create a payment request to add money.
     */
    public function createPayment(Request $request)
    {
        try {
            $validated = $request->validate([
                'amount' => 'required|numeric|min:0.01',
            ]);

            $user = $request->user();

            $paymentRequest = $this->paymentGatewayService->createPaymentRequest(
                $user,
                (float) $validated['amount']
            );

            return response()->json([
                'success' => true,
                'message' => 'Payment request created',
                'data' => [
                    'payment_id' => $paymentRequest->id,
                    'amount' => number_format($paymentRequest->amount, 2),
                    'status' => $paymentRequest->status,
                    'callback_token' => $paymentRequest->callback_token,
                    'created_at' => $paymentRequest->created_at->format('Y-m-d H:i:s'),
                ],
            ], 201);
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
     * Payment gateway callback endpoint.
     * This handles payment status updates and prevents duplicate processing.
     */
    public function paymentCallback(Request $request)
    {
        try {
            $validated = $request->validate([
                'callback_token' => 'required|string',
                'status' => 'required|in:success,failed',
            ]);

            $result = $this->paymentGatewayService->handlePaymentCallback(
                $validated['callback_token'],
                $validated['status']
            );

            return response()->json([
                'success' => $result['success'],
                'message' => $result['message'],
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

    /**
     * Get payment status.
     */
    public function getPaymentStatus(Request $request, string $callbackToken)
    {
        try {
            $paymentRequest = $this->paymentGatewayService->getPaymentDetails($callbackToken);

            if (!$paymentRequest) {
                return response()->json([
                    'success' => false,
                    'message' => 'Payment not found',
                ], 404);
            }

            if ($paymentRequest->user_id !== $request->user()->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized',
                ], 403);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'payment_id' => $paymentRequest->id,
                    'amount' => number_format($paymentRequest->amount, 2),
                    'status' => $paymentRequest->status,
                    'callback_count' => $paymentRequest->callback_count,
                    'completed_at' => $paymentRequest->completed_at?->format('Y-m-d H:i:s'),
                    'created_at' => $paymentRequest->created_at->format('Y-m-d H:i:s'),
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
