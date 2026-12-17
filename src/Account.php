<?php

namespace EasyBkash;

/** One bKash PGW merchant account: the four credentials bKash gives you at onboarding, plus sandbox / live. */
final class Account
{
    public function __construct(
        public readonly string $appKey,
        #[\SensitiveParameter] public readonly string $appSecret,
        public readonly string $username,
        #[\SensitiveParameter] public readonly string $password,
        public readonly bool $sandbox = true,
    ) {}

    /** Keep secrets out of var_dump(), dd(), logs and error pages. */
    public function __debugInfo(): array
    {
        return ['appKey' => $this->appKey, 'appSecret' => '***', 'username' => $this->username, 'password' => '***', 'sandbox' => $this->sandbox];
    }

    /** An Account must never be serialized (it would write the secrets into cache, queue payloads or sessions). */
    public function __serialize(): array
    {
        throw new \LogicException('EasyBkash\\Account contains secrets and cannot be serialized. Store the credentials encrypted and rebuild the Account.');
    }

    public function __unserialize(array $data): void
    {
        throw new \LogicException('EasyBkash\\Account cannot be unserialized.');
    }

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
