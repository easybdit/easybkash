# Getting started (for beginners): accept your first bKash payment in Laravel

This guide assumes you have a Laravel 11/12/13 app and nothing else. Follow the steps in order. Copy-paste works.

## 0. What you need from bKash

bKash gives you four values when your **PGW (tokenized checkout)** service is ready: `app_key`, `app_secret`, `username`, `password`.
No credentials yet? Ask bKash for **sandbox** credentials first and test with those.

## 1. Install

```bash
composer require easybdit/easybkash
```

## 2. Add credentials to `.env`

```
BKASH_SANDBOX=true
BKASH_APP_KEY=your_app_key
BKASH_APP_SECRET=your_app_secret
BKASH_USERNAME=your_username
BKASH_PASSWORD=your_password
```

Never commit `.env`. Then run `php artisan config:clear`.

## 3. Orders table

```bash
php artisan make:model Order -m
```

In the migration (`database/migrations/..._create_orders_table.php`):

```php
Schema::create('orders', function (Blueprint $table) {
    $table->id();
    $table->decimal('total', 10, 2);                 // taka
    $table->string('status')->default('pending');    // pending | paid
    $table->string('bkash_invoice')->nullable()->unique();
    $table->string('bkash_payment_id')->nullable()->unique();
    $table->string('bkash_trx_id')->nullable()->unique();   // unique = one transaction can pay only one order
    $table->timestamps();
});
```

In `app/Models/Order.php`:

```php
protected $guarded = [];
```

Run `php artisan migrate`.

## 4. The controller

```bash
php artisan make:controller BkashController
```

```php
<?php

namespace App\Http\Controllers;

use App\Models\Order;
use EasyBkash\BKashException;
use EasyBkash\Facades\EasyBkash;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BkashController extends Controller
{
    // Step A: the customer clicks "Pay with bKash"
    public function pay(Order $order)
    {
        abort_if($order->status === 'paid', 403, 'Already paid.');

        // Unique per attempt: letters, digits, "-" "_" "." only
        $invoice = 'ORD' . $order->id . '-' . now()->format('YmdHis');

        try {
            $r = EasyBkash::createPayment(
                amount: $order->total,                       // taka
                merchantInvoiceNumber: $invoice,
                callbackUrl: route('bkash.callback'),        // must be HTTPS in live mode
                payerReference: (string) $order->id,
            );
        } catch (BKashException $e) {
            report($e);
            return back()->with('error', 'Could not start the payment. Please try again.');
        }

        $order->update(['bkash_invoice' => $invoice, 'bkash_payment_id' => $r['paymentID']]);

        return redirect()->away($r['bkashURL']);             // customer goes to bKash
    }

    // Step B: bKash sends the customer back here (?paymentID=..&status=success|failure|cancel)
    public function callback(Request $request)
    {
        $order = Order::where('bkash_payment_id', (string) $request->query('paymentID'))->firstOrFail();

        if ($request->query('status') !== 'success') {
            return redirect()->route('orders.show', $order)->with('error', 'Payment was not completed.');
        }

        if ($order->status === 'paid') {                     // customer refreshed the page
            return redirect()->route('orders.show', $order)->with('success', 'Already paid.');
        }

        try {
            // Your own amount and invoice: throws if bKash's answer does not match
            $r = EasyBkash::executePayment($order->bkash_payment_id, $order->total, $order->bkash_invoice);
        } catch (BKashException $e) {
            report($e);
            return redirect()->route('orders.show', $order)->with('error', 'Payment could not be confirmed.');
        }

        // Mark paid exactly once, even if two requests arrive together
        DB::transaction(function () use ($order, $r) {
            $locked = Order::lockForUpdate()->find($order->id);
            if ($locked->status !== 'paid') {
                $locked->update(['status' => 'paid', 'bkash_trx_id' => $r['trxID']]);
            }
        });

        return redirect()->route('orders.show', $order)->with('success', 'Paid. Transaction ' . $r['trxID']);
    }
}
```

## 5. Routes (`routes/web.php`)

```php
use App\Http\Controllers\BkashController;

Route::post('/pay/{order}', [BkashController::class, 'pay'])->name('bkash.pay')->middleware('auth');
Route::get('/bkash/callback', [BkashController::class, 'callback'])->name('bkash.callback');
```

The callback is a normal `GET` that bKash opens in the customer's browser, so it needs no CSRF exception.
Do not put the callback behind a route that blocks the customer, and do not add a `auth` check that could lose the session.

## 6. The button (Blade)

```blade
<form method="POST" action="{{ route('bkash.pay', $order) }}">
    @csrf
    <button type="submit">Pay {{ $order->total }} BDT with bKash</button>
</form>
```

## 7. Test in sandbox

1. Create an order (for example with `php artisan tinker`: `App\Models\Order::create(['total' => 10]);`).
2. Open the page with the button and click it. You are sent to bKash's sandbox page.
3. Pay with bKash's **sandbox test wallet** (bKash gives test numbers and the OTP/PIN with the sandbox credentials).
4. You come back to `/bkash/callback` and the order becomes `paid`.

Local testing: bKash must reach your callback URL in the customer's browser, which works on `http://localhost` in sandbox mode. Live mode needs a public **HTTPS** domain.

## 8. Go live checklist

- [ ] `BKASH_SANDBOX=false` and the **production** credentials
- [ ] Site on **HTTPS**; the callback route is a public HTTPS URL
- [ ] bKash has whitelisted your **server's outgoing IP** and your **callback domain**
- [ ] `.env` is not in git; `APP_DEBUG=false`
- [ ] You tested one small real payment and one refund

## 9. Refund

```php
EasyBkash::refund($order->bkash_payment_id, $order->bkash_trx_id, 100.50, 'Customer returned item');
```

## Common problems

| Problem | Fix |
|---|---|
| `bKash token/grant request failed` | Wrong credentials, or sandbox credentials with `BKASH_SANDBOX=false` (or the reverse). Run `php artisan config:clear`. |
| `Invalid amount` | Use a positive number in taka with at most 2 decimals. |
| `The callback URL must use HTTPS in live mode` | Use your HTTPS domain in `APP_URL`. |
| Payment OK at bKash but order not paid | The customer closed the browser. Call `EasyBkash::queryPayment($paymentID)` from a scheduled job to settle pending orders. |
| `paid amount does not match` | Your order total changed after the payment started. Start a new payment. |

More: [README](../README.md) · [Security](../SECURITY.md)
