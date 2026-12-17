<?php

namespace EasyBkash;

use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Http\Client\Factory as Http;

/** Builds a Client for the default account (from config) or for any other merchant account. */
class Manager
{
    public function __construct(private readonly array $config, private readonly Http $http, private readonly Cache $cache) {}

    /** The default account, from config/easybkash.php (.env). */
    public function default(): Client
    {
        return $this->forAccount($this->config);
    }

    /** Any merchant account: ['app_key' =>, 'app_secret' =>, 'username' =>, 'password' =>, 'sandbox' => bool]. */
    public function forAccount(array|Account $account): Client
    {
        return new Client(
            $account instanceof Account ? $account : Account::fromArray($account),
            $this->http,
            $this->cache,
            (string) ($this->config['version'] ?? 'v1.2.0-beta'),
            (int) ($this->config['token_ttl'] ?? 3500),
            (int) ($this->config['timeout'] ?? 30),
            (array) ($this->config['allowed_redirect_hosts'] ?? ['bka.sh', 'bkash.com']),
        );
    }

    public function __call(string $method, array $args): mixed
    {
        return $this->default()->{$method}(...$args);
    }
}
