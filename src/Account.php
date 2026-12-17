<?php

namespace EasyBkash;

/** One bKash PGW merchant account: the four credentials bKash gives you at onboarding, plus sandbox / live. */
final class Account
{
    public function __construct(
        public readonly string $appKey,
        public readonly string $appSecret,
        public readonly string $username,
        public readonly string $password,
        public readonly bool $sandbox = true,
    ) {}

    /** @param array{app_key?:?string,app_secret?:?string,username?:?string,password?:?string,sandbox?:bool} $a */
    public static function fromArray(array $a): self
    {
        return new self((string) ($a['app_key'] ?? ''), (string) ($a['app_secret'] ?? ''), (string) ($a['username'] ?? ''), (string) ($a['password'] ?? ''), (bool) ($a['sandbox'] ?? true));
    }

    /** True when all four credentials are present. */
    public function isComplete(): bool
    {
        return $this->appKey !== '' && $this->appSecret !== '' && $this->username !== '' && $this->password !== '';
    }
}
