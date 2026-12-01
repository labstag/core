<?php

namespace Labstag\Controller\Admin;

use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Labstag\Entity\Person;
use Labstag\Field\CastField;
use Labstag\Field\WysiwygField;
use Override;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Translation\TranslatableMessage;

/**
 * @extends CrudControllerAbstract<object>
 */
class PersonCrudController extends CrudControllerAbstract
{
    #[Override]
    public function configureActions(Actions $actions): Actions
    {
        $this->actionsFactory->init($actions, self::getEntityFqcn(), static::class);
        $this->actionsFactory->remove(Crud::PAGE_INDEX, Action::NEW);
        $this->actionsFactory->setLinkTmdbAction();
        $this->setUpdateAction();
        $this->actionsFactory->setActionUpdateAll('updateAllPerson');

        return $this->actionsFactory->show();
    }

    #[Override]
    public function configureCrud(Crud $crud): Crud
    {
        $crud = parent::configureCrud($crud);
        $crud->setEntityLabelInSingular(new TranslatableMessage('Person'));
        $crud->setEntityLabelInPlural(new TranslatableMessage('Persons'));
        $crud->setDefaultSort(
            ['title' => 'ASC']
        );

        return $crud;
    }

    #[Override]
    public function configureFields(string $pageName): iterable
    {
        $this->crudFieldFactory->setTabPrincipal($this->getContext());
        $choiceField = ChoiceField::new('gender', new TranslatableMessage('Gender'));
        $choices     = [
            0 => new TranslatableMessage('Not set / not specified'),
            1 => new TranslatableMessage('Female'),
            2 => new TranslatableMessage('Male'),
            3 => new TranslatableMessage('Non-binary'),
        ];
        $data = [];
        foreach ($choices as $value => $label) {
            $data[$label->getMessage()] = $value;
        }

        $choiceField->setChoices($data);
        $choiceField->hideOnIndex();

        $wysiwgTranslation = new TranslatableMessage('Biography');
        $wysiwygField      = WysiwygField::new('biography', $wysiwgTranslation->getMessage());
        $wysiwygField->hideOnIndex();

        $textField = TextField::new('placeOfBirth', new TranslatableMessage('Place of birth'));
        $textField->hideOnIndex();

        $movieField = CastField::new('casting', new TranslatableMessage('Movies'));
        $movieField->setTemplatePath('admin/field/casting-movies.html.twig');
        $movieField->onlyOnDetail();

        $seriesField = CastField::new('casting', new TranslatableMessage('Series'));
        $seriesField->setTemplatePath('admin/field/casting-series.html.twig');
        $seriesField->onlyOnDetail();

        $seasonField = CastField::new('casting', new TranslatableMessage('Seasons'));
        $seasonField->setTemplatePath('admin/field/casting-seasons.html.twig');
        $seasonField->onlyOnDetail();

        $episodeField = CastField::new('casting', new TranslatableMessage('Episodes'));
        $episodeField->setTemplatePath('admin/field/casting-episodes.html.twig');
        $episodeField->onlyOnDetail();

        $profileTranslation = new TranslatableMessage('Profile');
        $this->crudFieldFactory->addFieldsToTab(
            'principal',
            [
                $this->crudFieldFactory->booleanField('enable', new TranslatableMessage('Enable')),
                $this->crudFieldFactory->slugField(),
                $this->crudFieldFactory->titleField(),
                $choiceField,
                $this->crudFieldFactory->imageField(
                    'profile',
                    $pageName,
                    self::getEntityFqcn(),
                    $profileTranslation->getMessage()
                ),
                DateField::new('birthday', new TranslatableMessage('Birthday')),
                DateField::new('deathday', new TranslatableMessage('Deathday')),
                $textField,
                $wysiwygField,
            ]
        );
        $this->crudFieldFactory->addTab('casting', FormField::addTab(new TranslatableMessage('Casting')));
        $this->crudFieldFactory->addFieldsToTab(
            'casting',
            [
                $movieField,
                $seriesField,
                $seasonField,
                $episodeField,
            ]
        );
        $this->crudFieldFactory->setTabDate($pageName);

        yield from $this->crudFieldFactory->getConfigureFields($pageName);
    }

    #[Override]
    public function configureFilters(Filters $filters): Filters
    {
        $this->crudFieldFactory->addFilterEnable($filters);

        $this->crudFieldFactory->addFilterCreatedAtFor($filters, self::getEntityFqcn());
        $this->crudFieldFactory->addFilterStateFor($filters, self::getEntityFqcn());
        return $filters;
    }

    public static function getEntityFqcn(): string
    {
        return Person::class;
    }

    #[AdminRoute(path: '/json-person')]

    public function jsonPerson(Request $request): JsonResponse
    {
        $entityId                        = $request->query->get('entityId');
        $repositoryAbstract              = $this->getRepository();
        $person                          = $repositoryAbstract->find($entityId);
        $details                         = $this->theMovieDbApi->getDetailPerson($person);

        return new JsonResponse($details);
    }

    #[AdminRoute(path: '/tmdb')]

    public function tmdb(Request $request): RedirectResponse
    {
        $entityId                        = $request->query->get('entityId');
        $repositoryAbstract              = $this->getRepository();
        $movie                           = $repositoryAbstract->find($entityId);

        return $this->redirect('https://www.themoviedb.org/person/' . $movie->getTmdb());
    }

    #[AdminRoute(path: '/update-all-person')]

    public function updateAllPerson(): RedirectResponse
    {
        $this->personActionService->updateAll();

        return $this->redirectToRoute('admin_person_index');
    }

    #[AdminRoute(path: '/update-person')]

    public function updatePerson(Request $request): RedirectResponse
    {
        $entityId                        = $request->query->get('entityId');
        $repositoryAbstract              = $this->getRepository();
        $person                          = $repositoryAbstract->find($entityId);
        $this->personActionService->updatePerson($person->getId());
        if ($request->headers->has('referer')) {
            $url = $request->headers->get('referer');
            if (is_string($url) && '' !== $url) {
                return $this->redirect($url);
            }
        }

        return $this->redirectToRoute('admin_person_index');
    }

    private function setUpdateAction(): void
    {
        if (!$this->actionsFactory->isTrash()) {
            return;
        }

        $action = Action::new('updatePerson', new TranslatableMessage('Update'), 'fas fa-sync-alt');
        $action->linkToCrudAction('updatePerson');
        $action->displayIf(static fn ($entity): bool => is_null($entity->getDeletedAt()));

        $this->actionsFactory->add(Crud::PAGE_DETAIL, $action);
        $this->actionsFactory->add(Crud::PAGE_EDIT, $action);
        $this->actionsFactory->add(Crud::PAGE_INDEX, $action);

        $action = Action::new('jsonPerson', new TranslatableMessage('Json'), 'fas fa-server');
        $action->linkToCrudAction('jsonPerson');
        $action->setHtmlAttributes(
            ['target' => '_blank']
        );
        $action->displayIf(static fn ($entity): bool => is_null($entity->getDeletedAt()));

        $this->actionsFactory->add(Crud::PAGE_DETAIL, $action);
        $this->actionsFactory->add(Crud::PAGE_EDIT, $action);
        $this->actionsFactory->add(Crud::PAGE_INDEX, $action);
    }
}
