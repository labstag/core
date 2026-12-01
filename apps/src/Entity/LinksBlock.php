<?php

namespace Labstag\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class LinksBlock extends Block
{
    #[ORM\Column(nullable: true)]

    /**
     * @var array<mixed>|null
     */
    private ?array $data = null;

    #[ORM\Column(nullable: true)]

    /**
     * @var array<mixed>|null
     */
    private ?array $links = null;

    /**
     * @return array<mixed>|null
     */
    public function getData(): ?array
    {
        return $this->data;
    }

    /**
     * @return array<mixed>|null
     */
    public function getLinks(): ?array
    {
        return $this->links;
    }

    /**
     * @param array<mixed>|null $data
     */
    public function setData(?array $data): static
    {
        $this->data = $data;

        return $this;
    }

    /**
     * @param array<mixed>|null $links
     */
    public function setLinks(?array $links): static
    {
        $this->links = $links;

        return $this;
    }
}
