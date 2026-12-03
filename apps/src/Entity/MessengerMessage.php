<?php

namespace Labstag\Entity;

use DateTimeZone;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'messenger_messages')]
class MessengerMessage
{

    #[ORM\Column(name: 'available_at', type: Types::DATETIME_IMMUTABLE)]
    private DateTimeImmutable $availableAt;

    #[ORM\Column(type: Types::TEXT)]
    private string $body;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'delivered_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?DateTimeImmutable $deliveredAt = null;

    #[ORM\Column(type: Types::TEXT)]
    private string $headers;

    #[ORM\Id]
    #[ORM\Column(type: Types::BIGINT)]
    #[ORM\GeneratedValue]
    private ?int $id = null;

    #[ORM\Column(name: 'queue_name', type: Types::STRING, length: 190)]
    private string $queueName;

    public function __construct()
    {
        $this->availableAt = new DateTimeImmutable();
        $this->body        = '';
        $this->createdAt   = new DateTimeImmutable();
        $this->headers     = '';
        $this->queueName   = '';
    }

    public function getAvailableAt(): DateTimeImmutable
    {
        return $this->asUtc($this->availableAt);
    }

    public function getBody(): string
    {
        return $this->body;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->asUtc($this->createdAt);
    }

    public function getDeliveredAt(): ?DateTimeImmutable
    {
        return $this->deliveredAt instanceof DateTimeImmutable ? $this->asUtc($this->deliveredAt) : null;
    }

    public function getHeaders(): string
    {
        return $this->headers;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getQueueName(): string
    {
        return $this->queueName;
    }

    public function getStatus(): string
    {
        if ('failed' === $this->queueName) {
            return 'failed';
        }

        if ($this->deliveredAt instanceof DateTimeImmutable) {
            return 'processing';
        }

        return 'pending';
    }

    private function asUtc(DateTimeImmutable $dateTime): DateTimeImmutable
    {
        return new DateTimeImmutable($dateTime->format('Y-m-d H:i:s.u'), new DateTimeZone('UTC'));
    }
}
