---
sidebar_position: 3
---

# Connection Strings

Connection strings define how to connect to mail services. They follow a URI format:

```text
scheme://username:password@host:port
```

## URI Components

| Part       | Description                                                                    |
|:-----------|:-------------------------------------------------------------------------------|
| scheme     | The email scheme: smtp, ssl, tls, sendmail, mailgun, ses, fakesender, fake    |
| username   | The username for authentication                                                |
| password   | The password for authentication                                                |
| host       | The SMTP host or service endpoint                                             |
| port       | The SMTP port                                                                  |

:::note
The host is read in lowercase (PSR-7): `SMTP.Example.COM` becomes `smtp.example.com`.
Hosts, domains and AWS regions are case-insensitive or already lowercase, so this changes
nothing for them; never put a case-sensitive value (e.g. an API key) in the host part.
:::

## Available Schemes

| Scheme     | Description                        | URI Pattern                              | Wrapper Class      |
|:-----------|:-----------------------------------|:-----------------------------------------|:-------------------|
| smtp       | SMTP, no SSL/TLS forced (*)        | `smtp://username:password@host:25`       | PHPMailerWrapper   |
| tls        | SMTP over secure TLS connection    | `tls://username:password@host:587`       | PHPMailerWrapper   |
| ssl        | SMTP over secure SSL connection    | `ssl://username:password@host:465`       | PHPMailerWrapper   |
| sendmail   | PHP's built-in mail() function     | `sendmail://localhost`                   | SendMailWrapper    |
| mailgun    | Mailgun API                        | `mailgun://YOUR_API_KEY@YOUR_DOMAIN`     | MailgunApiWrapper  |
| ses        | Amazon SES API                     | `ses://ACCESS_KEY_ID:SECRET_KEY@REGION`  | AmazonSesWrapper   |
| fakesender | Testing (sends nothing)            | `fakesender://localhost`                 | FakeSenderWrapper  |
| fake       | Alias of `fakesender`              | `fake://localhost`                       | FakeSenderWrapper  |

(*) PHPMailer still upgrades the connection with STARTTLS when the server offers it.

## Examples

### SMTP with TLS

```php
$mailer = \ByJG\Mail\MailerFactory::create(
    'tls://username:password@smtp.example.com:587'
);
```

### Gmail

```php
$mailer = \ByJG\Mail\MailerFactory::create(
    'tls://your.email@gmail.com:your_app_password@smtp.gmail.com:587'
);
```

:::info
Gmail no longer accepts the account password over SMTP ("less secure apps" was removed).
Turn on 2-Step Verification and use an [App Password](https://support.google.com/accounts/answer/185833) as the password.
:::

### Mailgun API

```php
$mailer = \ByJG\Mail\MailerFactory::create(
    'mailgun://YOUR_API_KEY@YOUR_DOMAIN'
);
```

You can specify the region using a query parameter:

```php
// EU region
$mailer = \ByJG\Mail\MailerFactory::create(
    'mailgun://YOUR_API_KEY@YOUR_DOMAIN?region=eu'
);
```

Valid regions: `us` (default), `eu`

### Amazon SES

```php
$mailer = \ByJG\Mail\MailerFactory::create(
    'ses://ACCESS_KEY_ID:SECRET_KEY@us-east-1'
);
```

The region can be any valid AWS region (e.g., `us-east-1`, `eu-west-1`, etc.), written in lowercase.

### SendMail (PHP mail() function)

```php
$mailer = \ByJG\Mail\MailerFactory::create(
    'sendmail://localhost'
);
```

:::warning
You need to configure your email relay in `php.ini` for SendMail to work properly.
:::

The wrapper calls `mail()` once per envelope. PHP runs `sendmail -t`, which delivers the
message to every address in the To, Cc and Bcc headers and removes the Bcc header.
The From address is passed as the envelope sender (`-f`), so bounces go back to it, unless
`sendmail_path` in `php.ini` already sets `-f`. When `mail()` does not accept the message,
`send()` throws `MailApiException`.

### FakeSender (Testing)

```php
$mailer = \ByJG\Mail\MailerFactory::create(
    'fakesender://localhost'
);
```

The FakeSender wrapper sends nothing and returns success. Like the other wrappers it validates the envelope first: without a recipient or a sender it throws `InvalidEMailException`. It's useful for testing without actually sending emails.

It keeps every envelope it is given, so a test can check what would have been sent:

```php
use ByJG\Mail\Wrapper\FakeSenderWrapper;

FakeSenderWrapper::clear();                  // forget earlier sends
$service->requestPasswordReset($email);      // code under test sends through the mailer

$sent = FakeSenderWrapper::getSent();        // list<Envelope>, oldest first
$this->assertCount(1, $sent);
$this->assertEquals('Password Reset', $sent[0]->getSubject());
```
