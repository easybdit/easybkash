<?php

namespace EasyBkash\Tests;

use EasyBkash\Account;
use EasyBkash\BKashException;
use EasyBkash\Client;
use EasyBkash\Manager;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use PHPUnit\Framework\TestCase;

class ClientTest extends TestCase
{
    private function client(Factory $http, ?Repository $cache = null, array $acct = []): Client
    {
        return new Client(Account::fromArray($acct + ['app_key' => 'K', 'app_secret' => 'S', 'username' => 'u', 'password' => 'p', 'sandbox' => true]), $http, $cache ?? new Repository(new ArrayStore()));
    }

    private function fakeBkash(Factory $http, array $overrides = []): void
    {
        $http->fake($overrides + [
            '*/token/grant'    => $http->response(['statusCode' => '0000', 'id_token' => 'TOKEN1'], 200),
            '*/checkout/create' => $http->response(['statusCode' => '0000', 'paymentID' => 'TR001', 'bkashURL' => 'https://sbdynamic.sandbox.bka.sh/TR001'], 200),
            '*/checkout/execute' => $http->response(['statusCode' => '0000', 'trxID' => 'TRX9', 'amount' => '500.00', 'merchantInvoiceNumber' => 'INV-1'], 200),
        ]);
    }

    public function test_sandbox_and_live_urls(): void
    {
        $this->assertStringStartsWith('https://tokenized.sandbox.bka.sh/', $this->client(new Factory(), null, ['sandbox' => true])->baseUrl());
        $this->assertStringStartsWith('https://tokenized.pay.bka.sh/', $this->client(new Factory(), null, ['sandbox' => false])->baseUrl());
    }

    public function test_create_payment_sends_taka_the_token_and_the_app_key(): void
    {
        $http = new Factory();
        $this->fakeBkash($http);

        $r = $this->client($http)->createPayment(500, 'INV-1', 'https://shop.test/cb', 'cust-7');

        $this->assertSame('https://sbdynamic.sandbox.bka.sh/TR001', $r['bkashURL']);
        $this->assertSame('TR001', $r['paymentID']);
        $http->assertSent(function (Request $req) {
            if (! str_ends_with($req->url(), '/tokenized/checkout/create')) return false;
            return $req['amount'] === '500.00' && $req['mode'] === '0011' && $req['currency'] === 'BDT' && $req['intent'] === 'sale'
                && $req['merchantInvoiceNumber'] === 'INV-1' && $req['callbackURL'] === 'https://shop.test/cb' && $req['payerReference'] === 'cust-7'
                && $req->header('Authorization')[0] === 'TOKEN1' && $req->header('X-APP-Key')[0] === 'K';
        });
    }

    public function test_the_token_is_cached_and_not_shared_between_accounts(): void
    {
        $http = new Factory();
        $this->fakeBkash($http);
        $cache = new Repository(new ArrayStore());

        $a = $this->client($http, $cache);
        $a->createPayment(1, 'A', 'https://x/cb');
        $a->executePayment('TR001');
        $http->assertSentCount(3);   // one token grant, then create + execute

        $b = $this->client($http, $cache, ['app_key' => 'OTHER']);
        $b->executePayment('TR001');
        $http->assertSentCount(5);   // the second merchant needed its own token grant
    }

    public function test_execute_returns_trx_and_amount(): void
    {
        $http = new Factory();
        $this->fakeBkash($http);

        $r = $this->client($http)->executePayment('TR001');

        $this->assertSame('TRX9', $r['trxID']);
        $this->assertSame('500.00', $r['amount']);
    }

    public function test_a_bkash_error_becomes_an_exception_with_its_code(): void
    {
        $http = new Factory();
        $this->fakeBkash($http, ['*/checkout/execute' => $http->response(['statusCode' => '2062', 'statusMessage' => 'The payment has already been completed'], 200)]);

        try {
            $this->client($http)->executePayment('TR001');
            $this->fail('expected an exception');
        } catch (BKashException $e) {
            $this->assertSame('2062', $e->statusCode);
            $this->assertStringContainsString('already been completed', $e->getMessage());
        }
    }

    public function test_a_refused_cached_token_is_replaced_once(): void
    {
        $http = new Factory();
        $http->fake([
            '*/token/grant' => $http->sequence()->push(['statusCode' => '0000', 'id_token' => 'OLD'])->push(['statusCode' => '0000', 'id_token' => 'NEW']),
            '*/checkout/execute' => $http->sequence()->push(['message' => 'expired'], 401)->push(['statusCode' => '0000', 'trxID' => 'T', 'amount' => '1.00']),
        ]);

        $r = $this->client($http)->executePayment('TR001');

        $this->assertSame('T', $r['trxID']);
        $http->assertSent(fn (Request $req) => str_ends_with($req->url(), '/execute') && $req->header('Authorization')[0] === 'NEW');
    }

    public function test_refund_and_agreement_calls_use_the_right_modes(): void
    {
        $http = new Factory();
        $this->fakeBkash($http, ['*/payment/refund' => $http->response(['statusCode' => '0000', 'refundTrxID' => 'R1'], 200)]);
        $c = $this->client($http);

        $this->assertSame('R1', $c->refund('TR001', 'TRX9', 100.5, 'oops')['refundTrxID']);
        $c->createAgreement('01700000000', 'https://x/cb');
        $this->assertSame('TR001', $c->createAgreementPayment('AG1', 30, 'INV-9', 'https://x/cb'));

        $http->assertSent(fn (Request $r) => str_ends_with($r->url(), '/payment/refund') && $r['amount'] === '100.50' && $r['trxID'] === 'TRX9');
        $http->assertSent(fn (Request $r) => str_ends_with($r->url(), '/create') && ($r['mode'] ?? null) === '0000');
        $http->assertSent(fn (Request $r) => str_ends_with($r->url(), '/create') && ($r['mode'] ?? null) === '0001' && $r['agreementID'] === 'AG1');
    }

    public function test_incomplete_account_is_not_configured_and_manager_builds_per_account_clients(): void
    {
        $this->assertFalse(Account::fromArray(['app_key' => 'k'])->isComplete());

        $m = new Manager(['app_key' => 'D', 'app_secret' => 's', 'username' => 'u', 'password' => 'p', 'sandbox' => false], new Factory(), new Repository(new ArrayStore()));
        $this->assertTrue($m->default()->isConfigured());
        $this->assertStringStartsWith('https://tokenized.pay.bka.sh/', $m->default()->baseUrl());
        $this->assertFalse($m->forAccount(['app_key' => 'x'])->isConfigured());
        $this->assertSame('X', $m->forAccount(['app_key' => 'X', 'app_secret' => 's', 'username' => 'u', 'password' => 'p'])->account()->appKey);
    }

    public function test_rejects_bad_amounts(): void
    {
        foreach (['abc', '-5', '0', '0.00', '1e9', '10.999', ''] as $bad) {
            try {
                $this->client(new Factory())->createPayment($bad, 'INV-1', 'https://shop.test/cb');
                $this->fail("amount {$bad} should be refused");
            } catch (\InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_live_mode_requires_https_callback_and_clean_urls(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->client(new Factory(), null, ['sandbox' => false])->createPayment(10, 'INV-1', 'http://shop.test/cb');
    }

    public function test_callback_url_with_credentials_is_refused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->client(new Factory())->createPayment(10, 'INV-1', 'https://user:pw@shop.test/cb');
    }

    public function test_refuses_to_redirect_to_a_non_bkash_url(): void
    {
        $http = new Factory();
        $this->fakeBkash($http, ['*/checkout/create' => $http->response(['statusCode' => '0000', 'paymentID' => 'TR1', 'bkashURL' => 'https://evil.example/pay'], 200)]);
        $this->expectException(BKashException::class);
        $this->client($http)->createPayment(10, 'INV-1', 'https://shop.test/cb');
    }

    public function test_execute_can_enforce_expected_amount_and_invoice(): void
    {
        $http = new Factory();
        $this->fakeBkash($http);
        $r = $this->client($http)->executePayment('TR001', 500, 'INV-1');
        $this->assertSame('TRX9', $r['trxID']);

        $this->expectException(BKashException::class);
        $this->client($http)->executePayment('TR001', 499);
    }

    public function test_execute_rejects_wrong_invoice(): void
    {
        $http = new Factory();
        $this->fakeBkash($http);
        $this->expectException(BKashException::class);
        $this->client($http)->executePayment('TR001', 500, 'INV-OTHER');
    }

    public function test_ids_are_validated(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->client(new Factory())->queryPayment('x"; DROP');
    }

    public function test_account_hides_and_refuses_to_serialize_secrets(): void
    {
        $a = Account::fromArray(['app_key' => 'K', 'app_secret' => 'TOPSECRET', 'username' => 'u', 'password' => 'PASSWORD1']);
        ob_start();
        var_dump($a);
        $dump = ob_get_clean();
        $this->assertStringNotContainsString('TOPSECRET', $dump);
        $this->assertStringNotContainsString('PASSWORD1', $dump);

        $this->expectException(\LogicException::class);
        serialize($a);
    }

    public function test_api_version_cannot_inject_url_parts(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Client(Account::fromArray(['app_key' => 'K', 'app_secret' => 'S', 'username' => 'u', 'password' => 'p']), new Factory(), new Repository(new ArrayStore()), 'v1/../evil@x.com');
    }

    public function test_a_transaction_that_is_not_completed_is_refused(): void
    {
        $http = new Factory();
        $this->fakeBkash($http, ['*/checkout/execute' => $http->response(['statusCode' => '0000', 'transactionStatus' => 'Initiated', 'trxID' => 'T', 'amount' => '500.00'], 200)]);

        $this->expectException(BKashException::class);
        $this->client($http)->executePayment('TR001', 500, 'INV-1');
    }

    public function test_incomplete_credentials_never_reach_bkash(): void
    {
        $http = new Factory();
        $http->fake();

        try {
            $this->client($http, null, ['password' => ''])->createPayment(10, 'INV-1', 'https://shop.test/cb');
            $this->fail('Expected BKashException');
        } catch (BKashException) {
            $http->assertNothingSent();
        }
    }

    public function test_failed_agreement_cancel_is_not_silent(): void
    {
        $http = new Factory();
        $this->fakeBkash($http, ['*/agreement/cancel' => $http->response(['statusCode' => '2030', 'statusMessage' => 'Agreement not found'], 200)]);

        $this->expectException(BKashException::class);
        $this->client($http)->cancelAgreement('AG1');
    }

    public function test_api_version_cannot_change_the_url(): void
    {
        foreach (['../x', 'v1/..', 'v1.2.0@evil.test', 'v1?x=1', 'v..'] as $bad) {
            try {
                new Client(Account::fromArray(['app_key' => 'K', 'app_secret' => 'S', 'username' => 'u', 'password' => 'p']), new Factory(), new Repository(new ArrayStore()), $bad);
                $this->fail("Accepted version {$bad}");
            } catch (\InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_payer_reference_with_control_characters_is_refused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->client(new Factory())->createPayment(10, 'INV-1', 'https://shop.test/cb', "a\nb");
    }
}
