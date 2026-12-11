<?php

namespace Labstag\Service;

use Labstag\Entity\Page;
use Labstag\Enum\PageEnum;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\User\UserInterface;

class SiteService
{

    /**
     * @var array<string, mixed>|null|false
     */
    private array|false|null $favicon = false;

    public function __construct(
        #[AutowireIterator('labstag.datas')]
        private iterable $datas,
        private FileService $fileService,
        private ConfigurationService $configurationService,
        private TokenStorageInterface $tokenStorage,
    )
    {
    }

    public function asset(mixed $entity, string $field, bool $placeholder = true, bool $absolute = false): string
    {
        $configuration = $this->configurationService->getConfiguration();
        $data          = $this->getAsset($entity);
        if (is_null($entity) || is_null($data)) {
            return ($placeholder) ? 'https://picsum.photos/1200/1200?md5=' . bin2hex(random_bytes(16)) : '';
        }

        $file = $data->asset($entity, $field);

        if ('' !== $file) {
            return $absolute ? $configuration->getUrl() . $file : $file;
        }

        if (!$placeholder) {
            return '';
        }

        $dataPlaceholder = $data->placeholder();
        if ('' !== $dataPlaceholder) {
            return $absolute ? $configuration->getUrl() . $dataPlaceholder : $dataPlaceholder;
        }

        return 'https://picsum.photos/1200/1200?md5=' . md5((string) $entity->getId());
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getFileFavicon(): ?array
    {
        if (false !== $this->favicon) {
            return $this->favicon;
        }

        $this->favicon = $this->getFavicon('favicon.ico') ?? $this->getFavicon('favicon');

        return $this->favicon;
    }

    public function getTitleMeta(object $entity): ?string
    {
        foreach ($this->datas as $data) {
            if ($data->supportsData($entity)) {
                return $data->getTitleMeta($entity);
            }
        }

        return '';
    }

    public function isEnable(object $entity): bool
    {
        return $entity->isEnable() || $this->getUser() instanceof UserInterface;
        // Vérifier les droits de l'utilisateur
    }

    /**
     * @param mixed[] $data
     */
    public function isHome(array $data): bool
    {
        return isset($data['entity']) && $data['entity'] instanceof Page && PageEnum::HOME->value == $data['entity']->getType();
    }

    private function getAsset(mixed $entity): ?object
    {
        if (is_null($entity)) {
            return null;
        }

        foreach ($this->datas as $data) {
            if (!$data->supportsAsset($entity)) {
                continue;
            }

            return $data;
        }

        return null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function getFavicon(string $type): ?array
    {
        $file = $this->fileService->getFileInAdapter('assets', 'manifest.json');
        if (null === $file || !is_file($file)) {
            return null;
        }

        $json = json_decode((string) file_get_contents($file), true);
        if (!is_array($json)) {
            return null;
        }

        $info = null;
        foreach ($json as $title => $file) {
            $info = null;
            if (0 === substr_count((string) $title, $type)) {
                continue;
            }

            $file          = str_replace('/assets/', '', $file);
            $fileInAdapter = $this->fileService->getFileInAdapter('assets', $file);
            if (is_null($fileInAdapter)) {
                continue;
            }

            $info = $this->fileService->getInfoImage($fileInAdapter);
            if (!is_array($info['data'])) {
                continue;
            }

            if (0 === substr_count((string) $info['data']['type'], 'image')) {
                continue;
            }

            break;
        }

        if (is_null($info)) {
            return null;
        }

        return $info;
    }

    private function getUser(): ?UserInterface
    {
        $token = $this->tokenStorage->getToken();

        return $token instanceof TokenInterface ? $token->getUser() : null;
    }
}
