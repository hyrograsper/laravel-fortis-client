# Laravel Fortis Client

A typed Laravel client for the [Fortis](https://fortis.tech) payments API.
It is a pure API client: no database, no UI and no e-commerce framework.

> **Status: alpha.** The API will change before 1.0. Pin an exact version.

## Requirements

- PHP 8.4+
- Laravel 12 or 13

## Installation

```bash
composer require hyrograsper/laravel-fortis-client
php artisan vendor:publish --tag=fortis-client-config
```

## Configuration

Set your credentials in the environment:

```dotenv
FORTIS_ENVIRONMENT=sandbox
FORTIS_USER_ID=
FORTIS_USER_API_KEY=
FORTIS_DEVELOPER_ID=
FORTIS_LOCATION_ID=
FORTIS_PRODUCT_TRANSACTION_ID=
```

Timeouts, retries and debug logging are documented in `config/fortis.php`.
Debug logging records the method, path and status only, never headers or bodies.

## Usage

```php
use Hyrograsper\Fortis\Enums\ElementsAction;
use Hyrograsper\Fortis\Facades\Fortis;

$token = Fortis::createClientToken(amount: 1500, action: ElementsAction::AuthOnly);

$transaction = Fortis::getTransaction($transactionId);

if ($transaction->isSuccessful()) {
    Fortis::captureTransaction($transactionId, amount: 1500);
}

Fortis::refundTransaction($transactionId, amount: 500);
```

Amounts are integers in the smallest currency unit. Every operation is also an
action you can resolve from the container, for example
`app(GetTransaction::class)->handle($id)`.

Failed requests throw `FortisApiException`, which carries the HTTP status, the
decoded error body and a `kind` (`Privilege` for 403, `Validation` for 422, and so on).

## Testing

```bash
composer check
```

## License

MIT. See [LICENSE.md](LICENSE.md).
