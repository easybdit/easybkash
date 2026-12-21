# Security Policy

## Supported versions

The latest release receives security fixes. Please update with `composer update easybdit/easybkash` and run `composer audit`.

## What the package defends against

Secret leaks (dumps, logs, serialization), tampered or mismatched payments (amount, invoice, transaction status), open redirects (only HTTPS bKash domains), URL and header injection (strict ids, versions and callback URL), unsafe transport (TLS verify on, no redirects followed, timeouts) and cross-account token mix-ups (per-account hashed cache key).

What it cannot do for you: protect your `.env`, your database, your callback route or your order logic. See the checklist in the README.

## Reporting a vulnerability

Please do **not** open a public issue. Use GitHub's private reporting:
https://github.com/easybdit/easybkash/security/advisories/new

Include the package version, what you found and how to reproduce it. You will get an answer within a few days, and a fix and credit once it is released.

## Never share

Do not post bKash `app_key`, `app_secret`, username or password in issues, logs or screenshots. If you did, rotate them with bKash right away.
