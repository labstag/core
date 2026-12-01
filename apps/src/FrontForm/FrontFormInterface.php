<?php

namespace Labstag\FrontForm;

use Symfony\Component\Translation\TranslatableMessage;

interface FrontFormInterface
{
    public function getCode(): string;

    public function getForm(): string;

    public function getName(): TranslatableMessage;
}
