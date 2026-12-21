<!--
ব্লগ পোস্টের মেটা (easyit.com.bd/blog-এ বসানোর জন্য)
Title (SEO):   Laravel-এ বিকাশ (bKash) পেমেন্ট গেটওয়ে ইন্টিগ্রেশন: ধাপে ধাপে গাইড
Slug:          laravel-bkash-payment-gateway-integration
Meta desc:     Laravel প্রজেক্টে বিকাশ পেমেন্ট নেওয়ার সহজ গাইড। EasyBkash প্যাকেজ দিয়ে Regular Checkout, রিফান্ড ও অটো-পে ইন্টিগ্রেট করুন ১৫ মিনিটে, কপি-পেস্ট কোডসহ।
Keywords:      laravel bkash, bkash payment gateway laravel, বিকাশ পেমেন্ট গেটওয়ে, bkash integration, bkash tokenized checkout, bkash refund api
Tags:          Laravel, bKash, Payment Gateway, PHP, Bangladesh
Cover alt:     Laravel ও বিকাশ ইন্টিগ্রেশন
-->

# Laravel-এ বিকাশ (bKash) পেমেন্ট গেটওয়ে ইন্টিগ্রেশন: ধাপে ধাপে গাইড

আপনার Laravel ওয়েবসাইটে বিকাশ দিয়ে টাকা নিতে চান? এই গাইডে আমরা **EasyBkash** প্যাকেজ দিয়ে শুরু থেকে শেষ পর্যন্ত একটি কাজের পেমেন্ট ফ্লো বানাব: কাস্টমার "বিকাশ দিয়ে পে করুন" বাটনে ক্লিক করবে, বিকাশে পেমেন্ট করবে, আর আপনার অর্ডার নিরাপদে "paid" হবে।

পুরো কাজটা ১৫-২০ মিনিটের। কপি-পেস্ট করার মতো কোড দেওয়া আছে।

## এই গাইডে যা শিখবেন

1. কী কী লাগবে
2. প্যাকেজ ইনস্টল ও `.env` সেটআপ
3. ডাটাবেস প্রস্তুত করা
4. পেমেন্ট শুরুর রুট ও বাটন
5. callback হ্যান্ডেল করে পেমেন্ট যাচাই
6. স্যান্ডবক্সে টেস্ট
7. রিফান্ড ও পেমেন্ট কোয়েরি
8. লাইভে যাওয়ার চেকলিস্ট
9. সাধারণ ভুল ও সমাধান

## ১. কী কী লাগবে

- PHP 8.2 বা তার উপরে, Laravel 11 / 12 / 13
- বিকাশের **PGW (Payment Gateway) মার্চেন্ট অ্যাকাউন্ট**। বিকাশ আপনাকে চারটি জিনিস দেয়: `App Key`, `App Secret`, `Username`, `Password`
- শুরুতে বিকাশের **স্যান্ডবক্স (টেস্ট) ক্রেডেনশিয়াল** হলেই চলবে

> প্যাকেজটি অনানুষ্ঠানিক (unofficial)। বিকাশ এটি তৈরি করেনি। এটি বিকাশের Tokenized Checkout API ব্যবহার করে এমন একটি স্বাধীন ওপেন-সোর্স প্যাকেজ।

## ২. ইনস্টল ও `.env` সেটআপ

টার্মিনালে প্রজেক্টের ফোল্ডারে চালান:

```bash
composer require easybdit/easybkash
```

প্যাকেজ Laravel-এর auto-discovery ব্যবহার করে, তাই আলাদা করে provider যোগ করতে হবে না।

এবার `.env` ফাইলে বিকাশের চারটি মান বসান:

```
BKASH_SANDBOX=true
BKASH_APP_KEY=আপনার_app_key
BKASH_APP_SECRET=আপনার_app_secret
BKASH_USERNAME=আপনার_username
BKASH_PASSWORD=আপনার_password
```

`BKASH_SANDBOX=true` মানে এখন টেস্ট মোড, আসল টাকা কাটবে না। এই ফাইল কখনো GitHub-এ কমিট করবেন না।

কনফিগ ফাইল বদলাতে চাইলে (ঐচ্ছিক):

```bash
php artisan vendor:publish --tag=easybkash-config
```

## ৩. ডাটাবেস প্রস্তুত করা

অর্ডারের সাথে বিকাশের `paymentID` ও `trxID` রাখতে হবে। ধরে নিচ্ছি আপনার `orders` টেবিল আছে। একটি migration বানান:

```bash
php artisan make:migration add_bkash_columns_to_orders_table
```

```php
public function up(): void
{
    Schema::table('orders', function (Blueprint $table) {
        $table->string('bkash_payment_id')->nullable()->index();
        $table->string('bkash_trx_id')->nullable()->unique(); // একই ট্রানজেকশনে দুইবার paid হওয়া ঠেকায়
        $table->timestamp('paid_at')->nullable();
    });
}
```

```bash
php artisan migrate
```

`bkash_trx_id`-কে `unique` রাখা গুরুত্বপূর্ণ। কেউ callback লিংক বারবার খুললেও একই অর্ডার দুইবার পেইড হবে না।

## ৪. পেমেন্ট শুরু: রুট ও বাটন

`routes/web.php`-এ দুটি রুট যোগ করুন:

```php
use App\Models\Order;
use EasyBkash\Facades\EasyBkash;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// কাস্টমার "বিকাশ দিয়ে পে করুন" চাপলে
Route::post('/pay/{order}/bkash', function (Order $order) {
    $r = EasyBkash::createPayment(
        amount: $order->total,                 // টাকায়, পয়সায় নয়
        merchantInvoiceNumber: $order->number, // প্রতিটি চেষ্টায় ইউনিক হতে হবে
        callbackUrl: route('bkash.callback'),
        payerReference: (string) $order->user_id,
    );

    $order->update(['bkash_payment_id' => $r['paymentID']]);

    // কাস্টমারকে বিকাশের পেমেন্ট পেজে পাঠান
    return redirect()->away($r['bkashURL']);
})->middleware('auth')->name('bkash.pay');
```

অর্ডার পেজে বাটনটি এভাবে দিন (Blade):

```blade
<form method="POST" action="{{ route('bkash.pay', $order) }}">
    @csrf
    <button type="submit">বিকাশ দিয়ে পে করুন</button>
</form>
```

গুরুত্বপূর্ণ কিছু কথা:

- `amount` সবসময় **টাকায়** (`500` বা `'500.00'`)। সর্বোচ্চ ২ দশমিক ঘর।
- `merchantInvoiceNumber` প্রতিটি পেমেন্ট চেষ্টায় ইউনিক রাখুন।
- লাইভ মোডে `callbackUrl` অবশ্যই **HTTPS** হতে হবে।

## ৫. callback: পেমেন্ট যাচাই করে অর্ডার paid করা

পেমেন্টের পর বিকাশ কাস্টমারকে আপনার callback URL-এ ফেরত পাঠায়, সাথে থাকে `?paymentID=...&status=success|failure|cancel`। এই অংশটাই সবচেয়ে গুরুত্বপূর্ণ।

```php
use EasyBkash\BKashException;

Route::get('/bkash/callback', function (Request $request) {
    $order = Order::where('bkash_payment_id', $request->query('paymentID'))->firstOrFail();

    // কাস্টমার বাতিল করলে বা পেমেন্ট ব্যর্থ হলে
    if ($request->query('status') !== 'success') {
        return redirect()->route('orders.show', $order)
            ->with('error', 'পেমেন্ট সম্পন্ন হয়নি।');
    }

    try {
        // নিজের amount ও invoice পাস করুন। বিকাশের উত্তর না মিললে এটি exception দেয়।
        $r = EasyBkash::executePayment(
            $request->query('paymentID'),
            $order->total,
            $order->number,
        );
    } catch (BKashException $e) {
        report($e);   // $e->statusCode ও $e->response লগে দেখতে পাবেন
        return redirect()->route('orders.show', $order)
            ->with('error', 'পেমেন্ট নিশ্চিত করা যায়নি। টাকা কাটা হলে আমাদের জানান।');
    }

    // শুধু একবারই paid করুন
    if (! $order->paid_at) {
        $order->update([
            'bkash_trx_id' => $r['trxID'],
            'paid_at'      => now(),
        ]);
    }

    return redirect()->route('orders.show', $order)
        ->with('success', 'পেমেন্ট সফল। ট্রানজেকশন আইডি: ' . $r['trxID']);
})->name('bkash.callback');
```

### কেন `executePayment()` এত গুরুত্বপূর্ণ

URL-এ `status=success` দেখে সরাসরি অর্ডার paid করা **বিপজ্জনক**, কারণ যে কেউ ব্রাউজারে URL বদলে দিতে পারে। নিয়মটা সহজ:

> `executePayment()` সফল হলে তবেই অর্ডার paid করুন, আর সবসময় নিজের amount ও invoice পাস করুন।

আপনার দেওয়া amount বা invoice বিকাশের উত্তরের সাথে না মিললে প্যাকেজ নিজেই `BKashException` ছুড়ে দেয়।

কাস্টমারের ব্রাউজার যদি ফিরেই না আসে (নেট চলে গেল, ট্যাব বন্ধ হলো), তাহলে বিকাশকে জিজ্ঞেস করে দেখতে পারেন:

```php
$status = EasyBkash::queryPayment($order->bkash_payment_id);
```

## ৬. স্যান্ডবক্সে টেস্ট

1. `.env`-এ `BKASH_SANDBOX=true` আছে কি না দেখুন।
2. `php artisan serve` চালিয়ে একটি অর্ডার দিয়ে "বিকাশ দিয়ে পে করুন" চাপুন।
3. বিকাশের পেজে স্যান্ডবক্সের টেস্ট ওয়ালেট নম্বর, OTP ও PIN দিন। এগুলো বিকাশের স্যান্ডবক্স ডকুমেন্টেশনে পাবেন।
4. ফেরত এলে অর্ডারটি paid হয়েছে কি না এবং `bkash_trx_id` বসেছে কি না দেখুন।
5. টেস্ট করুন **cancel** ও **failure** কেসও: অর্ডার paid হওয়া চলবে না।

> স্যান্ডবক্স ডকুমেন্ট ও টেস্ট ওয়ালেটের তথ্য বিকাশের ডেভেলপার পোর্টালে পাবেন।

### কোড টেস্ট লেখা (আসল নেটওয়ার্ক ছাড়াই)

প্যাকেজ Laravel-এর HTTP ক্লায়েন্ট ব্যবহার করে, তাই `Http::fake()` দিয়ে টেস্ট লেখা যায়:

```php
Http::fake([
    '*/token/grant'      => Http::response(['statusCode' => '0000', 'id_token' => 'T']),
    '*/checkout/create'  => Http::response(['statusCode' => '0000', 'paymentID' => 'TR1', 'bkashURL' => 'https://pay.test/TR1']),
    '*/checkout/execute' => Http::response(['statusCode' => '0000', 'trxID' => 'X1', 'amount' => '500.00']),
]);
```

## ৭. রিফান্ড ও অন্যান্য কল

```php
// পেমেন্টের বর্তমান অবস্থা
EasyBkash::queryPayment($paymentID);

// trxID দিয়ে ট্রানজেকশন খোঁজা
EasyBkash::searchTransaction($trxID);

// পুরো বা আংশিক রিফান্ড (টাকায়)
EasyBkash::refund($paymentID, $trxID, 100.50, 'কাস্টমার ফেরত চেয়েছেন');
```

রিফান্ডের আগে নিজের সিস্টেমে চেক করুন কে রিফান্ড করতে পারবে। এটি অ্যাডমিন-অনলি করা উচিত।

### অটো-পে (রিকারিং পেমেন্ট)

সাবস্ক্রিপশন বা মাসিক বিলের জন্য কাস্টমারের একবার সম্মতি নিয়ে পরে আপনি নিজে চার্জ করতে পারেন। এর জন্য বিকাশকে দিয়ে আপনার মার্চেন্ট অ্যাকাউন্টে **agreement প্রোডাক্ট চালু** করাতে হবে।

```php
$a  = EasyBkash::default()->createAgreement($phone, route('bkash.agreement.callback'));
// $a['bkashURL']-এ কাস্টমারকে পাঠান

$d  = EasyBkash::default()->executeAgreement($paymentID);   // $d['agreementID'] সংরক্ষণ করুন

// পরে যেকোনো সময় (কাস্টমারের কোনো কাজ ছাড়াই):
$id = EasyBkash::default()->createAgreementPayment($agreementID, 30, 'INV-9', route('bkash.callback'));
EasyBkash::executePayment($id);

EasyBkash::default()->cancelAgreement($agreementID);        // বাতিল
```

## ৮. লাইভে যাওয়ার চেকলিস্ট

- [ ] `.env`-এ `BKASH_SANDBOX=false` এবং **প্রোডাকশন** ক্রেডেনশিয়াল
- [ ] সাইট **HTTPS**-এ চলছে এবং callback URL-ও HTTPS
- [ ] বিকাশকে আপনার **সার্ভারের outgoing IP** এবং **callback ডোমেইন** হোয়াইটলিস্ট করতে বলেছেন
- [ ] স্যান্ডবক্সে সফল, বাতিল ও ব্যর্থ তিন ধরনের পেমেন্টই টেস্ট করেছেন
- [ ] `bkash_trx_id` কলামে unique ইনডেক্স আছে
- [ ] `BKashException` লগ হচ্ছে (`report($e)`), যাতে সমস্যা ধরা যায়
- [ ] `.env` গিটে নেই। `composer audit` চালিয়ে দেখেছেন

> লাইভে যাওয়ার আগে রিফান্ড, searchTransaction ও এগ্রিমেন্ট অবশ্যই নিজের ক্রেডেনশিয়াল দিয়ে একবার চালিয়ে দেখুন। এই কলগুলো প্যাকেজের টেস্টে HTTP fake দিয়ে যাচাই করা, বিকাশের আসল সার্ভারের বিরুদ্ধে এখনো চালানো হয়নি।

## ৯. সাধারণ ভুল ও সমাধান

| সমস্যা | সম্ভাব্য কারণ ও সমাধান |
|---|---|
| `InvalidArgumentException` | amount শূন্য, ঋণাত্মক বা ২ দশমিকের বেশি; invoice-এ অবৈধ চিহ্ন; লাইভে callback URL HTTPS নয়। নিজের কোড ঠিক করুন |
| `BKashException` টোকেন এরর | চারটি ক্রেডেনশিয়াল ভুল, বা স্যান্ডবক্স ক্রেডেনশিয়াল দিয়ে লাইভ মোড চালানো |
| লাইভে কাজ করছে না কিন্তু স্যান্ডবক্সে করছে | সার্ভার IP বা callback ডোমেইন বিকাশ হোয়াইটলিস্ট করেনি |
| `executePayment()` exception দিচ্ছে | amount বা invoice বিকাশের রেকর্ডের সাথে মিলছে না; অথবা পেমেন্ট আগেই execute হয়ে গেছে |
| callback দুইবার চললে অর্ডার দুইবার paid | `paid_at` চেক ও `bkash_trx_id` unique ইনডেক্স রাখুন |
| কাস্টমারকে অন্য সাইটে রিডাইরেক্ট করতে চাইছে না | নিরাপত্তার জন্য প্যাকেজ শুধু বিকাশের HTTPS ডোমেইনে রিডাইরেক্ট করে। এটা ইচ্ছাকৃত |

## একাধিক মার্চেন্ট অ্যাকাউন্ট (SaaS প্রজেক্টের জন্য)

আপনার প্ল্যাটফর্মে প্রতিটি দোকানের নিজস্ব বিকাশ অ্যাকাউন্ট থাকলে:

```php
$client = EasyBkash::forAccount([
    'app_key'    => $shop->bkash_key,
    'app_secret' => $shop->bkash_secret,
    'username'   => $shop->bkash_user,
    'password'   => $shop->bkash_pass,
    'sandbox'    => $shop->bkash_sandbox,
]);

$r = $client->createPayment(500, 'INV-1', route('bkash.callback'));
```

callback-এ একই অ্যাকাউন্ট দিয়েই `executePayment()` করতে হবে, তাই কোন পেমেন্ট কোন দোকানের তা সংরক্ষণ করুন। সিক্রেট ও পাসওয়ার্ড `Crypt::encryptString()` দিয়ে এনক্রিপ্ট করে রাখুন।

## নিরাপত্তার সারকথা

- সিক্রেট `dd()` বা লগে ফাঁস হয় না, আর ক্রেডেনশিয়াল অবজেক্ট সিরিয়ালাইজ করা যায় না
- amount ও invoice যাচাই না হলে পেমেন্ট গ্রহণ হয় না
- রিডাইরেক্ট শুধু বিকাশের ডোমেইনে
- TLS যাচাই চালু, redirect অনুসরণ বন্ধ, টাইমআউট সেট করা

## সাধারণ প্রশ্ন

**বিকাশ মার্চেন্ট অ্যাকাউন্ট ছাড়া ব্যবহার করা যাবে?**
না। বিকাশ থেকে PGW সার্ভিসের ক্রেডেনশিয়াল নিতে হবে। তবে স্যান্ডবক্সে টেস্ট করার জন্য টেস্ট ক্রেডেনশিয়াল হলেই চলে।

**এটি কি বিকাশের অফিসিয়াল প্যাকেজ?**
না, এটি স্বাধীন ওপেন-সোর্স প্যাকেজ।

**কোন Laravel ভার্সন সাপোর্ট করে?**
Laravel 11, 12 ও 13 (PHP 8.2+)।

**স্যান্ডবক্স থেকে লাইভে যাব কীভাবে?**
`.env`-এ `BKASH_SANDBOX=false` দিন, প্রোডাকশন ক্রেডেনশিয়াল বসান, আর বিকাশকে IP ও callback ডোমেইন হোয়াইটলিস্ট করতে বলুন।

## উপসংহার

মাত্র দুটি রুট, একটি migration আর `.env`-এর চারটি মান দিয়ে আপনার Laravel সাইটে বিকাশ পেমেন্ট চালু করা যায়। মনে রাখার মূল কথা: **ব্রাউজারকে বিশ্বাস করবেন না, `executePayment()`-এ নিজের amount ও invoice দিয়ে যাচাই করুন, আর অর্ডার শুধু একবারই paid করুন।**

## প্রয়োজনীয় লিংক

- GitHub: https://github.com/easybdit/easybkash
- Packagist: https://packagist.org/packages/easybdit/easybkash
- পূর্ণ ডকুমেন্টেশন (বাংলা): https://github.com/easybdit/easybkash/blob/main/docs/README.bn.md
- সমস্যা বা প্রশ্ন: https://github.com/easybdit/easybkash/issues

প্যাকেজটি কাজে লাগলে GitHub-এ একটি ⭐ দিন এবং প্রয়োজনে ডোনেশন বিবেচনা করুন: https://easyit.com.bd/donate
