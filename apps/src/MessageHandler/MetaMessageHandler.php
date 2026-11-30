<?php

namespace Labstag\MessageHandler;

use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Labstag\Entity\Meta;
use Labstag\Message\MetaMessage;
use Labstag\Repository\RepositoryAbstract;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class MetaMessageHandler
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    )
    {
    }

    public function __invoke(MetaMessage $metaMessage): void
    {
        $entity = $metaMessage->getEntity();
        try {
            $repository = $this->entityManager->getRepository($entity);
            assert($repository instanceof RepositoryAbstract);
            $items      = $repository->findAll();
            foreach ($items as $item) {
                $meta = $item->getMeta();
                if (!$meta instanceof Meta) {
                    continue;
                }

                $meta = new Meta();
                $item->setMeta($meta);
                $repository->save($item);
            }
        } catch (Exception $exception) {
            echo $exception->getMessage();
        }
    }
}
