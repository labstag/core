<?php

declare(strict_types=1);

namespace Labstag\Tests\Unit\Controller\Admin;

use Labstag\Controller\Admin\MessengerCrudController;
use Labstag\Message\SerieAllMessage;
use Labstag\Message\SerieMessage;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Stamp\DelayStamp;

final class MessengerCrudControllerTest extends TestCase
{
    #[Test]
    #[Group('unit')]
    public function formatAddslashedSerializedMessage(): void
    {
        $body   = addslashes(serialize(new Envelope(new SerieMessage('99'))));
        $result = MessengerCrudController::formatMessengerBody($body);

        $this->assertStringContainsString(SerieMessage::class, $result);
        $this->assertStringContainsString('serie: 99', $result);
    }

    #[Test]
    #[Group('unit')]
    public function formatEmptyBody(): void
    {
        $this->assertSame('', MessengerCrudController::formatMessengerBody(null));
        $this->assertSame('', MessengerCrudController::formatMessengerBody(''));
    }

    #[Test]
    #[Group('unit')]
    public function formatMessageWithoutProperties(): void
    {
        $body = serialize(new Envelope(new SerieAllMessage()));

        $this->assertSame(SerieAllMessage::class, MessengerCrudController::formatMessengerBody($body));
    }

    #[Test]
    #[Group('unit')]
    public function formatMessageWithProperties(): void
    {
        $body   = serialize(new Envelope(new SerieMessage('123')));
        $result = MessengerCrudController::formatMessengerBody($body);

        $this->assertStringContainsString(SerieMessage::class, $result);
        $this->assertStringContainsString('serie: 123', $result);
    }

    #[Test]
    #[Group('unit')]
    public function formatMessageWithStamps(): void
    {
        $body   = serialize(new Envelope(new SerieMessage('1'), [new DelayStamp(5000)]));
        $result = MessengerCrudController::formatMessengerBody($body);

        $this->assertStringContainsString(SerieMessage::class, $result);
        $this->assertStringContainsString('serie: 1', $result);
        $this->assertStringContainsString('delay: 5000', $result);
    }

    #[Test]
    #[Group('unit')]
    public function formatPlainSerializedMessage(): void
    {
        $body   = serialize(new SerieMessage('42'));
        $result = MessengerCrudController::formatMessengerBody($body);

        $this->assertStringContainsString(SerieMessage::class, $result);
        $this->assertStringContainsString('serie: 42', $result);
    }
}
