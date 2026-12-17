# EasyBkash

bKash **PGW tokenized checkout** for Laravel: **Regular Checkout (URL)**, query, search, refund and tokenized agreements (auto-pay).
One small client; use the `.env` account, or build a client for **any number of merchant accounts** (for SaaS / reseller platforms where each customer has their own bKash merchant account).

> Unofficial package. Not made, endorsed or supported by bKash. "bKash" is a trademark of its owner.

- PHP 8.2+, Laravel 11 / 12 / 13
- Amounts are in **taka** (`500`, `'500.00'`), never paisa
- The access token is cached **per merchant account**, and replaced once automatically if bKash refuses it
- Every bKash error becomes a `BKashException` with `->statusCode` and `->response`
- Tested with Laravel's HTTP fake: no network, no real money

## Status

| Part | Tested |
|---|---|
| Token, create / execute / query payment, refund, agreements | Unit tests with Laravel's HTTP fake (request shape, amount in taka, headers, token cache, errors) |
| Real bKash sandbox | Run one test payment with your own sandbox credentials before going live; refund, searchTransaction and agreements were not yet run against bKash's servers |

Laravel 13 / PHP 8.5 are tested here; the CI matrix covers PHP 8.2 to 8.4 (Laravel 11 to 13). Found a difference from bKash's current API docs? Please open an issue.

## Install

```bash
composer require easybdit/easybkash
php artisan vendor:publish --tag=easybkash-config   # optional
```

`.env` (the four values bKash sends you when your PGW service is ready):

```
BKASH_SANDBOX=true
BKASH_APP_KEY=...
BKASH_APP_SECRET=...
BKASH_USERNAME=...
BKASH_PASSWORD=...
```

Never commit these. For going live set `BKASH_SANDBOX=false` with your production credentials, and ask bKash to whitelist your **server's outgoing IP** and your **callback URL's domain** (bKash does this for production).

## Regular Checkout (URL): the whole flow

```php
use EasyBkash\Facades\EasyBkash;
use EasyBkash\BKashException;

// 1. Create the payment and send the customer to bKash
Route::post('/pay/{order}', function (Order $order) {
    $r = EasyBkash::createPayment(
        amount: $order->total,                 // taka
        merchantInvoiceNumber: $order->number, // your unique reference
        callbackUrl: route('bkash.callback'),
        payerReference: (string) $order->customer_id,
    );

    $order->update(['bkash_payment_id' => $r['paymentID']]);

    return redirect()->away($r['bkashURL']);
});

// 2. bKash sends the customer back: ?paymentID=..&status=success|failure|cancel
Route::get('/bkash/callback', function (Request $request) {
    $order = Order::where('bkash_payment_id', $request->query('paymentID'))->firstOrFail();

    if ($request->query('status') !== 'success') {
        return redirect()->route('orders.show', $order)->with('error', 'Payment was not completed.');
    }

    try {
        $r = EasyBkash::executePayment($request->query('paymentID'));
    } catch (BKashException $e) {
        report($e);   // $e->statusCode, $e->response
        return redirect()->route('orders.show', $order)->with('error', 'Payment could not be confirmed.');
    }

    // 3. ALWAYS check the amount before marking paid
    if (abs((float) $r['amount'] - (float) $order->total) > 0.01) {
        return redirect()->route('orders.show', $order)->with('error', 'Amount mismatch, contact support.');
    }

    $order->markPaid(trx: $r['trxID']);

    return redirect()->route('orders.show', $order)->with('success', 'Paid. Transaction ' . $r['trxID']);
});
```

If the customer's browser never comes back, ask bKash: `EasyBkash::queryPayment($paymentID)`.

## Other calls

```php
EasyBkash::queryPayment($paymentID);                       // status of a payment
EasyBkash::searchTransaction($trxID);                      // find by trxID
EasyBkash::refund($paymentID, $trxID, 100.50, 'reason');   // full or partial refund

// Agreements (auto-pay). Needs the agreement product enabled by bKash.
$a = EasyBkash::default()->createAgreement($phone, route('bkash.agreement.callback'));   // redirect to $a['bkashURL']
$d = EasyBkash::default()->executeAgreement($paymentID);                                 // $d['agreementID']
$id = EasyBkash::default()->createAgreementPayment($agreementID, 30, 'INV-9', route('bkash.callback'));
EasyBkash::executePayment($id);                                                          // charge, no customer action
EasyBkash::default()->cancelAgreement($agreementID);
```

## Several merchant accounts (SaaS / resellers)

```php
$client = EasyBkash::forAccount([
    'app_key' => $shop->bkash_key, 'app_secret' => $shop->bkash_secret,
    'username' => $shop->bkash_user, 'password' => $shop->bkash_pass,
    'sandbox' => $shop->bkash_sandbox,
]);

if ($client->isConfigured()) {           // false when any of the four is missing
    $r = $client->createPayment(500, 'INV-1', route('bkash.callback'));
}
```

The callback must execute the payment with the **same account** that created it, so store which account a payment belongs to. Store the secret and password encrypted (`Crypt::encryptString`) and never send them back to the browser.

## Testing your own code

The client uses Laravel's HTTP client, so `Http::fake()` works:

```php
Http::fake([
    '*/token/grant'      => Http::response(['statusCode' => '0000', 'id_token' => 'T']),
    '*/checkout/create'  => Http::response(['statusCode' => '0000', 'paymentID' => 'TR1', 'bkashURL' => 'https://pay.test/TR1']),
    '*/checkout/execute' => Http::response(['statusCode' => '0000', 'trxID' => 'X1', 'amount' => '500.00']),
]);
```

Run this package's tests: `composer install && vendor/bin/phpunit`.

## Security notes

- Execute only after `status=success`, then compare the amount with your own record. Never trust the browser's query string for the amount.
- Make `merchantInvoiceNumber` unique per attempt.
- Keep credentials in `.env` or encrypted columns, out of git and logs.

## License

MIT. See [LICENSE](LICENSE).
