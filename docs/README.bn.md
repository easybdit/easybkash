# EasyBkash: Laravel-এর জন্য বিকাশ (bKash) পেমেন্ট গেটওয়ে

<p align="center"><img src="../assets/banner.svg" alt="EasyBkash" width="100%"></p>

[English README](../README.md) · [বিগিনার গাইড (English)](GETTING-STARTED.md)

[![Latest Version on Packagist](https://img.shields.io/packagist/v/easybdit/easybkash.svg)](https://packagist.org/packages/easybdit/easybkash)
[![Total Downloads](https://img.shields.io/packagist/dt/easybdit/easybkash.svg)](https://packagist.org/packages/easybdit/easybkash)
[![License: MIT](https://img.shields.io/badge/license-MIT-green.svg)](../LICENSE)

**EasyBkash** একটি Laravel প্যাকেজ, যা দিয়ে আপনার ওয়েবসাইটে **বিকাশ পেমেন্ট** (bKash payment) নেওয়া যায়। এটি বিকাশের **PGW Tokenized Checkout API** ব্যবহার করে: **Regular Checkout (URL)**, পেমেন্ট কোয়েরি, ট্রানজেকশন সার্চ, **রিফান্ড** এবং **এগ্রিমেন্ট (অটো-পে / রিকারিং পেমেন্ট)**।

ছোট ও সহজ একটি ক্লায়েন্ট: `.env`-এর অ্যাকাউন্ট ব্যবহার করুন, অথবা **যতগুলো ইচ্ছা মার্চেন্ট অ্যাকাউন্টের** জন্য আলাদা ক্লায়েন্ট বানান (SaaS, রিসেলার বা মাল্টি-ভেন্ডর প্ল্যাটফর্মের জন্য, যেখানে প্রত্যেক কাস্টমারের নিজস্ব বিকাশ মার্চেন্ট অ্যাকাউন্ট থাকে)।

বিকাশ PGW API-র জন্য একটি স্বাধীন ওপেন-সোর্স প্যাকেজ, EasyIT তৈরি ও সাপোর্ট করে। সাপোর্টের জন্য [GitHub issues](https://github.com/easybdit/easybkash/issues)।

## কীভাবে কাজ করে

<p align="center"><img src="../assets/flow.svg" alt="Payment flow" width="100%"></p>

নতুন? সরাসরি [দ্রুত শুরু](#দ্রুত-শুরু-৫-ধাপ) দেখুন।

## সূচিপত্র

- [কেন EasyBkash](#কেন-easybkash)
- [কেন বিশ্বাস করবেন](#কেন-বিশ্বাস-করবেন)
- [ফিচার](#ফিচার)
- [প্রয়োজনীয়তা](#প্রয়োজনীয়তা)
- [দ্রুত শুরু](#দ্রুত-শুরু-৫-ধাপ)
- [ইনস্টল](#ইনস্টল)
- [Regular Checkout: পুরো ফ্লো](#regular-checkout-url-পুরো-ফ্লো)
- [অন্যান্য কল](#অন্যান্য-কল)
- [এরর হ্যান্ডলিং](#এরর-হ্যান্ডলিং)
- [কনফিগারেশন](#কনফিগারেশন)
- [একাধিক মার্চেন্ট অ্যাকাউন্ট](#একাধিক-মার্চেন্ট-অ্যাকাউন্ট-saas--রিসেলার)
- [নিরাপত্তা](#নিরাপত্তা)
- [সাধারণ প্রশ্ন (FAQ)](#সাধারণ-প্রশ্ন-faq)
- [সাপোর্ট ও ডোনেশন](#সাপোর্ট-ও-ডোনেশন)

## কেন EasyBkash

- **ছোট ও পড়ার মতো কোড**: একটি ক্লায়েন্ট ক্লাস, কোনো লুকানো জাদু নেই। টাকা-পয়সার কোড হওয়ায় নিজে পড়ে যাচাই করা সহজ।
- **ডিফল্টভাবেই নিরাপদ**: পেমেন্ট যাচাই করা হয়, ইনপুট কড়াভাবে চেক হয়, সিক্রেট কখনো প্রিন্ট হয় না, রিডাইরেক্ট শুধু বিকাশের ডোমেইনে যায়।
- **SaaS-এর জন্য তৈরি**: যেকোনো সংখ্যক মার্চেন্ট অ্যাকাউন্ট, প্রতিটির টোকেন আলাদাভাবে ক্যাশ হয়।
- **ডেভেলপার-বান্ধব**: Facade বা Dependency Injection, পরিষ্কার এক্সেপশন, `Http::fake()` সাপোর্ট।

## কেন বিশ্বাস করবেন

টাকা-পয়সার কোড নিজে যাচাই করা সহজ হওয়া উচিত। আপনি নিজেই যা দেখে নিতে পারবেন:

- **ছোট ও পড়ার মতো**: [src/](../src/) ফোল্ডারে মাত্র ৬টি ছোট ফাইল, Laravel ছাড়া বাড়তি ডিপেন্ডেন্সি নেই।
- **টেস্ট করা**: [tests/](../tests/)-এ ২২টি টেস্ট, ৫০টি assertion, CI-তে PHP 8.2 থেকে 8.4-এ চলে।
- **ব্রাউজারকে বিশ্বাস করে না**: `executePayment()` amount, invoice ও ট্রানজেকশনের অবস্থা যাচাই করে।
- **সিক্রেট ফাঁস হয় না**: `dd()` ও লগে লুকানো থাকে, সিরিয়ালাইজ করা যায় না।
- **নিরাপদ রিডাইরেক্ট**: কাস্টমারকে শুধু বিকাশের HTTPS ডোমেইনে পাঠানো হয়।
- **সীমাবদ্ধতা পরিষ্কার**: কী কী বিকাশের আসল স্যান্ডবক্সে চালানো হয়েছে আর কী হয়নি, তা [English README](../README.md)-র Status টেবিলে লেখা আছে।
- **গোপনে নিরাপত্তা রিপোর্ট**: দেখুন [SECURITY.md](../SECURITY.md)।

নিজে টেস্ট চালান: `composer install && vendor/bin/phpunit`।

## ফিচার

- বিকাশ **Regular Checkout (URL)** ফ্লো: তৈরি করুন, রিডাইরেক্ট করুন, execute করুন, যাচাই করুন
- **রিফান্ড** (পুরো বা আংশিক), **পেমেন্ট কোয়েরি**, **ট্রানজেকশন সার্চ**
- **এগ্রিমেন্ট** (টোকেনাইজড অটো-পে): তৈরি, execute, কাস্টমারের কোনো কাজ ছাড়াই চার্জ, বাতিল
- **মাল্টি-মার্চেন্ট**: প্রতি মার্চেন্ট অ্যাকাউন্টের জন্য একটি ক্লায়েন্ট
- একটিমাত্র `.env` মান দিয়ে স্যান্ডবক্স ও লাইভ মোড বদল
- পরিষ্কার `BKashException`, Facade, অটো-ডিসকভারি, বাড়তি কোনো ডিপেন্ডেন্সি নেই

## প্রয়োজনীয়তা

- PHP 8.2+, Laravel 11 / 12 / 13
- অ্যামাউন্ট **টাকায়** দিন (`500`, `'500.00'`), পয়সায় নয়
- অ্যাক্সেস টোকেন **প্রতি মার্চেন্ট অ্যাকাউন্টে** ক্যাশ হয়, আর বিকাশ টোকেন ফিরিয়ে দিলে একবার নিজে থেকেই নতুন টোকেন নেওয়া হয়
- বিকাশের প্রতিটি এরর `BKashException` হয়ে আসে, সাথে `->statusCode` ও `->response` থাকে

> চেকআউট পেমেন্ট (create ও execute) রক্ষণাবেক্ষণকারীরা একটি আসল প্রজেক্টে বিকাশের প্রকৃত ট্রানজেকশন দিয়ে চালিয়ে দেখেছেন। রিফান্ড, searchTransaction ও এগ্রিমেন্ট এখনো বিকাশের আসল সার্ভারের বিরুদ্ধে চালানো হয়নি। লাইভে যাওয়ার আগে নিজের স্যান্ডবক্স ক্রেডেনশিয়াল দিয়ে অন্তত একটি টেস্ট পেমেন্ট চালিয়ে দেখুন। বিকাশের বর্তমান API ডকুমেন্টের সাথে কোনো পার্থক্য পেলে অনুগ্রহ করে [issue](https://github.com/easybdit/easybkash/issues) খুলুন।

## দ্রুত শুরু (৫ ধাপ)

1. `composer require easybdit/easybkash`
2. বিকাশের চারটি ক্রেডেনশিয়াল `.env` ফাইলে দিন (নিচে দেখুন)। শুরুতে `BKASH_SANDBOX=true` রাখুন।
3. নিচের ফ্লো থেকে দুটি রুট যোগ করুন (পেমেন্ট তৈরি ও callback)।
4. বিকাশের স্যান্ডবক্স ওয়ালেট দিয়ে টেস্ট করুন। `executePayment()` সফল হওয়ার পরেই অর্ডার "paid" হচ্ছে কি না দেখুন।
5. লাইভে যান: `BKASH_SANDBOX=false`, প্রোডাকশন ক্রেডেনশিয়াল, HTTPS callback URL, আর বিকাশকে আপনার সার্ভারের IP হোয়াইটলিস্ট করতে বলুন।

## ইনস্টল

```bash
composer require easybdit/easybkash
php artisan vendor:publish --tag=easybkash-config   # ঐচ্ছিক
```

`.env` (আপনার PGW সার্ভিস প্রস্তুত হলে বিকাশ এই চারটি মান পাঠায়):

```
BKASH_SANDBOX=true
BKASH_APP_KEY=...
BKASH_APP_SECRET=...
BKASH_USERNAME=...
BKASH_PASSWORD=...
```

এগুলো কখনো git-এ কমিট করবেন না। লাইভে যেতে `BKASH_SANDBOX=false` দিন এবং প্রোডাকশন ক্রেডেনশিয়াল ব্যবহার করুন। বিকাশকে আপনার **সার্ভারের outgoing IP** এবং **callback URL-এর ডোমেইন** হোয়াইটলিস্ট করতে বলুন (প্রোডাকশনের জন্য বিকাশ এটি করে দেয়)।

## Regular Checkout (URL): পুরো ফ্লো

```php
use EasyBkash\Facades\EasyBkash;
use EasyBkash\BKashException;

// ১. পেমেন্ট তৈরি করুন এবং কাস্টমারকে বিকাশে পাঠান
Route::post('/pay/{order}', function (Order $order) {
    $r = EasyBkash::createPayment(
        amount: $order->total,                 // টাকায়
        merchantInvoiceNumber: $order->number, // আপনার ইউনিক রেফারেন্স
        callbackUrl: route('bkash.callback'),
        payerReference: (string) $order->customer_id,
    );

    $order->update(['bkash_payment_id' => $r['paymentID']]);

    return redirect()->away($r['bkashURL']);
});

// ২. বিকাশ কাস্টমারকে ফেরত পাঠায়: ?paymentID=..&status=success|failure|cancel
Route::get('/bkash/callback', function (Request $request) {
    $order = Order::where('bkash_payment_id', $request->query('paymentID'))->firstOrFail();

    if ($request->query('status') !== 'success') {
        return redirect()->route('orders.show', $order)->with('error', 'পেমেন্ট সম্পন্ন হয়নি।');
    }

    try {
        // নিজের amount ও invoice পাস করুন: বিকাশের উত্তর না মিললে এটি exception দেয় (ব্রাউজারকে কখনো বিশ্বাস করবেন না)
        $r = EasyBkash::executePayment($request->query('paymentID'), $order->total, $order->number);
    } catch (BKashException $e) {
        report($e);   // $e->statusCode, $e->response
        return redirect()->route('orders.show', $order)->with('error', 'পেমেন্ট নিশ্চিত করা যায়নি।');
    }

    $order->markPaid(trx: $r['trxID']);

    return redirect()->route('orders.show', $order)->with('success', 'পেমেন্ট সফল। ট্রানজেকশন ' . $r['trxID']);
});
```

কাস্টমারের ব্রাউজার যদি ফিরেই না আসে, তাহলে বিকাশকে জিজ্ঞেস করুন: `EasyBkash::queryPayment($paymentID)`।

## অন্যান্য কল

```php
EasyBkash::queryPayment($paymentID);                       // পেমেন্টের অবস্থা
EasyBkash::searchTransaction($trxID);                      // trxID দিয়ে খুঁজুন
EasyBkash::refund($paymentID, $trxID, 100.50, 'কারণ');     // পুরো বা আংশিক রিফান্ড

// এগ্রিমেন্ট (অটো-পে)। বিকাশকে দিয়ে agreement প্রোডাক্ট চালু করাতে হবে।
$a = EasyBkash::default()->createAgreement($phone, route('bkash.agreement.callback'));   // $a['bkashURL']-এ রিডাইরেক্ট করুন
$d = EasyBkash::default()->executeAgreement($paymentID);                                 // $d['agreementID']
$id = EasyBkash::default()->createAgreementPayment($agreementID, 30, 'INV-9', route('bkash.callback'));
EasyBkash::executePayment($id);                                                          // চার্জ, কাস্টমারের কোনো কাজ ছাড়াই
EasyBkash::default()->cancelAgreement($agreementID);
```

### মেথডের তালিকা

সব মেথড `EasyBkash` Facade-এ (ডিফল্ট `.env` অ্যাকাউন্ট), অথবা `EasyBkash::forAccount([...])` থেকে পাওয়া যেকোনো ক্লায়েন্টে আছে। অ্যামাউন্ট **টাকায়**।

| মেথড | কী করে |
|---|---|
| `createPayment($amount, $invoice, $callbackUrl, $payerReference = '1', $extra = [])` | Regular Checkout পেমেন্ট শুরু করে (`paymentID`, `bkashURL` ফেরত দেয়) |
| `executePayment($paymentID, $expectedAmount = null, $expectedInvoice = null)` | `status=success`-এর পর পেমেন্ট শেষ করে, চাইলে amount ও invoice যাচাই করে |
| `queryPayment($paymentID)` | পেমেন্টের বর্তমান অবস্থা |
| `searchTransaction($trxID)` | ট্রানজেকশন খোঁজে |
| `refund($paymentID, $trxID, $amount, $reason = 'Refund', $sku = 'refund')` | পুরো বা আংশিক রিফান্ড |
| `createAgreement($phone, $callbackUrl)` | অটো-পে-র জন্য কাস্টমারের সম্মতি চায় |
| `executeAgreement($paymentID)` | এগ্রিমেন্ট শেষ করে (`agreementID` ফেরত দেয়) |
| `createAgreementPayment($agreementID, $amount, $invoice, $callbackUrl)` | এগ্রিমেন্টে চার্জ করে (তারপর `executePayment` কল করুন) |
| `cancelAgreement($agreementID)` | এগ্রিমেন্ট বাতিল করে |
| `forAccount(array\|Account $account)` | অন্য মার্চেন্ট অ্যাকাউন্টের ক্লায়েন্ট |
| `isConfigured()` | চারটি ক্রেডেনশিয়াল থাকলে `true` |

## এরর হ্যান্ডলিং

```php
use EasyBkash\BKashException;

try {
    $r = EasyBkash::executePayment($paymentID, $order->total, $order->number);
} catch (BKashException $e) {
    $e->getMessage();   // পড়ার মতো কারণ
    $e->statusCode;     // বিকাশের স্ট্যাটাস কোড, যেমন "2023" (নেটওয়ার্ক/HTTP এরর হলে null)
    $e->response;       // বিকাশের কাঁচা উত্তর (array) বা null
} catch (\InvalidArgumentException $e) {
    // আপনি ভুল কিছু পাঠিয়েছেন (amount, id, callback URL): নিজের কোড ঠিক করুন
}
```

## কনফিগারেশন

`php artisan vendor:publish --tag=easybkash-config` চালিয়ে `config/easybkash.php` এডিট করুন:

| কী | `.env` | ডিফল্ট | অর্থ |
|---|---|---|---|
| `sandbox` | `BKASH_SANDBOX` | `true` | `true` = স্যান্ডবক্স, `false` = লাইভ |
| `app_key`, `app_secret`, `username`, `password` | `BKASH_APP_KEY`, `BKASH_APP_SECRET`, `BKASH_USERNAME`, `BKASH_PASSWORD` | নেই | আপনার বিকাশ PGW ক্রেডেনশিয়াল |
| `version` | `BKASH_VERSION` | `v1.2.0-beta` | URL-এর API ভার্সন |
| `token_ttl` | নেই | `3500` | টোকেন কত সেকেন্ড ক্যাশ থাকবে |
| `timeout` | নেই | `30` | HTTP টাইমআউট (সেকেন্ড) |
| `allowed_redirect_hosts` | নেই | `bka.sh`, `bkash.com` | যেসব ডোমেইনে কাস্টমারকে রিডাইরেক্ট করা যাবে |

## একাধিক মার্চেন্ট অ্যাকাউন্ট (SaaS / রিসেলার)

```php
$client = EasyBkash::forAccount([
    'app_key' => $shop->bkash_key, 'app_secret' => $shop->bkash_secret,
    'username' => $shop->bkash_user, 'password' => $shop->bkash_pass,
    'sandbox' => $shop->bkash_sandbox,
]);

if ($client->isConfigured()) {           // চারটির কোনোটি না থাকলে false
    $r = $client->createPayment(500, 'INV-1', route('bkash.callback'));
}
```

callback-এ পেমেন্টটি **যে অ্যাকাউন্ট দিয়ে তৈরি হয়েছিল সেই একই অ্যাকাউন্ট** দিয়ে execute করতে হবে, তাই কোন পেমেন্ট কোন অ্যাকাউন্টের তা সংরক্ষণ করুন। সিক্রেট ও পাসওয়ার্ড এনক্রিপ্ট করে (`Crypt::encryptString`) রাখুন এবং কখনো ব্রাউজারে ফেরত পাঠাবেন না।

## নিজের কোড টেস্ট করা

ক্লায়েন্টটি Laravel-এর HTTP ক্লায়েন্ট ব্যবহার করে, তাই `Http::fake()` কাজ করে। এতে নেটওয়ার্ক লাগে না, আসল টাকাও খরচ হয় না:

```php
Http::fake([
    '*/token/grant'      => Http::response(['statusCode' => '0000', 'id_token' => 'T']),
    '*/checkout/create'  => Http::response(['statusCode' => '0000', 'paymentID' => 'TR1', 'bkashURL' => 'https://pay.test/TR1']),
    '*/checkout/execute' => Http::response(['statusCode' => '0000', 'trxID' => 'X1', 'amount' => '500.00']),
]);
```

## নিরাপত্তা

ইনবিল্ট সুরক্ষা (সবই টেস্ট দিয়ে যাচাই করা):

- **সিক্রেট ফাঁস হয় না**: `var_dump()`, `dd()` বা লগে app secret ও password লুকানো থাকে, আর `Account` সিরিয়ালাইজ করা যায় না (তাই queue, cache বা session-এ চলে যেতে পারে না)।
- **যাচাই করা পেমেন্ট**: বিকাশের amount বা invoice নম্বর আপনার রেকর্ডের সাথে না মিললে `executePayment()` exception দেয়।
- **নিরাপদ রিডাইরেক্ট**: কাস্টমারকে শুধু বিকাশের ডোমেইনের `https://` পেজে পাঠানো হয়, অন্য কোথাও নয়।
- **কড়া ইনপুট চেক**: অ্যামাউন্ট ধনাত্মক টাকা ও সর্বোচ্চ ২ দশমিক ঘর; id ও invoice-এ শুধু অক্ষর, সংখ্যা ও `_ - .`; লাইভ মোডে callback URL অবশ্যই **HTTPS**।
- **শক্ত HTTP**: TLS verification চালু, redirect অনুসরণ করা হয় না, টাইমআউট সেট করা।
- **টোকেন ক্যাশ কী** হলো পুরো ক্রেডেনশিয়াল সেটের SHA-256, প্রতি মার্চেন্ট অ্যাকাউন্টের জন্য আলাদা।
- রিকোয়েস্ট বা ক্রেডেনশিয়াল লগ করা হয় না। Laravel-এর নিজস্ব কম্পোনেন্ট ছাড়া কোনো ডিপেন্ডেন্সি নেই।

আপনার দিকের কাজ:

- শুধু `status=success` হলেই execute করুন, আর `executePayment()`-এ সবসময় নিজের amount ও invoice দিন।
- প্রতি চেষ্টায় `merchantInvoiceNumber` ইউনিক রাখুন। অর্ডার শুধু একবারই "paid" করুন (ডাটাবেস ট্রানজেকশন বা ইউনিক `trxID` কলাম ব্যবহার করুন, যাতে callback বারবার এলেও দুইবার পেমেন্ট না হয়)।
- ক্রেডেনশিয়াল `.env` বা এনক্রিপ্টেড কলামে রাখুন, git ও লগ থেকে দূরে। ফাঁস হয়ে থাকলে বদলে ফেলুন।
- সাইট HTTPS-এ চালান, আর Laravel ও এই প্যাকেজ আপডেট রাখুন (`composer audit`)।

সিকিউরিটি দুর্বলতা পেলে অনুগ্রহ করে গোপনে জানান, দেখুন [SECURITY.md](../SECURITY.md)।

## সাধারণ প্রশ্ন (FAQ)

**Laravel-এ বিকাশ কীভাবে ইন্টিগ্রেট করব?** `composer require easybdit/easybkash` চালান, বিকাশের চারটি ক্রেডেনশিয়াল `.env`-এ দিন, তারপর উপরের checkout ফ্লো অনুসরণ করুন।

**স্যান্ডবক্স ও লাইভ মোড সাপোর্ট করে?** হ্যাঁ। স্যান্ডবক্সের জন্য `BKASH_SANDBOX=true`, প্রোডাকশনের জন্য `false`।

**প্রতি কাস্টমারের জন্য আলাদা বিকাশ মার্চেন্ট অ্যাকাউন্ট ব্যবহার করা যাবে?** হ্যাঁ, `EasyBkash::forAccount([...])` দিয়ে।

**রিফান্ড ও রিকারিং (অটো-পে) পেমেন্ট সাপোর্ট করে?** হ্যাঁ: `refund()` এবং এগ্রিমেন্ট মেথডগুলো।

**এটি কি বিকাশের অফিসিয়াল প্যাকেজ?** না, এটি একটি স্বাধীন ওপেন-সোর্স প্যাকেজ।

## সাপোর্ট ও ডোনেশন

সমস্যা বা প্রশ্ন থাকলে একটি [issue](https://github.com/easybdit/easybkash/issues) খুলুন। প্যাকেজটি [easybdit](https://github.com/easybdit) তৈরি ও রক্ষণাবেক্ষণ করে।

EasyBkash বিনামূল্যে ও ওপেন সোর্স। এটি আপনার সময় বাঁচালে বা আয়ে সাহায্য করলে একটি ডোনেশন বিবেচনা করুন: **[https://easyit.com.bd/donate](https://easyit.com.bd/donate)**। ধন্যবাদ!

## লাইসেন্স

MIT। দেখুন [LICENSE](../LICENSE)।

## ট্রেডমার্ক

EasyBkash একটি স্বাধীন প্রজেক্ট। "bKash" ও "বিকাশ" তাদের মালিকের ট্রেডমার্ক, এখানে শুধু বোঝানো হয়েছে প্যাকেজটি কোন সার্ভিসের সাথে কাজ করে। প্যাকেজটি বিকাশের লোগো বা আর্টওয়ার্ক ব্যবহার করে না।
