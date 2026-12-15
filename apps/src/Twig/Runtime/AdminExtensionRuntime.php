<?php

namespace Labstag\Twig\Runtime;

use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Labstag\Controller\Admin\DashboardController;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Extension\RuntimeExtensionInterface;

class AdminExtensionRuntime implements RuntimeExtensionInterface
{
    public function __construct(
        #[AutowireIterator('labstag.admincontroller')]
        private readonly iterable $controllers,
        private AdminUrlGenerator $adminUrlGenerator,
        private TranslatorInterface $translator,
    )
    {
    }

    public function name(object $entity): string
    {
        foreach ($this->controllers as $controller) {
            $entityClass = $controller->getEntityFqcn();
            if ($entityClass == $entity::class || $entity instanceof $entityClass) {
                $crud     = $controller->configureCrud(Crud::new());
                $singular = $crud->getAsDto()->getEntityLabelInSingular();

                return $this->translator->trans($singular->getMessage());
            }
        }

        return '';
    }

    public function url(string $type, object $entity): string
    {
        foreach ($this->controllers as $controller) {
            $entityClass = $controller->getEntityFqcn();
            if ($entityClass == $entity::class || $entity instanceof $entityClass) {
                try {
                    $url = $this->adminUrlGenerator->setDashboard(DashboardController::class)->setController($controller::class);
                    $url->setAction($type);
                    $url->setEntityId($entity->getId());

                    return $url->generateUrl();
                } catch (\Throwable) {
                    return '';
                }
            }
        }

        return '';
    }
}
