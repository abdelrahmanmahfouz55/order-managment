# Order & Payment Management API

A Laravel 11 REST API for managing orders and payments with JWT authentication and an extensible payment gateway system.

---

## Tech Stack

- **PHP** 8.2 / **Laravel** 11
- **Authentication**: `tymon/jwt-auth`
- **Database**: SQLite (default) — easily switched to MySQL/PostgreSQL via `.env`
- **Testing**: PHPUnit (51 tests, 160 assertions)

---

## Setup Instructions

### 1. Clone & install dependencies

```bash
cd order-payment-api
composer install
```

### 2. Configure environment

```bash
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
```

Edit `.env` to set your database connection and payment gateway credentials:

```env
DB_CONNECTION=sqlite         # or mysql/pgsql

CREDIT_CARD_API_KEY=your_key
CREDIT_CARD_SECRET=your_secret
PAYPAL_CLIENT_ID=your_client_id
PAYPAL_CLIENT_SECRET=your_secret
STRIPE_KEY=your_key
STRIPE_SECRET=your_secret
```

### 3. Run migrations

```bash
php artisan migrate
```

### 4. Start the development server

```bash
php artisan serve
# API available at http://localhost:8000/api
```

### 5. Run tests

```bash
php artisan test
```

---

## API Endpoints

All protected endpoints require the `Authorization: Bearer <token>` header.

### Authentication

| Method | Endpoint             | Description          | Auth |
|--------|----------------------|----------------------|------|
| POST   | `/api/auth/register` | Register a new user  | No   |
| POST   | `/api/auth/login`    | Login and get token  | No   |
| GET    | `/api/auth/me`       | Get current user     | Yes  |
| POST   | `/api/auth/refresh`  | Refresh JWT token    | Yes  |
| POST   | `/api/auth/logout`   | Logout               | Yes  |

### Orders

| Method | Endpoint           | Description                               | Auth |
|--------|--------------------|-------------------------------------------|------|
| GET    | `/api/orders`      | List orders (filter: `?status=confirmed`) | Yes  |
| POST   | `/api/orders`      | Create order                              | Yes  |
| GET    | `/api/orders/{id}` | Get order details                         | Yes  |
| PUT    | `/api/orders/{id}` | Update order                              | Yes  |
| DELETE | `/api/orders/{id}` | Delete order (no payments only)           | Yes  |

### Payments

| Method | Endpoint                    | Description                | Auth |
|--------|-----------------------------|----------------------------|------|
| GET    | `/api/payments/gateways`    | List available gateways    | Yes  |
| GET    | `/api/payments`             | List all your payments     | Yes  |
| POST   | `/api/payments`             | Process a payment          | Yes  |
| GET    | `/api/payments/{id}`        | Get payment details        | Yes  |
| GET    | `/api/orders/{id}/payments` | List payments for an order | Yes  |

---

## Business Rules

- **Payments** can only be processed for orders with `status: confirmed`.
- **Orders** cannot be deleted if they have any associated payments.
- Each user can only access their own orders and payments.

---

## Payment Gateway Extensibility

The system uses the **Strategy Pattern** to make payment gateways plug-and-play.

### Architecture

```
app/
├── Contracts/
│   └── PaymentGatewayInterface.php   ← The contract every gateway must implement
├── DTOs/
│   └── PaymentResult.php             ← Value object returned by every gateway
├── Gateways/
│   ├── CreditCardGateway.php
│   ├── PayPalGateway.php
│   └── StripeGateway.php
├── Services/
│   ├── PaymentGatewayManager.php     ← Registry: maps method names to gateways
│   └── PaymentService.php            ← Orchestrates payment processing
└── Providers/
    └── PaymentServiceProvider.php    ← Wires gateways using config/payment.php
```

### Adding a New Payment Gateway (3 steps)

**Step 1** — Create the gateway class in `app/Gateways/`:

```php
<?php

namespace App\Gateways;

use App\Contracts\PaymentGatewayInterface;
use App\DTOs\PaymentResult;
use Illuminate\Support\Str;

class BankTransferGateway implements PaymentGatewayInterface
{
    public function __construct(private readonly string $apiKey) {}

    public function process(float $amount, array $data): PaymentResult
    {
        $transactionId = 'BT-' . strtoupper(Str::random(16));

        return PaymentResult::success($transactionId, [
            'gateway' => $this->getName(),
            'transaction_id' => $transactionId,
            'amount' => $amount,
        ]);
    }

    public function getName(): string
    {
        return 'bank_transfer';
    }
}
```

**Step 2** — Add credentials to `.env` and `config/payment.php`:

```env
# .env
BANK_TRANSFER_API_KEY=your_key
```

```php
// config/payment.php
'bank_transfer' => [
    'api_key' => env('BANK_TRANSFER_API_KEY'),
],
```

**Step 3** — Register it in `app/Providers/PaymentServiceProvider.php`:

```php
$manager->register('bank_transfer', new BankTransferGateway(
    apiKey: config('payment.bank_transfer.api_key'),
));
```

That's it. The new gateway is immediately available via `POST /api/payments` with `"payment_method": "bank_transfer"`. No other files need to change.

---

## Postman Collection

Import `OrderPaymentAPI.postman_collection.json` into Postman.

The collection includes:
- A `{{base_url}}` variable (default: `http://localhost:8000/api`)
- A `{{token}}` variable auto-populated after login/register
- An `{{order_id}}` variable auto-populated after creating an order
- Success and error response examples for every endpoint

---

## Project Structure

```
app/
├── Contracts/PaymentGatewayInterface.php
├── DTOs/PaymentResult.php
├── Gateways/           (CreditCard, PayPal, Stripe)
├── Http/
│   ├── Controllers/    (Auth, Order, Payment + base ApiController)
│   ├── Requests/       (validated Form Requests per endpoint)
│   └── Resources/      (API Resources for consistent JSON responses)
├── Models/             (User, Order, OrderItem, Payment)
├── Providers/PaymentServiceProvider.php
└── Services/           (PaymentGatewayManager, PaymentService)

database/
├── factories/          (Order, OrderItem, Payment factories)
└── migrations/

tests/
├── Unit/
│   ├── Gateways/       (per-gateway unit tests)
│   └── Services/       (PaymentGatewayManager tests)
└── Feature/
    ├── Auth/           (registration, login, logout)
    ├── Orders/         (full CRUD + business rules)
    └── Payments/       (all gateways, error cases, auth)
```

---

## Assumptions & Notes

- Payments are **simulated** — no real gateway SDKs are called. Pass `"gateway_data": {"simulate_failure": true}` to test failure paths.
- Soft deletes are used on orders so deleted records remain auditable.
- All list endpoints are paginated. Use `?per_page=N` to control page size.
- The JWT TTL defaults to 60 minutes and is configurable via `JWT_TTL` in `.env`.
