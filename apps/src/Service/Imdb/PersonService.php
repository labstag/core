<?php

namespace Labstag\Service\Imdb;

use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Labstag\Api\TheMovieDbApi;
use Labstag\Entity\Person;
use Labstag\Message\PersonMessage;
use Labstag\Repository\PersonRepository;
use Labstag\Service\File\FileUploadService;
use Labstag\Service\MessageDispatcherService;

class PersonService
{
    public function __construct(
        private MessageDispatcherService $messageDispatcherService,
        private EntityManagerInterface $entityManager,
        private PersonRepository $personRepository,
        private FileUploadService $fileUploadService,
        private TheMovieDbApi $theMovieDbApi,
    )
    {
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function getCasting(array $data): array
    {
        $creditsData = $data['credits'] ?? [];
        if (!is_array($creditsData)) {
            return [];
        }

        $casting = [];
        foreach ($creditsData as $type => $credits) {
            if (!is_array($credits)) {
                continue;
            }

            foreach ($credits ?? [] as $credit) {
                $person           = $this->getPerson($credit);
                $row              = $credit;
                $row['personId']  = $person->getId();
                $casting[$type][] = $row;
            }
        }

        return $casting;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function getPerson(array $data): Person
    {
        $filters = $this->entityManager->getFilters();
        if ($filters->has('softdeleteable') && $filters->isEnabled('softdeleteable')) {
            $filters->disable('softdeleteable');
        }

        $persons = $this->personRepository->findBy(
            [
                'tmdb' => $data['id'],
            ]
        );
        if (0 === count($persons)) {
            $person = new Person();
            $person->setEnable(true);
            $person->setTmdb($data['id']);
            $person->setTitle($data['name']);
            $this->personRepository->save($person);
            $this->messageDispatcherService->dispatch(new PersonMessage($person->getId()));

            return $person;
        }

        $selectPerson = null;
        $undeleted    = false;
        foreach ($persons as $position => $person) {
            if (0 != $position) {
                $this->personRepository->delete($person);
                continue;
            }

            if (null != $person->getDeletedAt()) {
                $undeleted = true;
                $person->setDeletedAt();
            }

            $selectPerson = $person;
        }

        $this->personRepository->save($selectPerson);
        if ($undeleted) {
            $this->messageDispatcherService->dispatch(new PersonMessage($selectPerson->getId()));
        }

        return $selectPerson;
    }

    public function update(Person $person): bool
    {
        $entityRepository = $this->entityManager->getRepository(Person::class);
        $details          = $this->theMovieDbApi->getDetailPerson($person);
        if (!isset($details['tmdb']) || is_null($details['tmdb'])) {
            $entityRepository->delete($person);

            return false;
        }

        $statuses = [
            $this->updatePerson($person, $details),
            $this->updateImageProfile($person, $details),
        ];

        return in_array(true, $statuses, true);
    }

    /**
     * @param array<string, mixed> $details
     */
    private function updateImageProfile(Person $person, array $details): bool
    {
        $poster = $this->theMovieDbApi->images()->getProfileUrl($details['tmdb']['profile_path'] ?? '');
        if (is_null($poster)) {
            return false;
        }

        $this->fileUploadService->setUploadedFile($poster, $person, 'profileFile');

        return true;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function updatePerson(Person $person, array $data): bool
    {
        if (!isset($data['tmdb'])) {
            return false;
        }

        $person->setGender($data['tmdb']['gender'] ?? null);
        $person->setPlaceOfBirth($data['tmdb']['place_of_birth'] ?: null);
        $person->setBiography($data['tmdb']['biography'] ?? null);
        if (!is_null($data['tmdb']['birthday'])) {
            $birthday = new DateTime($data['tmdb']['birthday']);
            $person->setBirthday($birthday);
        }

        if (!is_null($data['tmdb']['deathday'])) {
            $deathday = new DateTime($data['tmdb']['deathday']);
            $person->setDeathday($deathday);
        }

        return true;
    }
}
