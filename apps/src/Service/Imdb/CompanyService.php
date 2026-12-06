<?php

namespace Labstag\Service\Imdb;

use Doctrine\ORM\EntityManagerInterface;
use Labstag\Api\TheMovieDbApi;
use Labstag\Entity\Company;
use Labstag\Message\CompanyMessage;
use Labstag\Repository\CompanyRepository;
use Labstag\Service\File\FileUploadService;
use Labstag\Service\MessageDispatcherService;
use Psr\Log\LoggerInterface;

class CompanyService
{
    public function __construct(
        private LoggerInterface $logger,
        private MessageDispatcherService $messageDispatcherService,
        private EntityManagerInterface $entityManager,
        private CompanyRepository $companyRepository,
        private FileUploadService $fileUploadService,
        private TheMovieDbApi $theMovieDbApi,
    )
    {
    }

    /**
     * @param array<mixed> $data
     */
    public function getCompany(array $data): Company
    {
        $filters = $this->entityManager->getFilters();
        if ($filters->has('softdeleteable') && $filters->isEnabled('softdeleteable')) {
            $filters->disable('softdeleteable');
        }

        $companies = $this->companyRepository->findBy(
            [
                'tmdb' => $data['id'],
            ]
        );
        if (0 === count($companies)) {
            $company = new Company();
            $company->setTitle($data['name']);
            $company->setTmdb($data['id']);
            $this->companyRepository->save($company);
            $this->messageDispatcherService->dispatch(new CompanyMessage($company->getId()));

            return $company;
        }

        $selectCompany = null;
        foreach ($companies as $position => $company) {
            if (0 != $position) {
                $this->companyRepository->delete($company);
                continue;
            }

            if (null != $company->getDeletedAt()) {
                $company->setDeletedAt();
            }

            $selectCompany = $company;
        }

        $this->companyRepository->save($selectCompany);
        $this->messageDispatcherService->dispatch(new CompanyMessage($selectCompany->getId()));

        return $selectCompany;
    }

    public function update(Company $company): bool
    {
        $details = $this->theMovieDbApi->getDetailsCompany($company);
        if (is_null($details['tmdb'])) {
            $this->companyRepository->delete($company);
            $this->logger->error('Company not found TMDB id ' . $company->getTmdb());

            return false;
        }

        $statuses = [
            $this->updateCompany($company, $details),
            $this->updateImageCompany($company, $details),
        ];

        return in_array(true, $statuses, true);
    }

    /**
     * @param array<mixed> $data
     */
    private function updateCompany(Company $company, array $data): bool
    {
        $company->setTitle($data['tmdb']['name']);
        $company->setUrl($data['tmdb']['homepage'] ?? null);

        return true;
    }

    /**
     * @param array<mixed> $data
     */
    private function updateImageCompany(Company $company, array $data): bool
    {
        $poster = $this->theMovieDbApi->images()->getLogoUrl($data['tmdb']['logo_path'] ?? '');
        if (is_null($poster)) {
            return false;
        }

        $this->fileUploadService->setUploadedFile($poster, $company, 'imgFile');

        return true;
    }
}
