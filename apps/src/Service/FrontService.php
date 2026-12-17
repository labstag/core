<?php

namespace Labstag\Service;

use Carbon\Carbon;
use Doctrine\ORM\EntityManagerInterface;
use Labstag\Data\DataInterface;
use Labstag\Entity\Page;
use Labstag\Enum\PageEnum;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;

class FrontService extends AbstractController
{
    /**
     * @param iterable<DataInterface> $datas
     */
    public function __construct(
        #[AutowireIterator('labstag.datas')]
        private readonly iterable $datas,
        protected CacheService $cacheService,
        protected EntityManagerInterface $entityManager,
        protected FileDeleteService $fileDeleteService,
        protected FileService $fileService,
        protected ConfigurationService $configurationService,
        protected SlugService $slugService,
        protected SitemapService $sitemapService,
        protected EtagCacheService $etagCacheService,
        protected ViewResolverService $viewResolverService,
        protected SiteService $siteService,
        protected RequestStack $requestStack,
    )
    {
    }

    public function errorView(): Response
    {
        $entity = $this->getPageError();

        return $this->getResponse($entity);
    }

    public function getPageError(): Page
    {
        $entityRepository = $this->entityManager->getRepository(Page::class);
        $page             = $entityRepository->findOneBy(
            [
                'type' => PageEnum::ERRORS->value,
            ]
        ) ?? $entityRepository->findOneBy(
            [
                'slug' => PageEnum::ERRORS->value,
            ]
        );
        if (!$page instanceof Page) {
            $page = new Page();
            $page->setHide(true);
            $page->setTitle(PageEnum::ERRORS->value);
            $page->setType(PageEnum::ERRORS->value);
            $entityRepository->save($page);
        }

        return $page;
    }

    public function getResponse(mixed $entity): Response
    {
        if (!is_object($entity)) {
            throw $this->createNotFoundException();
        }

        if (!$this->siteService->isEnable($entity)) {
            throw $this->createAccessDeniedException();
        }

        $response = $this->showContentEntity($entity);
        foreach ($this->datas as $data) {
            if ($data->supportsScriptBefore($entity)) {
                $response = $data->scriptBefore($entity, $response);
            }
        }

        return $response;
    }

    public function getSitemapCss(): Response
    {
        $response = new Response($this->renderView('sitemap/sitemap.css.twig'), Response::HTTP_OK);
        $response->headers->set('Content-Type', 'text/css');

        return $response;
    }

    public function getSitemapJs(): Response
    {
        $response = new Response($this->renderView('sitemap/sitemap.js.twig'), Response::HTTP_OK);
        $response->headers->set('Content-Type', 'text/javascript');

        return $response;
    }

    public function getSitemapXls(): Response
    {
        $response = new Response($this->renderView('sitemap/sitemap.xsl.twig'), Response::HTTP_OK);
        $response->headers->set('Content-Type', 'text/xml');

        return $response;
    }

    public function getSitemapXml(): Response
    {
        $filePath      = $this->fileService->getFileInAdapter('public', 'sitemap.xml');
        if (!is_null($filePath)) {
            $content  = file_get_contents($filePath);

            $this->fileDeleteService->add($filePath, 86_400_000);
            $response = new Response(false === $content ? '' : $content, Response::HTTP_OK);
            $response->headers->set('Content-Type', 'text/xml');

            return $response;
        }

        $content = $this->cacheService->get(
            'sitemap.xml',
            function (): Response {
                $sitemap = $this->sitemapService->getData(true);

                return $this->render(
                    'sitemap/sitemap.xml.twig',
                    [
                        'config'  => $this->configurationService->getConfiguration(),
                        'date'    => Carbon::now()->format('Y-m-d'),
                        'sitemap' => $sitemap,
                    ]
                );
            }
        );

        $this->fileService->saveFileInAdapter('public', 'sitemap.xml', $content->getContent());

        return $content;
    }

    public function showView(): Response
    {
        $entity = $this->slugService->getEntity();

        return $this->getResponse($entity);
    }

    private function showContentEntity(?object $entity): Response
    {
        $request   = $this->requestStack->getCurrentRequest();
        $result    = $this->viewResolverService->getDataViewByEntity($entity);
        $cacheData = $this->etagCacheService->getCacheHeaders($entity);

        $response = new Response();
        $this->applyCacheHeaders($response, $cacheData);

        if (null !== $request && $response->isNotModified($request)) {
            return $response;
        }

        $response = $this->render($result['view'], $result['data']);
        $this->applyCacheHeaders($response, $cacheData);

        return $response;
    }

    /**
     * @param array{etag: string, lastModified: \DateTimeInterface|null, headers: array<string, string>} $cacheData
     */
    private function applyCacheHeaders(Response $response, array $cacheData): void
    {
        $response->setEtag($cacheData['etag']);
        if ($cacheData['lastModified']) {
            $response->setLastModified($cacheData['lastModified']);
        }

        if ($this->isGranted('IS_AUTHENTICATED_REMEMBERED')) {
            $response->setPrivate();
            $response->setMaxAge(0);
            $response->headers->addCacheControlDirective('no-store', true);

            return;
        }

        $response->setPublic();
        $response->setMaxAge(0);
        $response->setSharedMaxAge(3600);
        $response->headers->addCacheControlDirective('must-revalidate', true);
    }
}
