# Changelog - Version 7.0

> **Status: in development.** This document tracks changes landing on the `7.0` branch.
> Nothing here is released yet, and the contents may still change.

## Breaking Changes

- `FakeSenderWrapper::send()` now validates the envelope like the other wrappers: an
  envelope without a recipient or a sender throws `InvalidEMailException` and is not kept.
  Before, it was accepted. A test that sends such an envelope through the fake must set
  the recipient and the sender, or expect the exception.
- `SendMailWrapper::send()` throws `MailApiException` when `mail()` does not accept the
  message. Before, it returned a successful `SendResult` whatever `mail()` returned. Code
  that sends through `sendmail://` should catch it like the other wrappers' errors.

## New Features

- `FakeSenderWrapper` keeps every envelope it is given. `FakeSenderWrapper::getSent()`
  returns them, oldest first, and `FakeSenderWrapper::clear()` forgets them, so a test can
  check what the application would have sent. Sending still does nothing and always
  succeeds.

## Bug Fixes

- `MailerFactory::create()` accepted any PSR-7 `UriInterface`, but passed it as is to the
  wrappers, whose constructors require `ByJG\Util\Uri`, so another implementation (e.g.
  `GuzzleHttp\Psr7\Uri`) threw a `TypeError`. It is now converted to a `ByJG\Util\Uri`.
- `Envelope::getBodyText()` turned any tag starting with `h` into a title, so `<html>`,
  `<head>` and `<hr>` broke the plain text version. Only `<h1>` to `<h6>` become `# ` lines now.
- `PHPMailerWrapper::send()` had a `MailApiException` branch that could never run: the mailer
  throws on errors, so a failed SMTP send throws `PHPMailer\PHPMailer\Exception`, as
  documented. The dead branch is removed; the behaviour is unchanged.
- BCC addresses were written as a `Bcc:` header of the message (GHSA-499v-8fr4-x4r7, also
  fixed in 6.0.1). Over SMTP every recipient could see them and they did not receive the mail.
  `PHPMailerWrapper` now adds them as BCC recipients. `AmazonSesWrapper` also put the header
  into the raw message; it now leaves it out and lists To, CC and BCC in `Destinations`.
  `SendMailWrapper` still passes the `Bcc:` header to `mail()`: sendmail reads the recipients
  from it and removes it before delivery.
- `SendMailWrapper` called `mail()` once per To address. `sendmail -t` delivers each call to
  every To, Cc and Bcc address, so with N To addresses each recipient got N copies. The
  headers also had `To:` and `Subject:` twice (mail() adds them again), one `Bcc:` line per
  address ending in `\n` instead of `\r\n`, and a subject that was not MIME-encoded. It now
  calls `mail()` once, with the headers PHPMailer builds for `mail()` (no To and Subject, one
  `Bcc:` line, CRLF line endings).
- `SendMailWrapper` did not pass the sender to sendmail, so the Return-Path (where bounces
  go) was the server's default. It now passes `-f<from address>`, as PHPMailer does: only
  for a valid, shell-safe address, and only when `sendmail_path` does not set `-f` itself.

## Requirements

- PHP 8.3, 8.4, 8.5 and 8.6 are now supported: `"php": ">=8.3 <8.7"`.
  The previous `<8.6` upper bound excluded PHP 8.6, since `<8.6` is exclusive.

### ByJG dependencies

- `byjg/convert` is now `^7.0`.
- `byjg/webrequest` is now `^7.0`.

While 7.0 is unreleased these resolve to `7.0.x-dev` from each component's
`7.0` branch, via `minimum-stability: dev` with `prefer-stable: true`.

## Toolchain

- PHPUnit updated to `^12.5`.
- Psalm is installed as `psalm/phar` instead of `vimeo/psalm`.

  `vimeo/psalm` lists the PHP versions it supports and no published release includes
  8.6, so as a dev dependency it made `composer install` fail on the 8.6 build job
  before any test ran. `psalm/phar` requires only `php ^8.2` and bundles its own
  dependencies, so it installs on every PHP version in the matrix and cannot conflict
  with the project's. Psalm itself still refuses to *run* on 8.6, which is why the
  Psalm job uses 8.5. `composer psalm` runs it.

- PHPUnit 13 is deliberately **not** used. It requires PHP `>=8.4.1`, breaking the
  8.3 floor.

## Continuous Integration

- The build matrix now includes PHP 8.6.
- The Psalm job runs on PHP 8.5.

## Housekeeping

- `phpunit.xml.dist` renamed to `phpunit.xml`.
- The wrapper tests now run. They were named `*TestWrapper.php`, which PHPUnit's default
  `Test.php` suffix skips, so the Amazon SES, FakeSender, Mailgun and PHPMailer tests had
  not been running. They are renamed to `*WrapperTest.php`. The Amazon SES test, broken
  unnoticed since `getSesClient()` gained its `SesClient` return type, now uses the SDK's
  `Aws\MockHandler` instead of the `MockSender` stand-in, which is removed.
- `phpunit.xml` sets `ignoreIndirectDeprecations="true"`. PHP 8.6 deprecates `is` as a class
  name, and `guzzlehttp/promises` (required by the AWS SDK) has a class called `Is`.
  Deprecations raised inside this package's own `src/` still fail the suite.
