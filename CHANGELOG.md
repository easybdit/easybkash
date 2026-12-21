# Changelog

## 1.2.0
- Security hardening: `executePayment()` now refuses a transaction whose `transactionStatus` is not `Completed`; no request is sent to bKash when the four credentials are incomplete; `cancelAgreement()` throws on a failed cancel instead of failing silently; the API version is validated strictly (no `..`, `/`, `@`, `?`); `payerReference` is validated (1 to 255 characters, no control characters).
- New: optional demo checkout (`php artisan vendor:publish --tag=easybkash-example`): controller, routes (throttled) and view.
- New: `tools/sandbox-check.php` to try create, execute, query, search and refund against the real bKash sandbox.
- Docs: Bangla README and a blog guide; SECURITY.md, CONTRIBUTING.md and issue templates.

## 1.1.3
- Docs: full Bangla README (docs/README.bn.md), linked from the main README.
- Packaging: `.gitattributes` keeps tests, docs and CI files out of the Composer dist; added `authors`, a `composer test` script and Bangla keywords.

## 1.1.2
- Added donation link (README, composer `funding`, GitHub Sponsor button).

## 1.1.1
- Docs: table of contents, "Why EasyBkash", API reference, error handling, configuration table, contributing section.

## 1.1.0
- Security: secrets hidden from dumps and not serializable; `executePayment()` can verify the expected amount and invoice; redirects only to HTTPS bKash domains (`allowed_redirect_hosts`); strict validation of amounts, ids, invoice numbers and callback URL (HTTPS required in live mode); TLS verify, no redirect following, timeouts; SHA-256 token cache key.
- Docs: beginner guide (docs/GETTING-STARTED.md), SECURITY.md, SEO README and FAQ.
- Breaking-ish: invalid amounts (text, zero, negative, more than 2 decimals) now throw `InvalidArgumentException`.

## 1.0.0
- First release (unit-tested with the HTTP fake; not yet run against bKash's sandbox for refund, searchTransaction and agreements): token (cached per account), Regular Checkout (URL) create / execute / query / search, refund, tokenized agreements, multi-account manager, Laravel service provider and facade.
