<?php

namespace Tests;

use ByJG\Mail\Envelope;
use ByJG\Mail\Exception\MailApiException;
use ByJG\Mail\Wrapper\SendMailWrapper;
use ByJG\Util\Uri;

class SendMailWrapperTest extends BaseTestWrapper
{
    /**
     * Sends the envelope and returns every mail() call it made, without calling mail()
     *
     * @return array<int, array{to: string, subject: string, body: string, headers: string, params: ?string}>
     */
    protected function doMockedRequest(Envelope $envelope, bool $accepted = true): array
    {
        $wrapper = new class (new Uri('sendmail://localhost')) extends SendMailWrapper {
            public array $calls = [];
            public bool $accepted = true;

            #[\Override]
            protected function phpMail(string $to, string $subject, string $body, string $headers, ?string $params): bool
            {
                $this->calls[] = ['to' => $to, 'subject' => $subject, 'body' => $body, 'headers' => $headers, 'params' => $params];
                return $this->accepted;
            }
        };
        $wrapper->accepted = $accepted;

        $wrapper->send($envelope);

        return $wrapper->calls;
    }

    protected function getThreeToEnvelope(): Envelope
    {
        $envelope = $this->getFullEnvelope();
        $envelope->addTo('to3@email.com');
        return $envelope;
    }

    /**
     * @return string[] The names of the header fields, in order
     */
    protected function headerNames(string $headers): array
    {
        preg_match_all('~^([^\s:]+):~m', $headers, $matches);
        return $matches[1];
    }

    public function testOneMailCallForAllRecipients(): void
    {
        $calls = $this->doMockedRequest($this->getThreeToEnvelope());

        $this->assertCount(1, $calls);
        $this->assertEquals('John <to@email.com>, Name <to2@email.com>, to3@email.com', $calls[0]['to']);
    }

    public function testToAndSubjectAreNotInTheHeaders(): void
    {
        [$call] = $this->doMockedRequest($this->getThreeToEnvelope());

        // mail() writes the To and Subject headers from its arguments
        $this->assertEquals(
            ['Date', 'From', 'Cc', 'Bcc', 'Reply-To', 'Message-ID', 'X-Mailer', 'MIME-Version', 'Content-Type',
                'Content-Transfer-Encoding'],
            $this->headerNames($call['headers'])
        );
        $this->assertEquals(
            'Subject in 中国 and русский and português',
            iconv_mime_decode($call['subject'], 0, 'UTF-8')
        );
        $this->assertDoesNotMatchRegularExpression('~[^\x20-\x7E\r\n]~', $call['subject']);
    }

    public function testBccHeaderOnceWithCrlfLineEndings(): void
    {
        [$call] = $this->doMockedRequest($this->getThreeToEnvelope());

        // sendmail -t reads the recipients from To, Cc and Bcc, and removes Bcc
        $this->assertEquals(1, preg_match_all('~^Bcc: ~mi', $call['headers']));
        $this->assertStringContainsString("\r\nBcc: bcc1@email.com, bcc2@email.com\r\n", $call['headers']);
        $this->assertStringContainsString("\r\nCc: cc1@email.com, cc2@email.com\r\n", $call['headers']);
        $this->assertDoesNotMatchRegularExpression('~(?<!\r)\n~', $call['headers']);
        $this->assertDoesNotMatchRegularExpression('~\r(?!\n)~', $call['headers']);
    }

    public function testBodyIsIntact(): void
    {
        [$call] = $this->doMockedRequest($this->getThreeToEnvelope());

        $this->assertEquals(
            "--b1=_boundarydelimiter\r\n"
            . "Content-Type: text/plain; charset=us-ascii\r\n"
            . "\r\n"
            . "# Title\r\n"
            . "\r\n"
            . "Body\r\n"
            . "\r\n"
            . "--b1=_boundarydelimiter\r\n"
            . "Content-Type: text/html; charset=us-ascii\r\n"
            . "\r\n"
            . "<h1>Title</h1>Body\r\n"
            . "\r\n"
            . "\r\n"
            . "--b1=_boundarydelimiter--\r\n",
            $this->fixVariableFields($call['body'])
        );
        $this->assertStringContainsString(
            "Content-Type: multipart/alternative;\r\n boundary=\"b1=_boundarydelimiter\"",
            $this->fixVariableFields($call['headers'])
        );
    }

    public function testTheFromAddressIsTheEnvelopeSender(): void
    {
        [$call] = $this->doMockedRequest($this->getThreeToEnvelope());

        // sendmail -f sets the Return-Path, where bounces go
        $this->assertSame('-ffrom@email.com', $call['params']);
    }

    public function testAMessageMailDoesNotAcceptThrows(): void
    {
        $this->expectException(MailApiException::class);
        $this->doMockedRequest($this->getThreeToEnvelope(), false);
    }
}
