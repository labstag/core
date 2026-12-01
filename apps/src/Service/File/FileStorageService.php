<?php

namespace Labstag\Service\File;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Vich\UploaderBundle\Mapping\PropertyMappingFactoryInterface;

class FileStorageService
{
    /**
     * @param iterable<mixed> $fileStorages
     */
    public function __construct(
        #[AutowireIterator('labstag.filestorage')]
        private readonly iterable $fileStorages,
        private ParameterBagInterface $parameterBag,
        private PropertyMappingFactoryInterface $propertyMappingFactory,
    )
    {
    }

    public function getBasePath(mixed $entity, string $type): string
    {
        $object = $this->propertyMappingFactory->fromField(new $entity(), $type);
        if (is_null($object)) {
            return '';
        }

        return $object->getUriPrefix();
    }

    public function getFileInAdapter(string $type, string $fileName): ?string
    {
        $fileSystem = null;
        foreach ($this->fileStorages as $fileStorage) {
            if ($fileStorage->getType() == $type) {
                $fileSystem = $fileStorage->getFilesystem();
            }
        }

        if (is_null($fileSystem) || !$fileSystem->has($fileName)) {
            return null;
        }

        return str_replace(
            '%kernel.project_dir%',
            $this->parameterBag->get('kernel.project_dir'),
            $fileSystem->publicUrl($fileName)
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function getFiles(): array
    {
        $files = [];
        foreach ($this->fileStorages as $fileStorage) {
            $type = $fileStorage->getType();
            if (in_array($type, ['private', 'public'])) {
                continue;
            }

            $files[$type] = $fileStorage->getFilesByDirectory($fileStorage->getFilesystem(), '');
        }

        return $files;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getFilesByAdapter(string $type, string $file = ''): array
    {
        foreach ($this->fileStorages as $fileStorage) {
            if ($fileStorage->getType() == $type) {
                return $fileStorage->getFilesByDirectory($fileStorage->getFilesystem(), $file);
            }
        }

        return [];
    }

    public function getFullBasePath(mixed $entity, string $type): string
    {
        $basePath = $this->getBasePath($entity, $type);

        return $this->parameterBag->get('kernel.project_dir') . '/public' . $basePath;
    }

    public function saveFileInAdapter(string $type, string $fileName, mixed $content): void
    {
        foreach ($this->fileStorages as $fileStorage) {
            if ($fileStorage->getType() === $type) {
                $fileStorage->saveFileInAdapter($fileName, $content);

                return;
            }
        }
    }
}
