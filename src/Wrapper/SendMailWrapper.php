<?php

namespace ByJG\Mail\Wrapper;

use ByJG\Mail\Envelope;
use ByJG\Mail\Exception\MailApiException;
use ByJG\Mail\Exception\InvalidEMailException;
use ByJG\Mail\Exception\InvalidMessageFormatException;
use ByJG\Mail\SendResult;
use PHPMailer\PHPMailer\Exception;

/**
 * Class SendMailWrapper
 *
 * sendmail://localhost
 *
 * @package ByJG\Mail\Wrapper
 */
class SendMailWrapper extends PHPMailerWrapper
{

    #[\Override]
    public static function schema(): array
    {
        return ['sendmail'];
    }

    /**
     * @param Envelope $envelope
     * @return SendResult
     * @throws Exception
     * @throws MailApiException When mail() does not accept the message
     * @throws InvalidEMailException
     * @throws InvalidMessageFormatException
     */
    #[\Override]
    public function send(Envelope $envelope): SendResult
    {
        $this->validate($envelope);

        $mail = $this->prepareMailer($envelope);

        // PHPMailer's mail() mode builds the headers mail() expects: no To and no Subject (mail() writes
        // them from its arguments), a Bcc header for sendmail -t to read, and CRLF line endings
        $mail->isMail();
        $messageParts = $mail->getMessageEnvelopeParts();

        $to = trim(substr($mail->addrAppend('To', $mail->getToAddresses()), strlen('To:')));
        $subject = $mail->encodeHeader($mail->secureHeader($mail->Subject));

        // A single call: sendmail -t delivers to every address in the To, Cc and Bcc headers
        $accepted = $this->phpMail(
            $to,
            $subject,
            $messageParts['body'],
            $messageParts['header'],
            $mail->getSendmailParams()
        );
        if (!$accepted) {
            throw new MailApiException('mail() did not accept the message for delivery');
        }

        return new SendResult(true, $mail->getLastMessageID());
    }

    /**
     * Calls PHP's mail(). The only place that talks to the system: a test can override it.
     *
     * @param string|null $params The extra sendmail parameters (the envelope sender), or null for none
     */
    protected function phpMail(string $to, string $subject, string $body, string $headers, ?string $params): bool
    {
        if ($params === null) {
            return mail($to, $subject, $body, $headers);
        }

        return mail($to, $subject, $body, $headers, $params);
    }
}
