<?php

namespace Labstag\Controller\Admin\Traits;

use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Labstag\Entity\Paragraph;
use Labstag\Service\ParagraphService;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Translation\TranslatableMessage;

/**
 * Trait isolating paragraph management in admin.
 * It assumes that the consuming class has methods:
 * - getRepository(): RepositoryAbstract
 * - render(string $view, array $params = []): Response
 * - redirect(string $url): RedirectResponse.
 */
trait ParagraphAdminTrait
{
    // Public paragraph management endpoints (add/delete/list/update)
    /**
     * @param AdminContext<object> $adminContext
     */
    #[AdminRoute(path: '/add-paragraph')]
    public function addParagraph(
        AdminContext $adminContext,
        AdminUrlGenerator $urlGenerator,
        ParagraphService $paragraphService,
    ): RedirectResponse
    {
        $request  = $adminContext->getRequest();
        $entityId = $request->query->get('entityId');

        $urlGenerator->setAction('listParagraph');
        $urlGenerator->setEntityId($entityId);

        $type = $request->request->get('paragraph');
        if (null !== $type) {
            $entity     = $this->getRepository()->find($entityId);
            if ($entity) {
                $paragraphService->addParagraph($entity, $type);
                $this->getRepository()->save($entity);
                $this->addFlash('success', new TranslatableMessage('Paragraph added'));
            }
        }

        return $this->redirect($urlGenerator->generateUrl());
    }

    /**
     * @param AdminContext<object> $adminContext
     */
    #[AdminRoute(path: '/delete-paragraph')]

    public function deleteParagraph(AdminContext $adminContext, AdminUrlGenerator $urlGenerator): RedirectResponse
    {
        $request  = $adminContext->getRequest();
        $entityId = $request->query->get('entityId');
        $urlGenerator->setAction('listParagraph');

        $paragraphId = $request->request->get('paragraph');
        if (null !== $paragraphId) {
            $paragraph = $this->getRepository(Paragraph::class)->find($paragraphId);
            if (null !== $paragraph) {
                $this->getRepository(Paragraph::class)->remove($paragraph);
                $this->getRepository(Paragraph::class)->flush();
                $this->addFlash('success', new TranslatableMessage('Paragraph deleted'));
            }
        }

        $urlGenerator->setEntityId($entityId);

        return $this->redirect($urlGenerator->generateUrl());
    }

    /**
     * @param AdminContext<object> $adminContext
     */
    #[AdminRoute(path: '/list-paragraph')]

    public function listParagraph(AdminContext $adminContext): Response
    {
        $entityId   = $adminContext->getRequest()->query->get('entityId');
        $entity     = $this->getRepository()->find($entityId);
        $paragraphs = method_exists($entity, 'getParagraphs') ? $entity->getParagraphs() : [];

        return $this->render(
            'admin/pararaphs.html.twig',
            ['paragraphs' => $paragraphs]
        );
    }

    /**
     * @param AdminContext<object> $adminContext
     */
    #[AdminRoute(path: '/update-paragraph')]

    public function updateParagraph(AdminContext $adminContext, AdminUrlGenerator $urlGenerator): RedirectResponse
    {
        $request    = $adminContext->getRequest();
        $entityId   = $request->query->get('entityId');
        $urlGenerator->setAction('listParagraph');
        $paragraphs = $request->request->get('paragraphs');
        if (null !== $paragraphs) {
            $ids = explode(',', $paragraphs);
            foreach ($ids as $position => $id) {
                $paragraph = $this->getRepository(Paragraph::class)->find($id);
                if ($paragraph && method_exists($paragraph, 'setPosition')) {
                    $paragraph->setPosition($position + 1);
                    $this->getRepository(Paragraph::class)->save($paragraph);
                }
            }

            $this->addFlash('success', new TranslatableMessage('Paragraphs updated'));
        }

        $urlGenerator->setEntityId($entityId);

        return $this->redirect($urlGenerator->generateUrl());
    }
}
