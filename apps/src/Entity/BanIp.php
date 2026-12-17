<?php

namespace Labstag\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;
use Labstag\Entity\Traits\TimestampableTrait;
use Labstag\Repository\BanIpRepository;
use Symfony\Bridge\Doctrine\IdGenerator\UuidGenerator;

#[ORM\Entity(repositoryClass: BanIpRepository::class)]
#[ORM\Index(name: 'IDX_BAN_IP_INTERNETPROTOCOL', columns: ['internet_protocol'])]
#[ORM\Index(name: 'IDX_BAN_IP_AUTO_CREATED', columns: ['automatic', 'created_at'])]
#[Gedmo\SoftDeleteable(fieldName: 'deletedAt', timeAware: false)]
class BanIp
{
    use SoftDeleteableEntity;
    use TimestampableTrait;

    #[ORM\Column(
        options: ['default' => false]
    )]
    protected bool $automatic = false;

    #[ORM\Column]
    protected ?bool $enable = null;

    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\Column(type: Types::GUID, unique: true)]
    #[ORM\CustomIdGenerator(class: UuidGenerator::class)]
    protected ?string $id = null;

    #[ORM\Column(length: 255)]
    protected ?string $internetProtocol = null;

    #[ORM\Column(length: 255, nullable: true)]
    protected ?string $reason = null;

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getInternetProtocol(): ?string
    {
        return $this->internetProtocol;
    }

    public function getReason(): ?string
    {
        return $this->reason;
    }

    public function isAutomatic(): bool
    {
        return $this->automatic;
    }

    public function isEnable(): ?bool
    {
        return $this->enable;
    }

    public function setAutomatic(bool $automatic): static
    {
        $this->automatic = $automatic;

        return $this;
    }

    public function setEnable(bool $enable): static
    {
        $this->enable = $enable;

        return $this;
    }

    public function setInternetProtocol(string $internetProtocol): static
    {
        $this->internetProtocol = $internetProtocol;

        return $this;
    }

    public function setReason(?string $reason): static
    {
        $this->reason = $reason;

        return $this;
    }
}
