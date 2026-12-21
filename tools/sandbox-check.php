<?php

/**
 * Real bKash SANDBOX smoke test. It sends real requests to bKash's sandbox, never to production.
 *
 *   BKASH_APP_KEY=... BKASH_APP_SECRET=... BKASH_USERNAME=... BKASH_PASSWORD=... \
 *     php tools/sandbox-check.php create
 *   (open the printed URL, pay with the sandbox wallet, then)
 *   ... php tools/sandbox-check.php execute <paymentID> <amount> <invoice>
 *   ... php tools/sandbox-check.php query <paymentID>
 *   ... php tools/sandbox-check.php search <trxID>
 *   ... php tools/sandbox-check.php refund <paymentID> <trxID> <amount>
 *
 * Credentials are read from the environment only and are never printed.
 */

require __DIR__ . '/../vendor/autoload.php';

use EasyBkash\Account;
use EasyBkash\BKashException;
use EasyBkash\Client;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Illuminate\Http\Client\Factory;

$account = Account::fromArray([
    'app_key'    => getenv('BKASH_APP_KEY') ?: null,
    'app_secret' => getenv('BKASH_APP_SECRET') ?: null,
    'username'   => getenv('BKASH_USERNAME') ?: null,
    'password'   => getenv('BKASH_PASSWORD') ?: null,
    'sandbox'    => true,   // fixed on purpose
]);

$client = new Client($account, new Factory(), new Repository(new ArrayStore()));

if (! $client->isConfigured()) {
    fwrite(STDERR, "Set BKASH_APP_KEY, BKASH_APP_SECRET, BKASH_USERNAME and BKASH_PASSWORD (sandbox values).\n");
    exit(2);
}

[$script, $cmd] = $argv + [null, 'create'];
$args = array_slice($argv, 2);

try {
    $result = match ($cmd) {
        'create'  => $client->createPayment($args[0] ?? 10, $args[1] ?? ('CHECK-' . date('YmdHis')), $args[2] ?? 'https://example.com/bkash/callback'),
        'execute' => $client->executePayment($args[0] ?? '', $args[1] ?? null, $args[2] ?? null),
        'query'   => $client->queryPayment($args[0] ?? ''),
        'search'  => $client->searchTransaction($args[0] ?? ''),
        'refund'  => $client->refund($args[0] ?? '', $args[1] ?? '', $args[2] ?? '', 'sandbox check'),
        default   => throw new InvalidArgumentException('Unknown command. Use create, execute, query, search or refund.'),
    };
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), "\n";
} catch (BKashException $e) {
    fwrite(STDERR, 'bKash error: ' . $e->getMessage() . ' (status ' . ($e->statusCode ?? 'n/a') . ")\n");
    fwrite(STDERR, json_encode($e->response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
    exit(1);
} catch (InvalidArgumentException $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(2);
}
