<?php

namespace ByJG\Mail\Override;

use ByJG\Mail\Exception\InvalidMessageFormatException;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

class PHPMailerOverride extends PHPMailer
{
    public function __construct($exceptions = null)
    {
        parent::__construct($exceptions);
        $this->XMailer = 'PHPMailer (https://github.com/PHPMailer/PHPMailer)';
    }

    /**
     * @return string
     * @throws InvalidMessageFormatException
     * @throws Exception
     */
    public function getFullMessageEnvelope(): string
    {
        $parts = $this->getMessageEnvelopeParts();

        return $parts['header'] . $parts['body'];
    }

    /**
     * @return array
     * @throws InvalidMessageFormatException
     * @throws Exception
     */
    public function getMessageEnvelopeParts(): array
    {
        if (!$this->preSend()) {
            throw new InvalidMessageFormatException('Invalid Message Format');
        }

        return ["header" => $this->MIMEHeader, "body" => $this->MIMEBody];
    }

    /**
     * The extra parameter for mail(): "-f<sender>", so sendmail sets the Return-Path (where bounces go).
     * The same rule PHPMailer applies in its own mailSend(): only a valid, shell-safe address, and only when
     * sendmail_path does not set -f already.
     */
    public function getSendmailParams(): ?string
    {
        if (empty($this->Sender)
            || !static::validateAddress($this->Sender)
            || !static::isShellSafe($this->Sender)
            || str_contains((string)ini_get('sendmail_path'), ' -f')
        ) {
            return null;
        }

        return '-f' . $this->Sender;
    }
}
