<?php

namespace Tests;

use Aws\CommandInterface;
use Aws\MockHandler;
use Aws\Result;
use Aws\Ses\SesClient;
use ByJG\Mail\Envelope;
use ByJG\Mail\Override\PHPMailerOverride;
use ByJG\Mail\Wrapper\AmazonSesWrapper;
use ByJG\Mail\Wrapper\PHPMailerWrapper;
use ByJG\Util\Uri;
use PHPUnit\Framework\TestCase;

/**
 * A BCC address is a blind-copy recipient: it is delivered to, and never written into the message.
 */
class BccRecipientsTest extends TestCase
{
    private function envelope(): Envelope
    {
        $envelope = new Envelope('from@email.com', 'to@email.com', 'Subject', '<b>Body</b>');
        $envelope->addCC('cc@email.com');
        $envelope->addBCC('bcc1@email.com');
        $envelope->addBCC('bcc2@email.com', 'Hidden Name');

        return $envelope;
    }

    public function testSmtpAddsBccAsRecipientAndNotAsHeader(): void
    {
        $mailer = $this->getMockBuilder(PHPMailerOverride::class)
            ->onlyMethods(['send', 'getLastMessageID'])
            ->setConstructorArgs([true])
            ->getMock();
        $mailer->method('send')->willReturn(true);
        $mailer->method('getLastMessageID')->willReturn('id');

        $wrapper = $this->getMockBuilder(PHPMailerWrapper::class)
            ->onlyMethods(['getMailer'])
            ->setConstructorArgs([new Uri('smtp://username:password@host:25')])
            ->getMock();
        $wrapper->method('getMailer')->willReturn($mailer);

        $wrapper->send($this->envelope());

        $this->assertEquals(
            [['bcc1@email.com', ''], ['bcc2@email.com', 'Hidden Name']],
            $mailer->getBccAddresses()
        );
        $mailer->preSend();
        $this->assertStringNotContainsStringIgnoringCase('bcc', $mailer->getFullMessageEnvelope());
    }

    public function testSesSendsBccAsDestinationAndNotAsHeader(): void
    {
        $sent = null;
        $client = new SesClient([
            'region' => 'us-east-1',
            'version' => 'latest',
            'credentials' => false,
            'handler' => new MockHandler([
                function (CommandInterface $command) use (&$sent) {
                    $sent = $command->toArray();
                    return new Result(['MessageId' => 'id']);
                },
            ]),
        ]);

        $wrapper = $this->getMockBuilder(AmazonSesWrapper::class)
            ->onlyMethods(['getSesClient'])
            ->setConstructorArgs([new Uri('ses://ACCESS_KEY_ID:SECRET_KEY@REGION')])
            ->getMock();
        $wrapper->method('getSesClient')->willReturn($client);

        $wrapper->send($this->envelope());

        $this->assertEquals(
            ['to@email.com', 'cc@email.com', 'bcc1@email.com', 'bcc2@email.com'],
            $sent['Destinations']
        );
        $this->assertStringNotContainsStringIgnoringCase('bcc', (string)$sent['RawMessage']['Data']);
    }
}
