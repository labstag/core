<?php

namespace Labstag\Controller\Admin;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FieldCollection;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FilterCollection;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\SearchDto;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Labstag\Api\TheMovieDbApi;
use Labstag\Controller\Admin\Factory\ActionsFactory;
use Labstag\Controller\Admin\Factory\CrudFieldFactory;
use Labstag\Controller\Admin\Traits\ParagraphAdminTrait;
use Labstag\Entity\Episode;
use Labstag\Entity\Meta;
use Labstag\Entity\Paragraph;
use Labstag\Entity\Person;
use Labstag\Entity\Season;
use Labstag\Entity\Serie;
use Labstag\Entity\User;
use Labstag\Repository\ParagraphRepository;
use Labstag\Repository\RepositoryAbstract;
use Labstag\Service\Admin\BlockActionService;
use Labstag\Service\Admin\EpisodeActionService;
use Labstag\Service\Admin\GameActionService;
use Labstag\Service\Admin\MovieActionService;
use Labstag\Service\Admin\PersonActionService;
use Labstag\Service\Admin\RedirectionActionService;
use Labstag\Service\Admin\SagaActionService;
use Labstag\Service\Admin\SeasonActionService;
use Labstag\Service\Admin\SerieActionService;
use Labstag\Service\Admin\StoryActionService;
use Labstag\Service\BlockService;
use Labstag\Service\ConfigurationService;
use Labstag\Service\EmailService;
use Labstag\Service\FileService;
use Labstag\Service\FormService;
use Labstag\Service\Igdb\Game\GameApiService;
use Labstag\Service\Igdb\GameService;
use Labstag\Service\Igdb\PlatformService;
use Labstag\Service\Imdb\EpisodeService;
use Labstag\Service\Imdb\MovieService;
use Labstag\Service\Imdb\SagaService;
use Labstag\Service\Imdb\SeasonService;
use Labstag\Service\Imdb\SerieService;
use Labstag\Service\MessageDispatcherService;
use Labstag\Service\ParagraphService;
use Labstag\Service\SecurityService;
use Labstag\Service\SiteService;
use Labstag\Service\SlugService;
use Labstag\Service\UserService;
use Labstag\Service\WorkflowService;
use Override;
use ReflectionClass;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @template TEntity of object
 * @extends AbstractCrudController<TEntity>
 */
#[AutoconfigureTag('labstag.admincontroller')]
abstract class CrudControllerAbstract extends AbstractCrudController
{
    use ParagraphAdminTrait;

    public function __construct(
        protected GameService $gameService,
        protected PlatformService $platformService,
        protected TheMovieDbApi $theMovieDbApi,
        protected ConfigurationService $configurationService,
        protected EmailService $emailService,
        protected SerieService $serieService,
        protected FormService $formService,
        protected FileService $fileService,
        protected SiteService $siteService,
        protected SlugService $slugService,
        protected MessageDispatcherService $messageBus,
        protected SeasonService $seasonService,
        protected SecurityService $securityService,
        protected BlockService $blockService,
        protected EpisodeService $episodeService,
        protected MovieService $movieService,
        protected SagaService $sagaService,
        protected ParagraphService $paragraphService,
        protected WorkflowService $workflowService,
        protected RequestStack $requestStack,
        protected UserService $userService,
        protected ActionsFactory $actionsFactory,
        protected CrudFieldFactory $crudFieldFactory,
        protected AdminUrlGenerator $adminUrlGenerator,
        protected ManagerRegistry $managerRegistry,
        protected TranslatorInterface $translator,
        protected BlockActionService $blockActionService,
        protected EpisodeActionService $episodeActionService,
        protected GameActionService $gameActionService,
        protected GameApiService $gameApiService,
        protected MovieActionService $movieActionService,
        protected PersonActionService $personActionService,
        protected RedirectionActionService $redirectionActionService,
        protected SagaActionService $sagaActionService,
        protected SeasonActionService $seasonActionService,
        protected SerieActionService $serieActionService,
        protected StoryActionService $storyActionService,
    )
    {
    }

    #[AdminRoute(path: '/bulk-publish')]
    public function bulkPublish(Request $request): RedirectResponse
    {
        $ids        = $request->request->all('ids');
        $repository = $this->getRepository();
        $entityFqcn = static::getEntityFqcn();

        foreach ($ids as $id) {
            $entity = $repository->find($id);
            if (is_object($entity) && $entity instanceof $entityFqcn && method_exists($entity, 'setEnable')) {
                $entity->setEnable(true);
                $repository->save($entity);
            }
        }

        $this->addFlash('success', new TranslatableMessage('Items published'));

        $referer = $request->headers->get('referer');
        if (is_string($referer) && '' !== $referer) {
            return $this->redirect($referer);
        }

        return $this->redirectToRoute('admin');
    }

    #[Override]
    public function configureActions(Actions $actions): Actions
    {
        $this->actionsFactory->init($actions, static::getEntityFqcn(), static::class);

        return $this->actionsFactory->show();
    }

    #[Override]
    public function configureCrud(Crud $crud): Crud
    {
        $crud->addFormTheme('admin/form.html.twig');
        $crud->renderContentMaximized();
        $crud->renderSidebarMinimized();
        $crud->setDefaultRowAction([Action::DETAIL, Action::EDIT]);

        $request = $this->requestStack->getCurrentRequest();
        $limit   = $request->query->get('limit', 20);

        $crud->setPaginatorPageSize($limit);

        $title = static function (object $entity): string {
            if (method_exists($entity, 'getTitle')) {
                $value = $entity->getTitle();
                if (is_string($value) && '' !== $value) {
                    return $value;
                }
            }

            return method_exists($entity, '__toString') ? (string) $entity : '';
        };
        $crud->setPageTitle(Crud::PAGE_DETAIL, $title);
        $crud->setPageTitle(Crud::PAGE_EDIT, $title);

        return $crud;
    }

    #[Override]
    public function createEntity(string $entityFqcn): object
    {
        $entity = new $entityFqcn();
        $this->workflowService->init($entity);
        $reflectionClass = new ReflectionClass($entity);
        if ($reflectionClass->hasMethod('setMeta')) {
            $meta = new Meta();
            $entity->setMeta($meta);
        }

        if ($reflectionClass->hasMethod('setRefuser')) {
            $entity->setRefuser($this->getUser());
        }

        return $entity;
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
        $queryBuilder = $this->filterTrash($searchDto, $queryBuilder);
        $queryBuilder = $this->filterUser($searchDto, $queryBuilder);

        return $queryBuilder;
    }

    #[Override]
    public function persistEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        parent::persistEntity($entityManager, $entityInstance);
        $this->addFlash('success', new TranslatableMessage('Content created'));
    }

    #[Override]
    public function updateEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        parent::updateEntity($entityManager, $entityInstance);
        $this->addFlash('success', new TranslatableMessage('Content updated'));
    }

    #[Override]
    public function deleteEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        if ($entityInstance instanceof Person || $entityInstance instanceof Season || $entityInstance instanceof Episode || $entityInstance instanceof Serie) {
            if ($entityInstance instanceof Person) {
                $criteria = ['refPerson' => $entityInstance];
            } elseif ($entityInstance instanceof Season) {
                $criteria = ['refSeason' => $entityInstance];
            } elseif ($entityInstance instanceof Episode) {
                $criteria = ['refEpisode' => $entityInstance];
            } else {
                $criteria = ['refSerie' => $entityInstance];
            }

            if ($entityInstance instanceof Serie) {
                $seasons = $entityManager->getRepository(Season::class)->findBy(
                    ['refserie' => $entityInstance]
                );
                foreach ($seasons as $season) {
                    $entityManager->getRepository(Season::class)->delete($season);
                }
            }

            if ($entityInstance instanceof Season) {
                $episodes = $entityManager->getRepository(Episode::class)->findBy(
                    ['refseason' => $entityInstance]
                );
                foreach ($episodes as $episode) {
                    $entityManager->getRepository(Episode::class)->delete($episode);
                }
            }
        }

        $entityManager->remove($entityInstance);
        $entityManager->flush();
        $this->addFlashOnce('success', new TranslatableMessage('Content deleted'));
    }

    protected function addFlashOnce(string $type, TranslatableMessage $message): void
    {
        $request = $this->getContext()?->getRequest();
        $session = $request?->hasSession() ? $request->getSession() : null;
        if ($session instanceof FlashBagAwareSessionInterface) {
            foreach ($session->getFlashBag()->peek($type) as $flash) {
                if ($flash instanceof TranslatableMessage && $flash->getMessage() === $message->getMessage()) {
                    return;
                }
            }
        }

        $this->addFlash($type, $message);
    }

    public static function getEntityLabel(): string
    {
        return new ReflectionClass(static::getEntityFqcn())->getShortName();
    }

    /**
     * @param AdminContext<object> $adminContext
     */
    #[AdminRoute(path: '/link-public')]

    public function linkPublic(AdminContext $adminContext): RedirectResponse
    {
        $request              = $adminContext->getRequest();
        $entityId             = $request->query->get('entityId');
        $repositoryAbstract   = $this->getRepository();
        $entity               = $repositoryAbstract->find($entityId);
        $params               = $this->slugService->forEntity($entity);

        return $this->redirectToRoute('front', $params);
    }

    /**
     * @param AdminContext<object> $adminContext
     */
    #[AdminRoute(path: '/linkw3-c-validator')]

    public function linkw3CValidator(AdminContext $adminContext): RedirectResponse
    {
        $request                         = $adminContext->getRequest();
        $entityId                        = $request->query->get('entityId');
        $entity                          = $this->getRepository()->find($entityId);
        $repositoryAbstract              = $this->getRepository();
        $repositoryAbstract->find($entity);

        $params                            = $this->slugService->forEntity($entity);

        return $this->redirect(
            'https://validator.w3.org/nu/?doc=' . $this->generateUrl(
                'front',
                $params,
                UrlGeneratorInterface::ABSOLUTE_URL
            )
        );
    }

    protected function configureActionsBtn(Actions $actions): void
    {
        $actions->add(Crud::PAGE_EDIT, Action::INDEX);
        $actions->add(Crud::PAGE_INDEX, Action::DETAIL);
        $actions->add(Crud::PAGE_NEW, Action::INDEX);
    }

    protected function filterTrash(SearchDto $searchDto, QueryBuilder $queryBuilder): QueryBuilder
    {
        $action = $searchDto->getRequest()->query->get('action');
        if ('trash' === $action) {
            $queryBuilder->andWhere('entity.deletedAt IS NOT NULL');
        }

        return $queryBuilder;
    }

    protected function filterUser(SearchDto $searchDto, QueryBuilder $queryBuilder): QueryBuilder
    {
        unset($searchDto);
        if ($this->isSuperAdmin()) {
            return $queryBuilder;
        }

        $user = $this->getUser();
        if (!is_object($user)) {
            return $queryBuilder;
        }

        $reflectionClass = new ReflectionClass($this->getEntityFqcn());
        if ($reflectionClass->hasMethod('setUser')) {
            $queryBuilder->andWhere('entity.user = :user');
            assert($user instanceof User);
            $queryBuilder->setParameter('user', $user->getId());
        }

        return $queryBuilder;
    }

    /**
     * Backward compatibility helper - new code should call getRepository() or inject repositories directly.
     * @return RepositoryAbstract<object>
     */
    protected function getRepository(?string $entity = null): object
    {
        $entity ??= static::getEntityFqcn();

        return $this->getDoctrineRepository($entity);
    }

    protected function getRepositoryParagraph(): ParagraphRepository
    {
        $repositoryAbstract = $this->getDoctrineRepository(Paragraph::class);
        assert($repositoryAbstract instanceof ParagraphRepository);

        return $repositoryAbstract;
    }

    protected function isSuperAdmin(): bool
    {
        $user = $this->getUser();
        if (!is_object($user)) {
            return false;
        }

        return in_array('ROLE_SUPER_ADMIN', $user->getRoles(), true);
    }

    protected function setActionPublic(Actions $actions, string $urlW3c, string $urlPublic): void
    {
        $actions->add(Crud::PAGE_NEW, Action::SAVE_AND_CONTINUE);

        $action = Action::new('linkPublic', new TranslatableMessage('View Page'))->setHtmlAttributes(
            ['target' => '_blank']
        )->linkToRoute(
            $urlPublic,
            fn ($entity): array => [
                'entity' => $entity->getId(),
            ]
        )->displayIf(
            static fn ($entity): bool => !method_exists($entity, 'getDeletedAt') || null === $entity->getDeletedAt()
        );
        $actions->add(Crud::PAGE_DETAIL, $action);
        $actions->add(Crud::PAGE_EDIT, $action);
        $actions->add(Crud::PAGE_INDEX, $action);

        $w3cAction = Action::new('linkw3CValidator', new TranslatableMessage('W3C Validator'))->setHtmlAttributes(
            ['target' => '_blank']
        )->linkToRoute(
            $urlW3c,
            fn ($entity): array => [
                'entity' => $entity->getId(),
            ]
        )->displayIf(
            static fn ($entity): bool => !method_exists($entity, 'getDeletedAt') || null === $entity->getDeletedAt()
        );
        $actions->add(Crud::PAGE_EDIT, $w3cAction);
        $actions->add(Crud::PAGE_INDEX, $w3cAction);
        $actions->add(Crud::PAGE_DETAIL, $w3cAction);
    }

    protected function setEditDetail(Actions $actions): void
    {
        $actions->add(Crud::PAGE_EDIT, Action::DETAIL);
    }

    /**
     * Internal helper to fetch a Doctrine repository with generics-like safety.
     * @return RepositoryAbstract<object>
     */
    private function getDoctrineRepository(string $entity): object
    {
        $objectManager = $this->managerRegistry->getManagerForClass($entity);
        /** @var RepositoryAbstract<object> $objectRepository */
        $objectRepository = $objectManager->getRepository($entity);
        assert(!is_null($objectRepository));

        return $objectRepository;
    }
}
