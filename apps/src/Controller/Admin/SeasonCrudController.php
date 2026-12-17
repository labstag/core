<?php

namespace Labstag\Controller\Admin;

use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\Mapping\ClassMetadata;
use Doctrine\Persistence\ObjectManager;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FieldCollection;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FilterCollection;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\SearchDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\EntityFilter;
use Labstag\Entity\Season;
use Labstag\Field\CastField;
use Labstag\Field\CrewField;
use Labstag\Field\WysiwygField;
use Override;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Translation\TranslatableMessage;

/**
 * @extends CrudControllerAbstract<object>
 */
class SeasonCrudController extends CrudControllerAbstract
{
    #[Override]
    public function configureActions(Actions $actions): Actions
    {
        $this->actionsFactory->init($actions, self::getEntityFqcn(), static::class);
        $this->setUpdateAction();
        $this->actionsFactory->setLinkTmdbAction();
        $this->actionsFactory->setActionUpdateAll('updateAllSeason');

        return $this->actionsFactory->show();
    }

    #[Override]
    public function createIndexQueryBuilder(
        SearchDto $searchDto,
        EntityDto $entityDto,
        FieldCollection $fieldCollection,
        FilterCollection $filterCollection,
    ): QueryBuilder
    {
        $queryBuilder = parent::createIndexQueryBuilder($searchDto, $entityDto, $fieldCollection, $filterCollection);
        $queryBuilder->addSelect('refserie')->leftJoin('entity.refserie', 'refserie');

        return $queryBuilder;
    }

    #[Override]
    public function configureCrud(Crud $crud): Crud
    {
        $crud = parent::configureCrud($crud);
        $crud->setEntityLabelInSingular(new TranslatableMessage('Season'));
        $crud->setEntityLabelInPlural(new TranslatableMessage('Seasons'));
        $crud->setDefaultSort(
            ['number' => 'ASC']
        );

        return $crud;
    }

    #[Override]
    public function configureFields(string $pageName): iterable
    {
        $this->crudFieldFactory->setTabPrincipal($this->getContext());
        $textField = TextField::new('tmdb', new TranslatableMessage('Tmdb'));
        $textField->hideOnIndex();

        $collectionField = CollectionField::new('runtime', new TranslatableMessage('Runtime'));
        $collectionField->setTemplatePath('admin/field/runtime-season.html.twig');
        $collectionField->hideOnForm();

        $wysiwgTranslation = new TranslatableMessage('Overview');
        $wysiwygField      = WysiwygField::new('overview', $wysiwgTranslation->getMessage());
        $wysiwygField->hideOnIndex();

        $posterTranslation   = new TranslatableMessage('Poster');
        $backdropTranslation = new TranslatableMessage('Backdrop');

        $castField = CastField::new('casting', new TranslatableMessage('Cast'));
        $castField->onlyOnDetail();

        $crewField = CrewField::new('crew', new TranslatableMessage('Crew'));
        $crewField->onlyOnDetail();

        $this->crudFieldFactory->addFieldsToTab(
            'principal',
            [
                $this->crudFieldFactory->booleanField('enable', new TranslatableMessage('Enable')),
                $this->crudFieldFactory->slugField(),
                $this->crudFieldFactory->titleField(),
                $this->crudFieldFactory->imageField(
                    'poster',
                    $pageName,
                    self::getEntityFqcn(),
                    $posterTranslation->getMessage()
                ),
                $this->crudFieldFactory->imageField(
                    'backdrop',
                    $pageName,
                    self::getEntityFqcn(),
                    $backdropTranslation->getMessage()
                ),
                $textField,
                AssociationField::new('refserie', new TranslatableMessage('Serie')),
                IntegerField::new('number', new TranslatableMessage('Number')),
                DateField::new('airDate', new TranslatableMessage('Air date')),
                $this->episodesFieldForPage(self::getEntityFqcn(), $pageName),
                $collectionField,
                $wysiwygField,
                $castField,
                $crewField,
            ]
        );
        $this->crudFieldFactory->setTabDate($pageName);

        yield from $this->crudFieldFactory->getConfigureFields($pageName);
    }

    #[Override]
    public function configureFilters(Filters $filters): Filters
    {
        $this->crudFieldFactory->addFilterEnable($filters);
        $filters->add(EntityFilter::new('refserie', new TranslatableMessage('Serie')));

        $this->crudFieldFactory->addFilterCreatedAtFor($filters, self::getEntityFqcn());
        $this->crudFieldFactory->addFilterStateFor($filters, self::getEntityFqcn());
        return $filters;
    }

    public function episodesField(): AssociationField
    {
        $associationField = AssociationField::new('episodes', new TranslatableMessage('Episodes'));
        $associationField->setTemplatePath('admin/field/episodes.html.twig');
        $associationField->hideOnForm();

        return $associationField;
    }

    /**
     * Page-aware variant to avoid AssociationConfigurator errors on index/detail pages.
     * - On index/detail: always return a read-only CollectionField (count/list via template).
     * - On edit/new: only return an AssociationField if Doctrine metadata confirms the association,
     * otherwise hide the field on forms (no-op for safety).
     */
    public function episodesFieldForPage(string $entityFqcn, string $pageName): AssociationField|CollectionField
    {
        $associationField = $this->episodesField();
        // Always safe on listing/detail pages: no AssociationField to configure
        if (in_array($pageName, [Crud::PAGE_INDEX, Crud::PAGE_DETAIL], true)
        ) {
            $associationField->hideOnForm();

            return $associationField;
        }

        // For edit/new pages, check the real Doctrine association
        $entityManager       = $this->managerRegistry->getManagerForClass($entityFqcn);
        $metadata            = $entityManager instanceof ObjectManager ? $entityManager->getClassMetadata(
            $entityFqcn
        ) : null;

        if ($metadata instanceof ClassMetadata && $metadata->hasAssociation('episodes')) {
            $associationField->autocomplete();
            $associationField->setFormTypeOption('by_reference', false);

            return $associationField;
        }

        // No association: ensure nothing is rendered on the form
        $associationField->hideOnForm();

        return $associationField;
    }

    public static function getEntityFqcn(): string
    {
        return Season::class;
    }

    #[AdminRoute(path: '/json-season')]

    public function jsonSeason(Request $request): JsonResponse
    {
        $entityId                         = $request->query->get('entityId');
        $repositoryAbstract               = $this->getRepository();
        $season                           = $repositoryAbstract->find($entityId);
        $details                          = $this->theMovieDbApi->getDetailsSeason($season);

        return new JsonResponse($details);
    }

    #[AdminRoute(path: '/tmdb')]

    public function tmdb(Request $request): RedirectResponse
    {
        $entityId                         = $request->query->get('entityId');
        $repositoryAbstract               = $this->getRepository();
        $season                           = $repositoryAbstract->find($entityId);

        return $this->redirect(
            'https://www.themoviedb.org/tv/' . $season->getRefserie()->getTmdb() . '/season/' . $season->getNumber()
        );
    }

    #[AdminRoute(path: '/update-all-season')]

    public function updateAllSeason(): RedirectResponse
    {
        $this->seasonActionService->updateAll();

        return $this->redirectToRoute('admin_season_index');
    }

    #[AdminRoute(path: '/update-season')]

    public function updateSeason(Request $request): RedirectResponse
    {
        $entityId                         = $request->query->get('entityId');
        $repositoryAbstract               = $this->getRepository();
        $season                           = $repositoryAbstract->find($entityId);
        $this->seasonActionService->updateSeason($season->getId());
        if ($request->headers->has('referer')) {
            $url = $request->headers->get('referer');
            if (is_string($url) && '' !== $url) {
                return $this->redirect($url);
            }
        }

        return $this->redirectToRoute('admin_season_index');
    }

    private function setUpdateAction(): void
    {
        if (!$this->actionsFactory->isTrash()) {
            return;
        }

        $action = Action::new('updateSeason', new TranslatableMessage('Update'), 'fas fa-sync-alt');
        $action->linkToCrudAction('updateSeason');
        $action->displayIf(static fn ($entity): bool => is_null($entity->getDeletedAt()));

        $this->actionsFactory->add(Crud::PAGE_DETAIL, $action);
        $this->actionsFactory->add(Crud::PAGE_EDIT, $action);
        $this->actionsFactory->add(Crud::PAGE_INDEX, $action);

        $action = Action::new('jsonSeason', new TranslatableMessage('Json'), 'fas fa-server');
        $action->linkToCrudAction('jsonSeason');
        $action->setHtmlAttributes(
            ['target' => '_blank']
        );
        $action->displayIf(static fn ($entity): bool => is_null($entity->getDeletedAt()));

        $this->actionsFactory->add(Crud::PAGE_DETAIL, $action);
        $this->actionsFactory->add(Crud::PAGE_EDIT, $action);
        $this->actionsFactory->add(Crud::PAGE_INDEX, $action);
    }
}
