# Payment Management API

A Laravel REST API that demonstrates order state transitions and interchangeable payment gateways using the Strategy pattern. Payments are simulated; use test data only. This is not a production payment integration.

Start with the [feature test that rejects payment on an unconfirmed order](tests/Feature/PaymentTest.php#L146), then explore the [Postman collection](postman_collection.json).

## Features

- **Order Management**: Create, read, update, delete orders with items
- **Payment Processing**: Process payments through multiple payment gateways
- **JWT Authentication**: Secure API endpoints with JSON Web Tokens
- **Extensible Payment Gateways**: Easy to add new payment providers
- **Comprehensive Validation**: Input validation with meaningful error messages
- **Pagination & Filtering**: List endpoints support pagination and filtering
- **Test Coverage**: Unit and feature tests included

## Requirements

- PHP >= 8.0.2
- Composer
- MySQL/PostgreSQL/SQLite
- Laravel 9.x

## Installation

### 1. Clone the repository

```bash
git clone https://github.com/AbdallaHawwas/Payment-Managment-Api.git
cd Payment-Managment-Api
```

### 2. Install dependencies

```bash
composer install
```

### 3. Set up a local environment

Enable PHP's SQLite driver (`pdo_sqlite`) for this example. Create a local database and a new `.env` file (leave your existing file untouched if you already have one):

```bash
mkdir -p database
touch database/database.sqlite
if [ ! -f .env ]; then
  (umask 077; cat > .env <<EOF
APP_NAME="Payment Management API"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost:8000
DB_CONNECTION=sqlite
DB_DATABASE="$(pwd)/database/database.sqlite"
CACHE_DRIVER=array
SESSION_DRIVER=array
QUEUE_CONNECTION=sync
JWT_SECRET=
EOF
  )
fi
```

### 4. Generate application key

```bash
php artisan key:generate
```

### 5. Generate JWT secret

```bash
php artisan jwt:secret
```

### 6. Run migrations

```bash
php artisan migrate
```

### 7. Start the development server

```bash
php artisan serve
```

The API will be available at `http://localhost:8000/api/v1`

## API Documentation

### Authentication

All protected endpoints require a JWT token in the Authorization header:

```
Authorization: Bearer <your-token>
```

#### Register

```http
POST /api/v1/auth/register
Content-Type: application/json

{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "password123",
    "password_confirmation": "password123"
}
```

#### Login

```http
POST /api/v1/auth/login
Content-Type: application/json

{
    "email": "john@example.com",
    "password": "password123"
}
```

### Orders

#### Create Order

```http
POST /api/v1/orders
Authorization: Bearer <token>
Content-Type: application/json

{
    "items": [
        {
            "product_name": "Product A",
            "quantity": 2,
            "price": 25.00
        },
        {
            "product_name": "Product B",
            "quantity": 1,
            "price": 50.00
        }
    ],
    "notes": "Optional notes"
}
```

#### List Orders

```http
GET /api/v1/orders?status=pending&per_page=15
Authorization: Bearer <token>
```

Query parameters:
- `status`: Filter by status (pending, confirmed, cancelled)
- `per_page`: Items per page (max 100)
- `sort_by`: Sort field (created_at, total_amount, status)
- `sort_direction`: asc or desc

#### Confirm Order

Orders must be confirmed before payments can be processed:

```http
POST /api/v1/orders/{id}/confirm
Authorization: Bearer <token>
```

### Payments

#### Get Available Payment Methods

```http
GET /api/v1/payments/methods
Authorization: Bearer <token>
```

#### Process Payment

**Credit Card:**

```http
POST /api/v1/payments/process
Authorization: Bearer <token>
Content-Type: application/json

{
    "order_id": 1,
    "payment_method": "credit_card",
    "card_number": "4111111111111111",
    "expiry_month": 12,
    "expiry_year": 2025,
    "cvv": "123",
    "card_holder_name": "John Doe"
}
```

**PayPal:**

```http
POST /api/v1/payments/process
Authorization: Bearer <token>
Content-Type: application/json

{
    "order_id": 1,
    "payment_method": "paypal",
    "paypal_email": "customer@example.com"
}
```

**Stripe:**

```http
POST /api/v1/payments/process
Authorization: Bearer <token>
Content-Type: application/json

{
    "order_id": 1,
    "payment_method": "stripe",
    "stripe_token": "tok_visa"
}
```

**Bank Transfer:**

```http
POST /api/v1/payments/process
Authorization: Bearer <token>
Content-Type: application/json

{
    "order_id": 1,
    "payment_method": "bank_transfer",
    "bank_name": "Test Bank",
    "account_number": "1234567890",
    "account_holder_name": "John Doe"
}
```

## Business Rules

1. **Order Status Flow**: Orders start as `pending` → can be `confirmed` → then payments can be processed
2. **Payment Requirement**: Payments can only be processed for orders with `confirmed` status
3. **Order Deletion**: Orders cannot be deleted if they have associated payments
4. **Order Cancellation**: Orders cannot be cancelled if they have associated payments

## Payment Gateway Extensibility

The system uses the **Strategy Pattern** to allow easy addition of new payment gateways.

### Architecture

```
app/Services/PaymentGateways/
├── PaymentGatewayInterface.php    # Contract for all gateways
├── AbstractPaymentGateway.php     # Base class with common functionality
├── PaymentGatewayFactory.php      # Factory for creating gateway instances
├── PaymentResult.php              # Standardized payment result object
├── CreditCardGateway.php          # Credit card implementation
├── PayPalGateway.php              # PayPal implementation
├── StripeGateway.php              # Stripe implementation
└── BankTransferGateway.php        # Bank transfer implementation
```

### Adding a New Payment Gateway

1. **Create the Gateway Class**

```php
<?php

namespace App\Services\PaymentGateways;

use App\Models\Payment;

class NewGateway extends AbstractPaymentGateway
{
    public function getName(): string
    {
        return 'new_gateway';
    }

    public function processPayment(Payment $payment, array $paymentDetails): PaymentResult
    {
        // Validate payment details
        $errors = $this->validatePaymentDetails($paymentDetails);
        if (!empty($errors)) {
            return PaymentResult::failure('Validation failed: ' . implode(', ', $errors));
        }

        // Process payment with your gateway's API
        // ...

        return PaymentResult::success(
            $transactionId,
            'Payment processed successfully',
            ['additional' => 'data']
        );
    }

    public function validatePaymentDetails(array $paymentDetails): array
    {
        $errors = [];
        
        // Add your validation rules
        if (empty($paymentDetails['required_field'])) {
            $errors[] = 'Required field is missing';
        }

        return $errors;
    }

    public function isAvailable(): bool
    {
        // Check if gateway is properly configured
        return !empty(config('services.new_gateway.api_key'));
    }
}
```

2. **Register the Gateway**

In `PaymentGatewayFactory.php`, add your gateway to the `$gateways` array:

```php
protected static array $gateways = [
    'credit_card' => CreditCardGateway::class,
    'paypal' => PayPalGateway::class,
    'stripe' => StripeGateway::class,
    'bank_transfer' => BankTransferGateway::class,
    'new_gateway' => NewGateway::class,  // Add this line
];
```

3. **Add Configuration** (optional)

In `config/services.php`:

```php
'new_gateway' => [
    'api_key' => env('NEW_GATEWAY_API_KEY'),
    'secret' => env('NEW_GATEWAY_SECRET'),
],
```

4. **Update Payment Model** (if needed)

Add the new method to the `Payment` model's `payment_method` enum in the migration.

5. **Add Validation Rules** (if needed)

Update `ProcessPaymentRequest.php` to include validation rules for your gateway's required fields.

That's it! The new gateway will automatically be available through the API.

## Testing

### Run all tests

```bash
php artisan test
```

### Run specific test suites

```bash
# Feature tests
php artisan test --testsuite=Feature

# Unit tests
php artisan test --testsuite=Unit
```

### Test Scenarios for Payment Simulation

The simulated gateways support various test scenarios:

**Credit Card:**
- Card ending in `0000`: Simulates declined card
- Card ending in `1111`: Simulates pending verification
- Any other valid card: Successful payment

**PayPal:**
- Email containing `fail@`: Simulates failed payment
- Email containing `pending@`: Simulates pending approval
- Any other email: Successful payment

**Stripe:**
- Token starting with `tok_fail`: Simulates failed payment
- Token starting with `tok_3ds`: Simulates 3D Secure required
- Any other token: Successful payment

**Bank Transfer:**
- Always returns pending status (requires manual confirmation)

## Postman Collection

Import `postman_collection.json` into Postman for a complete API testing environment with:
- All endpoints documented
- Example requests and responses
- Automatic token management
- Environment variables

## Configuration

### JWT Settings

Configure JWT settings in `config/jwt.php`:

```php
'ttl' => env('JWT_TTL', 60),           // Token lifetime in minutes
'refresh_ttl' => env('JWT_REFRESH_TTL', 20160), // Refresh token lifetime
```

### Payment Gateway Credentials

The local demo simulates gateway behavior. Do not provide live credentials or real payment details.

```env
# Stripe
STRIPE_KEY=your_stripe_key
STRIPE_SECRET=your_stripe_secret

# PayPal
PAYPAL_CLIENT_ID=your_paypal_client_id
PAYPAL_CLIENT_SECRET=your_paypal_client_secret
PAYPAL_MODE=sandbox

# Bank Transfer
BANK_TRANSFER_BANK_NAME="Your Bank"
BANK_TRANSFER_ACCOUNT_NUMBER=1234567890
BANK_TRANSFER_ACCOUNT_NAME="Your Company"
```

## API Response Format

### Success Response

```json
{
    "success": true,
    "message": "Operation completed successfully",
    "data": { ... }
}
```

### Error Response

```json
{
    "success": false,
    "message": "Error description"
}
```

### Validation Error Response

```json
{
    "message": "The given data was invalid.",
    "errors": {
        "field_name": ["Error message"]
    }
}
```

### Paginated Response

```json
{
    "success": true,
    "data": [...],
    "meta": {
        "current_page": 1,
        "last_page": 5,
        "per_page": 15,
        "total": 75
    }
}
```

## License

This project is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
