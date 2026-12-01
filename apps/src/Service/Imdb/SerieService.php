<?php

namespace Labstag\Service\Imdb;

use Labstag\Entity\Season;
use Labstag\Entity\Serie;
use Labstag\Message\SeasonMessage;
use Labstag\Repository\SerieRepository;
use Labstag\Service\Imdb\Serie\ApiService;
use Labstag\Service\Imdb\Serie\CategoryService as SerieCategoryService;
use Labstag\Service\Imdb\Serie\CompanyService as SerieCompanyService;
use Labstag\Service\Imdb\Serie\DetailService;
use Labstag\Service\Imdb\Serie\ImageService;
use Labstag\Service\MessageDispatcherService;

class SerieService
{

    /**
     * @var array<string, mixed>
     */
    private array $country = [];

    /**
     * @var array<string, mixed>
     */
    private array $year = [];

    public function __construct(
        private MessageDispatcherService $messageDispatcherService,
        private PersonService $personService,
        private SeasonService $seasonService,
        private SerieRepository $serieRepository,
        private ApiService $apiService,
        private ImageService $imageService,
        private DetailService $detailService,
        private SerieCategoryService $categoryService,
        private SerieCompanyService $companyService,
    )
    {
    }

    /**
     * @return array<string, mixed>
     */
    public function getCountryForForm(): array
    {
        if ([] !== $this->country) {
            return $this->country;
        }

        $country    = $this->serieRepository->findAllUniqueCountries();

        $this->country = $country;

        return $country;
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    public function getSerieApi(array $data, int $page = 1): array
    {
        return $this->apiService->getSerieApi($data, $page);
    }

    /**
     * @return mixed[]
     */
    public function getSeriesChoice(): array
    {
        $series = $this->serieRepository->findBy(
            [],
            ['title' => 'ASC']
        );
        $choices = [];
        /** @var Serie $serie */
        foreach ($series as $serie) {
            $label           = $serie->getTitle();
            $id              = $serie->getId();
            $choices[$label] = $id;
        }

        return $choices;
    }

    /**
     * @return array<string, mixed>
     */
    public function getYearForForm(): array
    {
        if ([] !== $this->year) {
            return $this->year;
        }

        $data = $this->serieRepository->findAllUniqueYear();
        $year = [];
        foreach ($data as $value) {
            $year[$value] = $value;
        }

        $this->year = $year;

        return $year;
    }

    public function update(Serie $serie): bool
    {
        $details  = $this->apiService->getDetailsSerie($serie);
        if (!isset($details['tmdb']) || is_null($details['tmdb'])) {
            $this->serieRepository->delete($serie);

            return false;
        }

        $this->detailService->setCertification($serie, $details);
        $statuses = [
            $this->detailService->updateSerie($serie, $details),
            $this->detailService->updateOther($serie, $details),
            $this->detailService->setCitation($serie, $details),
            $this->detailService->setDescription($serie, $details),
            $this->detailService->setReleaseDate($serie, $details),
            $this->detailService->setLastreleaseDate($serie, $details),
            $this->imageService->updateImageBackdrop($serie, $details),
            $this->imageService->updateImagePoster($serie, $details),
            $this->categoryService->updateCategory($serie, $details),
            $this->detailService->updateTrailer($serie, $details),
            $this->companyService->updateCompany($serie, $details),
            $this->updateCredits($serie, $details),
            $this->updateSeasons($serie, $details),
        ];

        return in_array(true, $statuses, true);
    }

    /**
     * @param array<string, mixed> $details
     */
    private function updateCredits(Serie $serie, array $details): bool
    {
        $casting = $this->personService->getCasting($details);

        $serie->setCasting($casting);

        return true;
    }

    /**
     * @param array<string, mixed> $details
     */
    private function updateSeasons(Serie $serie, array $details): bool
    {
        $seasonData = (isset($details['tmdb']['seasons']) && is_array($details['tmdb']['seasons'])) ? $details['tmdb']['seasons'] : [];
        $seasons    = $this->seasonService->getSeasons($seasonData, $serie);
        foreach ($seasons as $season) {
            if (!$season instanceof Season) {
                continue;
            }

            if (is_null($season->getId())) {
                $this->seasonService->save($season);
            }

            if (!is_null($season->getId())) {
                $this->messageDispatcherService->dispatch(new SeasonMessage($season->getId()));
            }
        }

        return true;
    }

}
