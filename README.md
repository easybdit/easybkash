<p align="center"><img src="assets/banner.svg" alt="EasyBkash: bKash payments for Laravel" width="100%"></p>

# EasyBkash: bKash Payment Gateway for Laravel (PGW Checkout, Refund, Auto-pay, Multi-merchant)

[![Latest Version on Packagist](https://img.shields.io/packagist/v/easybdit/easybkash.svg)](https://packagist.org/packages/easybdit/easybkash)
[![Total Downloads](https://img.shields.io/packagist/dt/easybdit/easybkash.svg)](https://packagist.org/packages/easybdit/easybkash)
[![Tests](https://github.com/easybdit/easybkash/actions/workflows/tests.yml/badge.svg)](https://github.com/easybdit/easybkash/actions/workflows/tests.yml)
[![License: MIT](https://img.shields.io/badge/license-MIT-green.svg)](LICENSE)
[![PHP](https://img.shields.io/badge/PHP-8.2%2B-777bb4.svg)](https://www.php.net)
[![Donate](https://img.shields.io/badge/donate-easyit.com.bd-ff5e5b.svg)](https://easyit.com.bd/donate)
[![Laravel](https://img.shields.io/badge/Laravel-11%20%7C%2012%20%7C%2013-ff2d20.svg)](https://laravel.com)

**বাংলায় পড়ুন (Read in Bangla): [docs/README.bn.md](docs/README.bn.md)**

**EasyBkash** is a Laravel package to accept **bKash payments in Bangladesh** (বিকাশ পেমেন্ট গেটওয়ে). It wraps the **bKash PGW tokenized checkout API**: **Regular Checkout (URL)**, query payment, search transaction, **refund** and **tokenized agreements (auto-pay / recurring payments)**.
One small client; use the `.env` account, or build a client for **any number of merchant accounts** (for SaaS / reseller / multi-vendor platforms where each customer has their own bKash merchant account).

**Keywords:** bKash Laravel, bKash payment gateway Laravel, bKash integration, bKash tokenized checkout, bKash PGW API, bKash refund API, bKash agreement / recurring payment, Bangladesh payment gateway, Laravel multi-merchant payments.

Independent open-source package for the bKash PGW API, built and supported by EasyIT. Support is on [GitHub issues](https://github.com/easybdit/easybkash/issues).

## How it works

<p align="center"><img src="assets/flow.svg" alt="Payment flow: your site, bKash page, your callback, executePayment, mark paid" width="100%"></p>

New here? Jump to the [quick start](#quick-start-5-steps) or the [beginner guide](docs/GETTING-STARTED.md).

## Table of contents

- [Why EasyBkash](#why-easybkash)
- [Why trust it?](#why-trust-it)
- [Features](#features)
- [Quick start](#quick-start-5-steps) · [Beginner guide](docs/GETTING-STARTED.md)
- [Install](#install)
- [Regular Checkout flow](#regular-checkout-url-the-whole-flow)
- [API reference](#api-reference)
- [Error handling](#error-handling)
- [Configuration](#configuration)
- [Several merchant accounts](#several-merchant-accounts-saas--resellers)
- [Testing your code](#testing-your-own-code)
- [Security](#security)
- [FAQ](#faq)
- [Contributing](#contributing) · [Changelog](CHANGELOG.md) · [License](#license)

## Why EasyBkash

- **Small and readable**: one client class, no hidden magic, easy to audit before you handle money.
- **Safe by default**: verified payments, strict input checks, secrets never printed, redirects only to bKash.
- **Built for SaaS**: any number of merchant accounts, each with its own cached token.
- **Developer friendly**: Facade or dependency injection, typed methods, clear exceptions, `Http::fake()` support, a copy-paste [beginner guide](docs/GETTING-STARTED.md).

## Why trust it?

Money code should be easy to check, so here is what you can verify yourself:

| Claim | How to check it |
|---|---|
| Small and readable | 6 small source files in [src/](src/), no hidden dependencies beyond Laravel |
| Tested | 22 tests, 50 assertions in [tests/](tests/), run on PHP 8.2 to 8.4 in CI (see the Tests badge) |
| Never trusts the browser | `executePayment()` verifies amount, invoice and transaction status; see the [Security](#security) section |
| Secrets stay secret | `Account` hides them in `dd()` and logs and refuses serialization; covered by tests |
| Safe redirects only | the customer is sent only to HTTPS pages on bKash domains |
| Clear about its limits | the [Status](#status) table says exactly what was and was not tried against bKash's real servers |
| Private security reports | see [SECURITY.md](SECURITY.md) |

Run the tests yourself: `composer install && vendor/bin/phpunit`.

## Features

- bKash **Regular Checkout (URL)** flow: create, redirect, execute, verify
- **Refund** (full or partial), **query payment**, **search transaction**
- **Agreements** (tokenized auto-pay): create, execute, charge without customer action, cancel
- **Multi-merchant**: one client per merchant account, tokens cached separately
- Sandbox and production switch with one `.env` value
- Clean `BKashException` errors, Facade, auto-discovery, no extra dependencies

## Try it in 2 minutes (demo checkout)

```bash
php artisan vendor:publish --tag=easybkash-example
```

Add `require __DIR__ . '/easybkash.php';` to `routes/web.php`, keep `BKASH_SANDBOX=true`, and open `/easybkash`. It publishes a small controller, throttled routes and a pay page that show the safe flow (server-side amount, one-time callback, `executePayment()` with your own amount and invoice). Delete them before going live.

Want to test against the **real bKash sandbox** from the terminal? See `tools/sandbox-check.php` (create, execute, query, search, refund; credentials from environment variables, sandbox only).

## Requirements

- PHP 8.2+, Laravel 11 / 12 / 13
- Amounts are in **taka** (`500`, `'500.00'`), never paisa
- The access token is cached **per merchant account**, and replaced once automatically if bKash refuses it
- Every bKash error becomes a `BKashException` with `->statusCode` and `->response`
- Tested with Laravel's HTTP fake: no network, no real money

## Status

| Part | Tested |
|---|---|
| Token, create / execute / query payment, refund, agreements | Unit tests with Laravel's HTTP fake (request shape, amount in taka, headers, token cache, errors) |
| Checkout payments (create, execute) | Tried with real bKash transactions in a real project by the maintainers |
| Refund, searchTransaction, agreements | Not yet run against bKash's servers; please test them with your own sandbox credentials before relying on them |

Laravel 13 / PHP 8.5 are tested here; the CI matrix covers PHP 8.2 to 8.4 (Laravel 11 to 13). Found a difference from bKash's current API docs? Please open an issue.

**New to Laravel or bKash? Follow the full step-by-step guide with copy-paste code: [docs/GETTING-STARTED.md](docs/GETTING-STARTED.md).**

## Quick start (5 steps)

1. `composer require easybdit/easybkash`
2. Put the four bKash credentials in `.env` (see below). Start with `BKASH_SANDBOX=true`.
3. Add the two routes from the checkout flow below (create payment, callback).
4. Test with bKash's sandbox wallet, then check your order is marked paid only after `executePayment()` succeeds.
5. Go live: `BKASH_SANDBOX=false`, production credentials, HTTPS callback URL, and ask bKash to whitelist your server IP.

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
        // Pass YOUR amount and invoice: it throws when bKash's answer does not match (never trust the browser)
        $r = EasyBkash::executePayment($request->query('paymentID'), $order->total, $order->number);
    } catch (BKashException $e) {
        report($e);   // $e->statusCode, $e->response
        return redirect()->route('orders.show', $order)->with('error', 'Payment could not be confirmed.');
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

## API reference

All methods are on the `EasyBkash` facade (default `.env` account) or on any client from `EasyBkash::forAccount([...])`. Amounts are **taka**.

| Method | What it does | Returns |
|---|---|---|
| `createPayment($amount, $invoice, $callbackUrl, $payerReference = '1', $extra = [])` | Start a Regular Checkout payment | array with `paymentID`, `bkashURL` |
| `executePayment($paymentID, $expectedAmount = null, $expectedInvoice = null)` | Finish the payment after `status=success`; optionally verify amount and invoice | array with `trxID`, `amount`, `merchantInvoiceNumber` |
| `queryPayment($paymentID)` | Current state of a payment | array |
| `searchTransaction($trxID)` | Find a transaction | array |
| `refund($paymentID, $trxID, $amount, $reason = 'Refund', $sku = 'refund')` | Full or partial refund | array |
| `createAgreement($phone, $callbackUrl)` | Ask the customer for auto-pay consent | array with `paymentID`, `bkashURL` |
| `executeAgreement($paymentID)` | Finish the agreement | array with `agreementID` |
| `createAgreementPayment($agreementID, $amount, $invoice, $callbackUrl)` | Charge an agreement (then call `executePayment`) | `paymentID` string |
| `cancelAgreement($agreementID)` | Cancel an agreement | array |
| `forAccount(array\|Account $account)` | Client for another merchant account | `Client` |
| `isConfigured()` | `true` when all four credentials exist | bool |

## Error handling

```php
use EasyBkash\BKashException;

try {
    $r = EasyBkash::executePayment($paymentID, $order->total, $order->number);
} catch (BKashException $e) {
    $e->getMessage();   // readable reason
    $e->statusCode;     // bKash status code, e.g. "2023" (or null for network/HTTP errors)
    $e->response;       // the raw bKash answer (array) or null
} catch (\InvalidArgumentException $e) {
    // you passed something invalid (amount, id, callback URL): fix your code
}
```

## Configuration

Publish with `php artisan vendor:publish --tag=easybkash-config`, then edit `config/easybkash.php`:

| Key | `.env` | Default | Meaning |
|---|---|---|---|
| `sandbox` | `BKASH_SANDBOX` | `true` | `true` = bKash sandbox, `false` = live |
| `app_key`, `app_secret`, `username`, `password` | `BKASH_APP_KEY`, `BKASH_APP_SECRET`, `BKASH_USERNAME`, `BKASH_PASSWORD` | none | Your bKash PGW credentials |
| `version` | `BKASH_VERSION` | `v1.2.0-beta` | API version in the URL |
| `token_ttl` | none | `3500` | Seconds a token is cached |
| `timeout` | none | `30` | HTTP timeout in seconds |
| `allowed_redirect_hosts` | none | `bka.sh`, `bkash.com` | Domains the customer may be redirected to |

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

## FAQ

**How do I integrate bKash in Laravel?** Install with `composer require easybdit/easybkash`, add the four bKash credentials to `.env`, then follow the checkout flow above.

**Does it support bKash sandbox and live mode?** Yes. `BKASH_SANDBOX=true` for sandbox, `false` for production.

**Can I use different bKash merchant accounts per customer?** Yes, with `EasyBkash::forAccount([...])`.

**Does it support bKash refund and recurring (auto-pay) payments?** Yes: `refund()` and the agreement methods.

**Is this the official bKash package?** No, it is an independent open-source package.

## Security

Built-in protections (all covered by tests):

- **Secrets never leak**: `Account` hides the app secret and password in `var_dump()`/`dd()`/logs and refuses to be serialized (so it cannot end up in a queue payload, cache or session).
- **Verified payments**: `executePayment($paymentID, $expectedAmount, $expectedInvoice)` throws if bKash's amount or invoice number differs from your own record.
- **Safe redirects**: the customer is only sent to an `https://` page on a bKash domain (`allowed_redirect_hosts` in the config); anything else is refused.
- **Strict input**: amounts must be positive taka with at most 2 decimals; ids and invoice numbers allow only letters, digits, `_ - .`; the callback URL must be clean and **HTTPS in live mode**.
- **Hardened HTTP**: TLS verification on, redirects never followed (the token header cannot be forwarded to another host), connect and total timeouts.
- **Token cache** key is a SHA-256 of the whole credential set, per merchant account; tokens are replaced once automatically if bKash refuses them.
- No logging of requests or credentials. No dependency beyond Laravel's own components.

Your side of the job:

- Execute only after `status=success`, and always pass your own amount and invoice to `executePayment()`.
- Make `merchantInvoiceNumber` unique per attempt, and mark an order paid only once (use a database transaction or unique `trxID` column so a replayed callback cannot pay twice).
- Keep credentials in `.env` or encrypted columns, out of git and logs. Rotate them if they were ever exposed.
- Serve your site over HTTPS, and keep Laravel and this package updated (`composer audit`).

Found a vulnerability? Please report it privately, see [SECURITY.md](SECURITY.md).

## Contributing

Bug reports and pull requests are welcome.

```bash
git clone https://github.com/easybdit/easybkash.git
cd easybkash
composer install
vendor/bin/phpunit
```

Please add a test for every change, keep the public API backward compatible, and never include real credentials. Security issues: see [SECURITY.md](SECURITY.md).

## Support

Open an [issue](https://github.com/easybdit/easybkash/issues). Package for bKash payments in Laravel, built and maintained by [easybdit](https://github.com/easybdit).

## Support the project

EasyBkash is free and open source. If it saves you time or earns you money, please consider a donation: **[https://easyit.com.bd/donate](https://easyit.com.bd/donate)**. Thank you!

## License

MIT. See [LICENSE](LICENSE).

## Originality and trademarks

EasyBkash is written from scratch by EasyIT against bKash's public API documentation. It contains no code copied from other bKash packages. It is an independent project: "bKash" and its logo are trademarks of their owner, used here only to say what the package works with. The package does not ship any bKash logo or artwork.

