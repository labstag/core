<?php

namespace Labstag\Service;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use ReflectionClass;
use Symfony\Component\Messenger\MessageBusInterface;
use Throwable;

/**
 * Service de dispatch de messages avec déduplication.
 * Évite de dispatcher plusieurs fois le même message identique dans une même requête.
 */
class MessageDispatcherService
{

    /**
     * @var array<string, DateTimeImmutable>
     */
    private array $dispatchedDates = [];

    /**
     * @var array<string, array<string, bool>>
     */
    private array $dispatchedMessages = [];

    public function __construct(
        private MessageBusInterface $messageBus,
        private ?EntityManagerInterface $entityManager = null,
    )
    {
    }

    /**
     * Dispatch un message seulement s'il n'a pas déjà été dispatché.
     *
     * @param object $message       Le message à dispatcher
     * @param array  $stamps        Les stamps Symfony Messenger optionnels
     * @param bool   $forceDispatch Force le dispatch même si déjà dispatché
     */
    public function dispatch(object $message, array $stamps = [], bool $forceDispatch = false): void
    {
        $messageKey = $this->getMessageKey($message);

        if (!$forceDispatch && $this->isAlreadyDispatched($messageKey)) {
            // Message déjà dispatché : on met juste à jour la date.
            $this->dispatchedDates[$messageKey] = new DateTimeImmutable();

            return;
        }

        // Vérifier en base qu'un message identique n'est pas déjà en attente.
        if (!$forceDispatch && $this->isAlreadyInDatabase($message)) {
            $this->markAsDispatched($messageKey);
            $this->dispatchedDates[$messageKey] = new DateTimeImmutable();

            return;
        }

        $this->markAsDispatched($messageKey);
        $this->dispatchedDates[$messageKey] = new DateTimeImmutable();
        $this->messageBus->dispatch($message, $stamps);
    }

    /**
     * Retourne le nombre de messages dispatchés par type.
     *
     * @return array<string, int>
     */
    public function getDispatchStats(): array
    {
        $stats = [];
        foreach ($this->dispatchedMessages as $className => $messages) {
            $stats[$className] = count($messages);
        }

        return $stats;
    }

    /**
     * Vérifie si un message a déjà été dispatché.
     */
    public function isAlreadyDispatched(string $messageKey): bool
    {
        $className = $this->extractClassName($messageKey);

        return isset($this->dispatchedMessages[$className][$messageKey]);
    }

    /**
     * Marque un message comme dispatché.
     */
    public function markAsDispatched(string $messageKey): void
    {
        $className = $this->extractClassName($messageKey);
        $this->dispatchedMessages[$className] ??= [];

        $this->dispatchedMessages[$className][$messageKey] = true;
    }

    /**
     * Réinitialise le cache des messages dispatchés.
     * Utile pour les tests ou pour réinitialiser l'état entre différentes requêtes.
     */
    public function reset(): void
    {
        $this->dispatchedMessages = [];
        $this->dispatchedDates    = [];
    }

    /**
     * Extrait le nom de classe depuis une clé de message.
     */
    private function extractClassName(string $messageKey): string
    {
        return explode('::', $messageKey)[0];
    }

    /**
     * Génère une clé unique pour un message basée sur sa classe et ses propriétés.
     */
    private function getMessageKey(object $message): string
    {
        $className       = $message::class;
        $reflectionClass = new ReflectionClass($message);
        $properties      = [];

        foreach ($reflectionClass->getProperties() as $reflectionProperty) {
            $value = $reflectionProperty->getValue($message);
            // Convertir les valeurs en string pour la comparaison
            $properties[$reflectionProperty->getName()] = $this->serializeValue($value);
        }

        ksort($properties);

        return $className . '::' . md5(serialize($properties));
    }

    /**
     * Vérifie en base (messenger_messages) qu'un message identique n'est pas déjà en attente.
     */
    private function isAlreadyInDatabase(object $message): bool
    {
        if (!$this->entityManager instanceof EntityManagerInterface) {
            return false;
        }

        try {
            $connection  = $this->entityManager->getConnection();
            $shortClass  = substr(strrchr($message::class, '\\\\') ?: $message::class, 1);
            $params      = ['%' . $shortClass . '%'];
            $sql         = 'SELECT COUNT(*) FROM messenger_messages WHERE body LIKE ?';

            $reflectionClass = new ReflectionClass($message);
            foreach ($reflectionClass->getProperties() as $reflectionProperty) {
                $value = $reflectionProperty->getValue($message);
                if (is_scalar($value) || null === $value) {
                    $params[] = '%' . $value . '%';
                    $sql      .= ' AND body LIKE ?';
                }
            }

            $count = $connection->fetchOne($sql, $params);

            return 0 < (int) $count;
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Sérialise une valeur pour la comparaison.
     */
    private function serializeValue(mixed $value): mixed
    {
        if (is_object($value)) {
            return spl_object_hash($value);
        }

        return $value;
    }
}
