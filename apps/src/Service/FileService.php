<?php

namespace Labstag\Service;

use Essence\Media;
use Labstag\Entity\Season;
use Labstag\Service\File\FileCleanupService;
use Labstag\Service\File\FileImportService;
use Labstag\Service\File\FileStorageService;
use Labstag\Service\File\FileUploadService;
use Symfony\Component\PropertyAccess\PropertyPathInterface;

class FileService
{
    public function __construct(
        private FileStorageService $fileStorageService,
        private FileCleanupService $fileCleanupService,
        private FileImportService $fileImportService,
        private FileUploadService $fileUploadService,
    )
    {
    }

    public function asset(mixed $entity, string $field): string
    {
        return $this->fileUploadService->asset($entity, $field);
    }

    public function deleteAll(): void
    {
        $this->fileCleanupService->deleteAll();
    }

    public function deletedFileByEntities(): void
    {
        $this->fileCleanupService->deletedFileByEntities();
    }

    public function getBasePath(mixed $entity, string $type): string
    {
        return $this->fileStorageService->getBasePath($entity, $type);
    }

    public function getFileInAdapter(string $type, string $fileName): ?string
    {
        return $this->fileStorageService->getFileInAdapter($type, $fileName);
    }

    /**
     * @return mixed[]
     */
    public function getFiles(): array
    {
        return $this->fileStorageService->getFiles();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getFilesByAdapter(string $type, string $file = ''): array
    {
        return $this->fileStorageService->getFilesByAdapter($type, $file);
    }

    public function getFullBasePath(mixed $entity, string $type): string
    {
        return $this->fileStorageService->getFullBasePath($entity, $type);
    }

    /**
     * @return array<int, mixed>
     */
    public function getimportCsvFile(string $path, string $delimiter = ','): array
    {
        return $this->fileImportService->getimportCsvFile($path, $delimiter);
    }

    /**
     * @return array<int, mixed>
     */
    public function getimportXmlFile(string $path): array
    {
        return $this->fileImportService->getimportXmlFile($path);
    }

    /**
     * @return array<string, mixed>
     */
    public function getInfoImage(string $file): array
    {
        return $this->fileUploadService->getInfoImage($file);
    }

    /**
     * @param mixed[]|object $entity
     * @return mixed[]
     */
    public function getMappingForEntity(object|array $entity): array
    {
        return $this->fileUploadService->getMappingForEntity($entity);
    }

    public function getMediaByUrl(?string $url): ?Media
    {
        return $this->fileUploadService->getMediaByUrl($url);
    }

    public function getSizeFormat(int $size): string
    {
        return $this->fileUploadService->getSizeFormat($size);
    }

    public function saveFileInAdapter(string $type, string $fileName, mixed $content): null
    {
        $this->fileStorageService->saveFileInAdapter($type, $fileName, $content);

        return null;
    }

    /**
     * @param array<int, string> $files
     */
    public function setImgPatchwork(?Season $season, array $files): ?string
    {
        return $this->fileUploadService->setImgPatchwork($season, $files);
    }

    public function setUploadedFile(string $filePath, object $entity, string|PropertyPathInterface $type): bool
    {
        return $this->fileUploadService->setUploadedFile($filePath, $entity, $type);
    }
}
