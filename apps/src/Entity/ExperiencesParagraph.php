<?php

namespace Labstag\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class ExperiencesParagraph extends Paragraph
{

    #[ORM\Column(length: 255, nullable: true)]
    protected ?string $title = null;

    /**
     * @var array<mixed>|null
     */
    #[ORM\Column(nullable: true)]
    private ?array $skills = null;

    /**
     * @return array<mixed>|null
     */
    public function getSkills(): ?array
    {
        return $this->skills;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    /**
     * @param array<mixed>|null $skills
     */
    public function setSkills(?array $skills): static
    {
        $this->skills = $skills;

        return $this;
    }

    public function setTitle(?string $title): static
    {
        $this->title = $title;

        return $this;
    }
}
