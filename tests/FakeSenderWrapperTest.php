<?php

namespace Tests;




use ByJG\Mail\Envelope;
use ByJG\Mail\Exception\InvalidEMailException;
use ByJG\Mail\SendResult;
use ByJG\Mail\Wrapper\FakeSenderWrapper;
use ByJG\Util\Uri;

class FakeSenderWrapperTest extends BaseTestWrapper
{
    /**
     * @param Envelope $envelope
     * @return SendResult
     */
    public function doFakeSend(Envelope $envelope): SendResult
    {
        $uri = new Uri('fake://user:password@domain.com');
        $wrapper = new FakeSenderWrapper($uri);

        return $wrapper->send($envelope);
    }

    public function testBasicEnvelope(): void
    {
        $envelope = $this->getBasicEnvelope();

        $result = $this->doFakeSend($envelope);

        $this->assertTrue($result->success);
        $this->assertEquals('fake-id-123', $result->id);
    }

    public function testFullEnvelope(): void
    {
        $envelope = $this->getFullEnvelope();

        $result = $this->doFakeSend($envelope);

        $this->assertTrue($result->success);
        $this->assertEquals('fake-id-123', $result->id);
    }

    public function testAttachmentEnvelope(): void
    {
        $envelope = $this->getAttachmentEnvelope();

        $result = $this->doFakeSend($envelope);

        $this->assertTrue($result->success);
        $this->assertEquals('fake-id-123', $result->id);
    }

    public function testSentEnvelopesAreKeptInOrder(): void
    {
        FakeSenderWrapper::clear();
        $first = $this->getBasicEnvelope();
        $second = $this->getFullEnvelope();

        $this->doFakeSend($first);
        $this->doFakeSend($second);

        $this->assertSame([$first, $second], FakeSenderWrapper::getSent());
    }

    public function testClearForgetsSentEnvelopes(): void
    {
        $this->doFakeSend($this->getBasicEnvelope());
        $this->assertNotEmpty(FakeSenderWrapper::getSent());

        FakeSenderWrapper::clear();

        $this->assertSame([], FakeSenderWrapper::getSent());
    }

    public function testEnvelopeWithoutRecipientIsRejectedAndNotKept(): void
    {
        FakeSenderWrapper::clear();
        $envelope = new Envelope('from@email.com', '', 'Subject', 'Body');

        try {
            $this->doFakeSend($envelope);
            $this->fail('InvalidEMailException was not thrown');
        } catch (InvalidEMailException $e) {
            $this->assertEquals('Destination Email was not provided', $e->getMessage());
        }

        $this->assertSame([], FakeSenderWrapper::getSent());
    }

    public function testEnvelopeWithoutSenderIsRejected(): void
    {
        $envelope = new Envelope('', 'to@email.com', 'Subject', 'Body');

        $this->expectException(InvalidEMailException::class);
        $this->expectExceptionMessage('From email was not provided');

        $this->doFakeSend($envelope);
    }

    public function testEmbedImageEnvelope(): void
    {
        $envelope = $this->getEmbedImageEnvelope();

        $result = $this->doFakeSend($envelope);

        $this->assertTrue($result->success);
        $this->assertEquals('fake-id-123', $result->id);
    }
}
