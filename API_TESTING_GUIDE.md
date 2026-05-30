# Mini Wallet & Payment Management System - Setup & Testing Guide

## 🚀 Quick Start

### Prerequisites
- PHP 8.2+
- MySQL 8.0+
- Composer
- Laravel 12

### Installation

```bash
# 1. Navigate to project
cd /home/rcv/Desktop/ZaidIqbal_EdTechInnovate

# 2. Install dependencies
composer install

# 3. Configure environment
cp .env.example .env
# Update database credentials in .env

# 4. Generate app key
php artisan key:generate

# 5. Run migrations
php artisan migrate

# 6. Install Sanctum
composer require laravel/sanctum
php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"

# 7. Seed test data
php artisan db:seed --class=WalletSystemSeeder

# 8. Start development server
php artisan serve
```

---

## 📚 API Testing Workflow

### 1. Register a New User

```bash
curl -X POST http://localhost:8000/api/auth/register \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Test User",
    "email": "testuser@example.com",
    "mobile": "9999888877",
    "password": "TestPassword123",
    "password_confirmation": "TestPassword123"
  }'

# Response:
{
  "success": true,
  "message": "User registered successfully",
  "data": {
    "id": 6,
    "name": "Test User",
    "email": "testuser@example.com",
    "mobile": "9999888877"
  }
}
```

### 2. Login User

```bash
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "testuser@example.com",
    "password": "TestPassword123"
  }'

# Response:
{
  "success": true,
  "message": "Login successful",
  "data": {
    "id": 6,
    "name": "Test User",
    "email": "testuser@example.com",
    "mobile": "9999888877",
    "token": "1|abcdefghijklmnopqrstuvwxyz123456"
  }
}

# Save token for authenticated requests
TOKEN="7|7CzG1D1ZqmMdEruw6aEgiGDxmBpJPzDuOU20CFUb96d8eada"
```

### 3. Get User Profile

```bash
curl -X GET http://localhost:8000/api/auth/profile \
  -H "Authorization: Bearer $TOKEN"

# Response:
{
  "success": true,
  "data": {
    "id": 6,
    "name": "Test User",
    "email": "testuser@example.com",
    "mobile": "9999888877",
    "email_verified_at": null,
    "created_at": "2024-01-15T10:30:00Z"
  }
}
```

### 4. Check Wallet Balance

```bash
curl -X GET http://localhost:8000/api/wallet/balance \
  -H "Authorization: Bearer $TOKEN"

# Response:
{
  "success": true,
  "data": {
    "user_id": 6,
    "main_balance": "0.00",
    "reward_balance": "0.00",
    "total_balance": "0.00"
  }
}
```

### 5. Add Money to Wallet

```bash
curl -X POST http://localhost:8000/api/wallet/add-money \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "amount": 5000,
    "balance_type": "main",
    "description": "Initial balance"
  }'

# Response:
{
  "success": true,
  "message": "Money added successfully",
  "data": {
    "transaction_id": 1,
    "amount": "5000.00",
    "balance_before": "0.00",
    "balance_after": "5000.00",
    "reference_id": "TXN_abc123def456"
  }
}
```

### 6. Verify Balance Updated

```bash
curl -X GET http://localhost:8000/api/wallet/balance \
  -H "Authorization: Bearer $TOKEN"

# Response:
{
  "success": true,
  "data": {
    "user_id": 6,
    "main_balance": "5000.00",
    "reward_balance": "0.00",
    "total_balance": "5000.00"
  }
}
```

### 7. Get Existing User Token (for transfer tests)

```bash
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "john@example.com",
    "password": "password123"
  }'

# Save this token as TOKEN2
TOKEN2="2|xyz789abc123def456"
```

### 8. Transfer Money Between Users

```bash
# First, get recipient user ID
curl -X GET http://localhost:8000/api/admin/users \
  -H "Authorization: Bearer $TOKEN" \
  # Get user ID from response (e.g., 1 for John Doe)

# Transfer money (using TOKEN for testuser, transferring to john)
curl -X POST http://localhost:8000/api/transfer \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "recipient_id": 1,
    "amount": 1000,
    "description": "Payment for services"
  }'

# Response:
{
  "success": true,
  "message": "Transfer completed successfully",
  "data": {
    "success": true,
    "reference_id": "TRANSFER_abc123def456xyz789",
    "sender_transaction_id": 2,
    "recipient_transaction_id": 3,
    "amount": 1000,
    "message": "Transfer successful"
  }
}
```

### 9. Deduct Money from Wallet

```bash
x

# Response:
{
  "success": true,
  "message": "Money deducted successfully",
  "data": {
    "transaction_id": 4,
    "amount": "500.00",
    "balance_before": "3500.00",
    "balance_after": "3000.00",
    "reference_id": "TXN_def789ghi012"
  }
}
```

### 10. Get Transaction History

```bash
# Get all transactions
curl -X GET "http://localhost:8000/api/transactions/history?page=1&per_page=10" \
  -H "Authorization: Bearer $TOKEN"

# Get specific type transactions (transfers only)
curl -X GET "http://localhost:8000/api/transactions/history?type=transfer" \
  -H "Authorization: Bearer $TOKEN"

# Get transactions by date range
curl -X GET "http://localhost:8000/api/transactions/history?start_date=2024-01-01&end_date=2024-12-31" \
  -H "Authorization: Bearer $TOKEN"

# Get transactions by amount range
curl -X GET "http://localhost:8000/api/transactions/history?min_amount=100&max_amount=5000" \
  -H "Authorization: Bearer $TOKEN"

# Response:
{
  "success": true,
  "data": [
    {
      "id": 4,
      "type": "debit",
      "balance_type": "main",
      "amount": "500.00",
      "balance_before": "3500.00",
      "balance_after": "3000.00",
      "description": "Purchase payment",
      "related_user": null,
      "reference_id": "TXN_def789ghi012",
      "created_at": "2024-01-15T10:45:00"
    },
    {
      "id": 2,
      "type": "transfer",
      "balance_type": "main",
      "amount": "1000.00",
      "balance_before": "4000.00",
      "balance_after": "3000.00",
      "description": "Payment for services",
      "related_user": {
        "id": 1,
        "name": "John Doe",
        "email": "john@example.com"
      },
      "reference_id": "TRANSFER_abc123",
      "created_at": "2024-01-15T10:40:00"
    }
  ],
  "pagination": {
    "total": 4,
    "per_page": 10,
    "current_page": 1,
    "last_page": 1,
    "from": 1,
    "to": 4
  }
}
```

### 11. Get Transaction Summary

```bash
curl -X GET http://localhost:8000/api/transactions/summary \
  -H "Authorization: Bearer $TOKEN"

# Response:
{
  "success": true,
  "data": [
    {
      "type": "credit",
      "count": 1,
      "total": "5000.00"
    },
    {
      "type": "debit",
      "count": 1,
      "total": "500.00"
    },
    {
      "type": "transfer",
      "count": 1,
      "total": "1000.00"
    }
  ]
}
```

### 12. Create Payment Request

```bash
curl -X POST http://localhost:8000/api/payment/create \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "amount": 2000
  }'

# Response:
{
  "success": true,
  "message": "Payment request created",
  "data": {
    "payment_id": 1,
    "amount": "2000.00",
    "status": "pending",
    "callback_token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...",
    "created_at": "2024-01-15T11:00:00"
  }
}

# Save callback_token for payment callback
CALLBACK_TOKEN="eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9..."
```

### 13. Simulate Payment Success (Test Duplicate Callbacks)

```bash
# First callback - Should process
curl -X POST http://localhost:8000/api/payment/callback \
  -H "Content-Type: application/json" \
  -d '{
    "callback_token": "'$CALLBACK_TOKEN'",
    "status": "success"
  }'

# Response (1st callback):
{
  "success": true,
  "message": "Payment processed successfully",
  "data": {
    "success": true,
    "message": "Payment processed successfully",
    "transaction_id": 5,
    "was_duplicate": false
  }
}
```

```bash
# Second callback - Should be rejected as duplicate
curl -X POST http://localhost:8000/api/payment/callback \
  -H "Content-Type: application/json" \
  -d '{
    "callback_token": "'$CALLBACK_TOKEN'",
    "status": "success"
  }'

# Response (2nd callback - DUPLICATE):
{
  "success": true,
  "message": "Payment already processed",
  "data": {
    "success": true,
    "message": "Payment already processed",
    "status": "success",
    "was_duplicate": true,
    "duplicate_count": 2
  }
}
```

```bash
# Third callback - Still rejected as duplicate
curl -X POST http://localhost:8000/api/payment/callback \
  -H "Content-Type: application/json" \
  -d '{
    "callback_token": "'$CALLBACK_TOKEN'",
    "status": "success"
  }'

# Response (3rd callback - STILL DUPLICATE):
{
  "success": true,
  "message": "Payment already processed",
  "data": {
    "success": true,
    "message": "Payment already processed",
    "status": "success",
    "was_duplicate": true,
    "duplicate_count": 3
  }
}

# ✓ Money added only once = ₹2000, not ₹6000!
```

### 14. Check Payment Status

```bash
curl -X GET http://localhost:8000/api/payment/status/$CALLBACK_TOKEN \
  -H "Authorization: Bearer $TOKEN"

# Response:
{
  "success": true,
  "data": {
    "payment_id": 1,
    "amount": "2000.00",
    "status": "success",
    "callback_count": 3,
    "completed_at": "2024-01-15T11:00:05",
    "created_at": "2024-01-15T11:00:00"
  }
}
```

---

## 🔒 Testing Concurrency (Double Spending Prevention)

### Test Scenario: Simultaneous Transfers

```bash
#!/bin/bash
# Save as test_concurrent_transfers.sh

# Setup
SENDER_TOKEN="1|sender_token_here"
RECIPIENT_ID=2
TRANSFER_AMOUNT=500
SENDER_INITIAL_BALANCE=1000

# Simulating 3 concurrent transfer attempts of ₹500 each
# (Sender only has ₹1000)

echo "Testing concurrent transfers - Sender balance: ₹$SENDER_INITIAL_BALANCE"
echo "Attempting 3 transfers of ₹$TRANSFER_AMOUNT each..."

for i in 1 2 3; do
  curl -X POST http://localhost:8000/api/transfer \
    -H "Authorization: Bearer $SENDER_TOKEN" \
    -H "Content-Type: application/json" \
    -d "{
      \"recipient_id\": $RECIPIENT_ID,
      \"amount\": $TRANSFER_AMOUNT
    }" &
done

wait

echo "All requests completed!"
echo "Expected: Only 2 transfers succeed, 1 fails (no overdraft)"
```

**Expected Results:**
- Transfer 1: ✅ Success (balance: 500 remaining)
- Transfer 2: ✅ Success (balance: 0 remaining)
- Transfer 3: ❌ Failed - Insufficient balance (as expected!)

---

## 👨‍💼 Admin API Testing

### Login as Admin

```bash
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "admin@wallet.local",
    "password": "admin123"
  }'

# Save token as ADMIN_TOKEN
ADMIN_TOKEN="3|admin_token_here"
```

### Get All Users

```bash
curl -X GET "http://localhost:8000/api/admin/users?page=1&per_page=5" \
  -H "Authorization: Bearer $ADMIN_TOKEN"

# Response:
{
  "success": true,
  "data": [
    {
      "id": 1,
      "name": "John Doe",
      "email": "john@example.com",
      "mobile": "9876543210",
      "wallet": {
        "main_balance": "48000.00",
        "reward_balance": "1000.00",
        "total_balance": "49000.00"
      },
      "created_at": "2024-01-15T10:00:00"
    }
  ],
  "pagination": {...}
}
```

### Get Wallet Balances (Sorted by Highest)

```bash
curl -X GET "http://localhost:8000/api/admin/wallet-balances?page=1" \
  -H "Authorization: Bearer $ADMIN_TOKEN"

# Response:
{
  "success": true,
  "data": [
    {
      "user_id": 4,
      "name": "Alice Johnson",
      "email": "alice@example.com",
      "main_balance": "100000.00",
      "reward_balance": "5000.00",
      "total_balance": "105000.00"
    },
    {
      "user_id": 1,
      "name": "John Doe",
      "email": "john@example.com",
      "main_balance": "48000.00",
      "reward_balance": "1000.00",
      "total_balance": "49000.00"
    }
  ]
}
```

### Get Top Spenders

```bash
curl -X GET "http://localhost:8000/api/admin/top-spenders?limit=5" \
  -H "Authorization: Bearer $ADMIN_TOKEN"

# Response:
{
  "success": true,
  "data": [
    {
      "user_id": 1,
      "name": "John Doe",
      "email": "john@example.com",
      "transaction_count": 12,
      "total_spent": "8500.00"
    }
  ]
}
```

### Get Platform Balance

```bash
curl -X GET http://localhost:8000/api/admin/platform-balance \
  -H "Authorization: Bearer $ADMIN_TOKEN"

# Response:
{
  "success": true,
  "data": {
    "total_users_with_wallet": 5,
    "total_main_balance": "285000.00",
    "total_reward_balance": "10250.00",
    "total_platform_balance": "295250.00",
    "transaction_breakdown": [
      {
        "type": "credit",
        "count": 5,
        "total_amount": "285000.00"
      },
      {
        "type": "debit",
        "count": 1,
        "total_amount": "500.00"
      },
      {
        "type": "transfer",
        "count": 1,
        "total_amount": "1000.00"
      }
    ]
  }
}
```

### Promote User to Admin

```bash
curl -X POST http://localhost:8000/api/admin/promote-user \
  -H "Authorization: Bearer $ADMIN_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "user_id": 6,
    "role": "admin"
  }'

# Response:
{
  "success": true,
  "message": "User promoted to admin",
  "data": {
    "user_id": 6,
    "name": "Test User",
    "role": "admin",
    "is_active": true
  }
}
```

---

## 🧪 Testing Edge Cases

### Test 1: Insufficient Balance

```bash
curl -X POST http://localhost:8000/api/wallet/deduct-money \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "amount": 10000,
    "balance_type": "main"
  }'

# Expected Response (Error):
{
  "success": false,
  "message": "Insufficient balance. Available: 3000.00, Required: 10000.00"
}
```

### Test 2: Invalid Recipient

```bash
curl -X POST http://localhost:8000/api/transfer \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "recipient_id": 9999,
    "amount": 500
  }'

# Expected Response (Error):
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "recipient_id": ["The selected recipient_id is invalid."]
  }
}
```

### Test 3: Negative Amount

```bash
curl -X POST http://localhost:8000/api/wallet/add-money \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "amount": -500
  }'

# Expected Response (Error):
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "amount": ["The amount field must be at least 0.01."]
  }
}
```

### Test 4: Self Transfer

```bash
curl -X POST http://localhost:8000/api/transfer \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "recipient_id": 6,
    "amount": 500
  }'

# Expected Response (Error):
{
  "success": false,
  "message": "Cannot transfer to yourself"
}
```

---

## 🔧 Troubleshooting

### Issue: "Column already exists" during migration

**Solution:**
```bash
# Drop and recreate database
php artisan migrate:fresh
php artisan db:seed --class=WalletSystemSeeder
```

### Issue: Token not recognized

**Solution:**
```bash
# The token returned from login is used in Authorization header
Authorization: Bearer <token_from_login_response>

# Do NOT include "Bearer" in the login response token itself
```

### Issue: Payment callback not processing

**Solution:**
```bash
# Verify callback_token is correct and URL encoded if needed
# Test with admin to check payment status
curl -X GET "http://localhost:8000/api/payment/status/{token}"
```

---

## 📊 Database Inspection

### Check Tables

```bash
php artisan tinker

# View users
>>> User::all();

# View wallets
>>> Wallet::all();

# View transactions
>>> Transaction::all();

# View payment requests
>>> PaymentRequest::all();

# Get user with all relations
>>> User::with('wallet', 'transactions')->find(1);
```

---

## ✅ Checklist for Deployment

- [ ] All migrations run successfully
- [ ] Sanctum installed and configured
- [ ] Test data seeded
- [ ] API endpoints tested with Postman/curl
- [ ] Concurrent transfer test passed
- [ ] Duplicate callback test passed
- [ ] Admin APIs verified
- [ ] Error handling tested
- [ ] Database indexes optimized
- [ ] Logging configured
- [ ] Rate limiting configured
- [ ] CORS configured for frontend
- [ ] Payment webhook URL configured
- [ ] Archive job scheduled for old transactions

---

## 📞 Quick Reference

| Feature | Endpoint | Method | Auth |
|---------|----------|--------|------|
| Register | `/api/auth/register` | POST | ❌ |
| Login | `/api/auth/login` | POST | ❌ |
| Profile | `/api/auth/profile` | GET | ✅ |
| Get Balance | `/api/wallet/balance` | GET | ✅ |
| Add Money | `/api/wallet/add-money` | POST | ✅ |
| Deduct Money | `/api/wallet/deduct-money` | POST | ✅ |
| Transfer | `/api/transfer` | POST | ✅ |
| History | `/api/transactions/history` | GET | ✅ |
| Summary | `/api/transactions/summary` | GET | ✅ |
| Create Payment | `/api/payment/create` | POST | ✅ |
| Payment Callback | `/api/payment/callback` | POST | ❌ |
| Admin - Users | `/api/admin/users` | GET | ✅(admin) |
| Admin - Balances | `/api/admin/wallet-balances` | GET | ✅(admin) |
| Admin - Top Spenders | `/api/admin/top-spenders` | GET | ✅(admin) |
| Admin - Platform Balance | `/api/admin/platform-balance` | GET | ✅(admin) |

