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
    ) {}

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
        $key = 'easybkash:token:' . md5($this->baseUrl() . '|' . $this->account->appKey . '|' . $this->account->username);

        $token = $this->cache->get($key);
        if (is_string($token) && $token !== '') {
            return $token;
        }

        $data = $this->decode($this->http->timeout($this->timeout)->withHeaders([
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

    /** Forget the cached token (call after bKash answers "invalid token"). */
    public function forgetToken(): void
    {
        $this->cache->forget('easybkash:token:' . md5($this->baseUrl() . '|' . $this->account->appKey . '|' . $this->account->username));
    }

    // ── Regular Checkout (URL) ───────────────────────────────────────────────

    /**
     * Create a payment. Returns the full bKash answer; use ['bkashURL'] to redirect and keep ['paymentID'].
     *
     * @param string|int|float $amount Taka, e.g. 500 or '500.00'
     */
    public function createPayment(string|int|float $amount, string $merchantInvoiceNumber, string $callbackUrl, string $payerReference = '1', array $extra = []): array
    {
        $data = $this->call('create', [
            'mode'                  => '0011',
            'payerReference'        => $payerReference,
            'callbackURL'           => $callbackUrl,
            'amount'                => $this->taka($amount),
            'currency'              => 'BDT',
            'intent'                => 'sale',
            'merchantInvoiceNumber' => $merchantInvoiceNumber,
        ] + $extra);

        return $this->mustSucceed($data, 'create', ['bkashURL', 'paymentID']);
    }

    /** Execute after the customer came back with status=success. Returns trxID, amount, merchantInvoiceNumber, ... */
    public function executePayment(string $paymentId): array
    {
        return $this->mustSucceed($this->call('execute', ['paymentID' => $paymentId]), 'execute');
    }

    /** Current state of a payment (also when the customer's browser never came back). */
    public function queryPayment(string $paymentId): array
    {
        return $this->call('payment/status', ['paymentID' => $paymentId]);
    }

    /** Search a transaction by its trxID. */
    public function searchTransaction(string $trxId): array
    {
        return $this->call('general/searchTransaction', ['trxID' => $trxId]);
    }

    /** Refund a completed payment, in full or in part. */
    public function refund(string $paymentId, string $trxId, string|int|float $amount, string $reason = 'Refund', string $sku = 'refund'): array
    {
        return $this->mustSucceed($this->call('payment/refund', [
            'paymentID' => $paymentId, 'trxID' => $trxId, 'amount' => $this->taka($amount), 'reason' => $reason, 'sku' => $sku,
        ]), 'refund');
    }

    // ── Tokenized agreements (needs the agreement product enabled by bKash) ──

    /** Start an agreement (customer consents once in the bKash app). Returns bkashURL + paymentID. */
    public function createAgreement(string $payerReference, string $callbackUrl): array
    {
        return $this->mustSucceed($this->call('create', ['mode' => '0000', 'payerReference' => $payerReference, 'callbackURL' => $callbackUrl]), 'agreement/create', ['bkashURL', 'paymentID']);
    }

    /** Finish the agreement after the callback. Returns agreementID. */
    public function executeAgreement(string $paymentId): array
    {
        $data = $this->call('execute', ['paymentID' => $paymentId]);
        if (($data['agreementStatus'] ?? '') !== 'Completed' || empty($data['agreementID'])) {
            throw new BKashException('bKash agreement not completed: ' . ($data['statusMessage'] ?? 'unknown'), $data['statusCode'] ?? null, $data);
        }

        return $data;
    }

    /** A charge against an agreement (no customer action). Follow with executePayment(). Returns the paymentID. */
    public function createAgreementPayment(string $agreementId, string|int|float $amount, string $merchantInvoiceNumber, string $callbackUrl, string $payerReference = '1'): string
    {
        $data = $this->mustSucceed($this->call('create', [
            'mode' => '0001', 'agreementID' => $agreementId, 'payerReference' => $payerReference, 'callbackURL' => $callbackUrl,
            'amount' => $this->taka($amount), 'currency' => 'BDT', 'intent' => 'sale', 'merchantInvoiceNumber' => $merchantInvoiceNumber,
        ]), 'agreement/payment-create', ['paymentID']);

        return $data['paymentID'];
    }

    public function cancelAgreement(string $agreementId): array
    {
        return $this->call('agreement/cancel', ['agreementID' => $agreementId]);
    }

    // ── Internals ────────────────────────────────────────────────────────────

    private function taka(string|int|float $amount): string
    {
        return number_format((float) $amount, 2, '.', '');
    }

    /** POST to {base}/tokenized/checkout/{path} with the auth headers; one retry with a fresh token if the cached one was refused. */
    private function call(string $path, array $body): array
    {
        $send = fn () => $this->http->timeout($this->timeout)->withHeaders([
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
