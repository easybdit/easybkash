<?php

namespace EasyBkash;

use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Http\Client\Response;

/**
 * bKash PGW tokenized checkout.
 *
 * Regular Checkout (URL):  createPayment() -> send the customer to ['bkashURL'] -> bKash redirects back to your callbackURL with
 * ?paymentID=..&status=success|failure|cancel -> executePayment(paymentID) -> check the amount -> mark paid.
 *
 * Amounts are in TAKA (string or number, e.g. '500.00'), never paisa. The client never decides whether a payment is genuine:
 * always compare the amount in executePayment()'s answer with what you expected, and use queryPayment() to re-check.
 */
class Client
{
    public function __construct(
        private readonly Account $account,
        private readonly Http $http,
        private readonly Cache $cache,
        private readonly string $version = 'v1.2.0-beta',
        private readonly int $tokenTtl = 3500,
        private readonly int $timeout = 30,
        private readonly array $allowedRedirectHosts = ['bka.sh', 'bkash.com'],
    ) {
        // The version goes into the URL: allow only things like v1.2.0-beta, never "/", "..", "?", "@" or "#".
        if (! preg_match('/^v?\d{1,3}(\.\d{1,3}){0,2}(-[A-Za-z0-9]{1,16})?$/', $version)) {
            throw new \InvalidArgumentException('Invalid bKash API version.');
        }
    }

    public function account(): Account
    {
        return $this->account;
    }

    public function isConfigured(): bool
    {
        return $this->account->isComplete();
    }

    public function baseUrl(): string
    {
        return ($this->account->sandbox ? 'https://tokenized.sandbox.bka.sh/' : 'https://tokenized.pay.bka.sh/') . $this->version;
    }

    // ── Token ────────────────────────────────────────────────────────────────

    /** The id_token, cached per merchant account (two accounts never share a token). */
    public function token(): string
    {
        if (! $this->account->isComplete()) {
            throw new BKashException('bKash credentials are incomplete: set app_key, app_secret, username and password.');
        }

        $key = $this->tokenKey();

        $token = $this->cache->get($key);
        if (is_string($token) && $token !== '') {
            return $token;
        }

        $data = $this->decode($this->http->timeout($this->timeout)->connectTimeout(10)->withoutRedirecting()->withOptions(['verify' => true])->withHeaders([
            'Content-Type' => 'application/json',
            'username'     => $this->account->username,
            'password'     => $this->account->password,
        ])->post($this->baseUrl() . '/tokenized/checkout/token/grant', [
            'app_key'    => $this->account->appKey,
            'app_secret' => $this->account->appSecret,
        ]), 'token/grant');

        if (empty($data['id_token'])) {
            throw new BKashException('bKash did not return a token: ' . ($data['statusMessage'] ?? 'unknown'), $data['statusCode'] ?? null, $data);
        }

        $this->cache->put($key, $data['id_token'], $this->tokenTtl);

        return $data['id_token'];
    }

    /** Cache key bound to the whole credential set (hashed, so no secret ever appears in the key). */
    private function tokenKey(): string
    {
        return 'easybkash:token:' . hash('sha256', implode('|', [$this->baseUrl(), $this->account->appKey, $this->account->username, $this->account->appSecret, $this->account->password]));
    }

    /** Forget the cached token (call after bKash answers "invalid token"). */
    public function forgetToken(): void
    {
        $this->cache->forget($this->tokenKey());
    }

    // ── Regular Checkout (URL) ───────────────────────────────────────────────

    /**
     * Create a payment. Returns the full bKash answer; use ['bkashURL'] to redirect and keep ['paymentID'].
     *
     * @param string|int|float $amount Taka, e.g. 500 or '500.00'
     */
    public function createPayment(string|int|float $amount, string $merchantInvoiceNumber, string $callbackUrl, string $payerReference = '1', array $extra = []): array
    {
        $this->assertCallbackUrl($callbackUrl);
        $this->assertInvoice($merchantInvoiceNumber);
        $this->assertPayerReference($payerReference);

        $data = $this->call('create', [
            'mode'                  => '0011',
            'payerReference'        => $payerReference,
            'callbackURL'           => $callbackUrl,
            'amount'                => $this->taka($amount),
            'currency'              => 'BDT',
            'intent'                => 'sale',
            'merchantInvoiceNumber' => $merchantInvoiceNumber,
        ] + $extra);

        $data = $this->mustSucceed($data, 'create', ['bkashURL', 'paymentID']);
        $this->assertRedirectUrl($data['bkashURL']);

        return $data;
    }

    /**
     * Execute after the customer came back with status=success. Returns trxID, amount, merchantInvoiceNumber, ...
     *
     * Pass $expectedAmount (and ideally $expectedInvoice) from YOUR OWN database: the call then throws when bKash's answer
     * does not match, so a tampered or mixed-up payment can never be marked paid.
     */
    public function executePayment(string $paymentId, string|int|float|null $expectedAmount = null, ?string $expectedInvoice = null): array
    {
        $this->assertId($paymentId, 'paymentID');
        $data = $this->mustSucceed($this->call('execute', ['paymentID' => $paymentId]), 'execute');

        if (isset($data['transactionStatus']) && $data['transactionStatus'] !== 'Completed') {
            throw new BKashException('bKash execute: the transaction is not completed (' . (is_string($data['transactionStatus']) ? $data['transactionStatus'] : 'unknown') . ').', $data['statusCode'] ?? null, $data);
        }
        if ($expectedAmount !== null && (! isset($data['amount']) || $this->taka($data['amount']) !== $this->taka($expectedAmount))) {
            throw new BKashException('bKash execute: paid amount does not match the expected amount.', $data['statusCode'] ?? null, $data);
        }
        if ($expectedInvoice !== null && ! hash_equals($expectedInvoice, (string) ($data['merchantInvoiceNumber'] ?? ''))) {
            throw new BKashException('bKash execute: invoice number does not match the expected one.', $data['statusCode'] ?? null, $data);
        }

        return $data;
    }

    /** Current state of a payment (also when the customer's browser never came back). */
    public function queryPayment(string $paymentId): array
    {
        $this->assertId($paymentId, 'paymentID');

        return $this->call('payment/status', ['paymentID' => $paymentId]);
    }

    /** Search a transaction by its trxID. */
    public function searchTransaction(string $trxId): array
    {
        $this->assertId($trxId, 'trxID');

        return $this->call('general/searchTransaction', ['trxID' => $trxId]);
    }

    /** Refund a completed payment, in full or in part. */
    public function refund(string $paymentId, string $trxId, string|int|float $amount, string $reason = 'Refund', string $sku = 'refund'): array
    {
        $this->assertId($paymentId, 'paymentID');
        $this->assertId($trxId, 'trxID');

        return $this->mustSucceed($this->call('payment/refund', [
            'paymentID' => $paymentId, 'trxID' => $trxId, 'amount' => $this->taka($amount), 'reason' => $reason, 'sku' => $sku,
        ]), 'refund');
    }

    // ── Tokenized agreements (needs the agreement product enabled by bKash) ──

    /** Start an agreement (customer consents once in the bKash app). Returns bkashURL + paymentID. */
    public function createAgreement(string $payerReference, string $callbackUrl): array
    {
        $this->assertCallbackUrl($callbackUrl);
        $this->assertPayerReference($payerReference);

        return $this->mustSucceed($this->call('create', ['mode' => '0000', 'payerReference' => $payerReference, 'callbackURL' => $callbackUrl]), 'agreement/create', ['bkashURL', 'paymentID']);
    }

    /** Finish the agreement after the callback. Returns agreementID. */
    public function executeAgreement(string $paymentId): array
    {
        $this->assertId($paymentId, 'paymentID');
        $data = $this->call('execute', ['paymentID' => $paymentId]);
        if (($data['agreementStatus'] ?? '') !== 'Completed' || empty($data['agreementID'])) {
            throw new BKashException('bKash agreement not completed: ' . ($data['statusMessage'] ?? 'unknown'), $data['statusCode'] ?? null, $data);
        }

        return $data;
    }

    /** A charge against an agreement (no customer action). Follow with executePayment(). Returns the paymentID. */
    public function createAgreementPayment(string $agreementId, string|int|float $amount, string $merchantInvoiceNumber, string $callbackUrl, string $payerReference = '1'): string
    {
        $this->assertId($agreementId, 'agreementID');
        $this->assertCallbackUrl($callbackUrl);
        $this->assertInvoice($merchantInvoiceNumber);
        $this->assertPayerReference($payerReference);

        $data = $this->mustSucceed($this->call('create', [
            'mode' => '0001', 'agreementID' => $agreementId, 'payerReference' => $payerReference, 'callbackURL' => $callbackUrl,
            'amount' => $this->taka($amount), 'currency' => 'BDT', 'intent' => 'sale', 'merchantInvoiceNumber' => $merchantInvoiceNumber,
        ]), 'agreement/payment-create', ['paymentID']);

        return $data['paymentID'];
    }

    public function cancelAgreement(string $agreementId): array
    {
        $this->assertId($agreementId, 'agreementID');

        return $this->mustSucceed($this->call('agreement/cancel', ['agreementID' => $agreementId]), 'agreement/cancel');
    }

    // ── Internals ────────────────────────────────────────────────────────────

    /** Strict taka amount: a positive plain number with at most 2 decimals. Anything else (text, negative, 0, NaN, 1e9) is refused. */
    private function taka(string|int|float $amount): string
    {
        $text = is_float($amount) ? number_format($amount, 2, '.', '') : trim((string) $amount);

        if (! preg_match('/^\d{1,10}(\.\d{1,2})?$/', $text) || (float) $text <= 0) {
            throw new \InvalidArgumentException('Invalid amount: use a positive number in taka with at most 2 decimals.');
        }

        return number_format((float) $text, 2, '.', '');
    }

    /** Ids from bKash / your database: letters, digits, "_" "-" "." only, so nothing odd can be sent to bKash. */
    private function assertId(string $value, string $name): void
    {
        if (! preg_match('/^[A-Za-z0-9_.\-]{1,100}$/', $value)) {
            throw new \InvalidArgumentException("Invalid {$name}.");
        }
    }

    private function assertPayerReference(string $value): void
    {
        if ($value === '' || mb_strlen($value) > 255 || preg_match('/[\x00-\x1F\x7F]/', $value)) {
            throw new \InvalidArgumentException('payerReference must be 1 to 255 characters without control characters.');
        }
    }

    private function assertInvoice(string $value): void
    {
        if (! preg_match('/^[A-Za-z0-9_.\-]{1,255}$/', $value)) {
            throw new \InvalidArgumentException('merchantInvoiceNumber may contain only letters, digits, "_", "-" and "." (max 255).');
        }
    }

    /** The callback must be a clean URL. In live mode it must be HTTPS. */
    private function assertCallbackUrl(string $url): void
    {
        $p = parse_url($url);
        $scheme = strtolower((string) ($p['scheme'] ?? ''));

        if ($p === false || empty($p['host']) || isset($p['user']) || isset($p['pass']) || ! in_array($scheme, ['http', 'https'], true)) {
            throw new \InvalidArgumentException('Invalid callback URL.');
        }
        if (! $this->account->sandbox && $scheme !== 'https') {
            throw new \InvalidArgumentException('The callback URL must use HTTPS in live mode.');
        }
    }

    /** Only send the customer to an HTTPS page on a bKash domain (guards against a tampered or spoofed answer). */
    private function assertRedirectUrl(string $url): void
    {
        $p = parse_url($url);
        $host = strtolower((string) ($p['host'] ?? ''));

        $ok = $p !== false && strtolower((string) ($p['scheme'] ?? '')) === 'https' && ! isset($p['user']) && ! isset($p['pass']);
        $ok = $ok && array_filter($this->allowedRedirectHosts, fn (string $d) => $host === $d || str_ends_with($host, '.' . $d)) !== [];

        if (! $ok) {
            throw new BKashException('bKash returned a payment URL that is not an HTTPS bKash address; refusing to redirect.', null, null);
        }
    }

    /** POST to {base}/tokenized/checkout/{path} with the auth headers; one retry with a fresh token if the cached one was refused. */
    private function call(string $path, array $body): array
    {
        $send = fn () => $this->http->timeout($this->timeout)->connectTimeout(10)->withoutRedirecting()->withOptions(['verify' => true])->withHeaders([
            'Content-Type'  => 'application/json',
            'Authorization' => $this->token(),
            'X-APP-Key'     => $this->account->appKey,
        ])->post($this->baseUrl() . '/tokenized/checkout/' . $path, $body);

        $response = $send();
        if (in_array($response->status(), [401, 403], true)) {
            $this->forgetToken();
            $response = $send();
        }

        return $this->decode($response, $path);
    }

    private function decode(Response $response, string $step): array
    {
        if ($response->failed()) {
            throw new BKashException("bKash {$step} request failed (HTTP {$response->status()}).", null, $response->json() ?: null);
        }

        return $response->json() ?: [];
    }

    /** @param list<string> $require keys that must be present */
    private function mustSucceed(array $data, string $step, array $require = []): array
    {
        if (($data['statusCode'] ?? '') !== '0000') {
            throw new BKashException("bKash {$step} failed: " . ($data['statusMessage'] ?? 'unknown'), $data['statusCode'] ?? null, $data);
        }
        foreach ($require as $key) {
            if (empty($data[$key])) {
                throw new BKashException("bKash {$step} answer has no {$key}.", $data['statusCode'] ?? null, $data);
            }
        }

        return $data;
    }
}
