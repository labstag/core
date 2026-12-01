<?php

namespace Labstag\Controller\Admin;

use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Labstag\Entity\Meta;
use Labstag\Field\MetaParentField;
use Override;
use Symfony\Component\Translation\TranslatableMessage;

/**
 * @extends CrudControllerAbstract<object>
 */
class MetaCrudController extends CrudControllerAbstract
{
    #[Override]
    public function configureActions(Actions $actions): Actions
    {
        $this->actionsFactory->init($actions, self::getEntityFqcn(), static::class);
        $this->actionsFactory->remove(Crud::PAGE_INDEX, Action::NEW);

        return $this->actionsFactory->show();
    }

    #[Override]
    public function configureFields(string $pageName): iterable
    {
        $this->crudFieldFactory->setTabPrincipal($this->getContext());
        $translatableMessage = new TranslatableMessage('Parent');
        $this->crudFieldFactory->addFieldsToTab(
            'principal',
            [
                $this->crudFieldFactory->titleField(),
                TextField::new('keywords', new TranslatableMessage('Keywords')),
                TextField::new('description', new TranslatableMessage('Description')),
                MetaParentField::new('parent', $translatableMessage->getMessage()),
            ]
        );

        $this->crudFieldFactory->setTabDate($pageName);

        yield from $this->crudFieldFactory->getConfigureFields($pageName);
    }

    #[Override]
    public function configureFilters(Filters $filters): Filters
    {
        $this->crudFieldFactory->addFilterCreatedAtFor($filters, self::getEntityFqcn());

        $this->crudFieldFactory->addFilterStateFor($filters, self::getEntityFqcn());
        return $filters;
    }

    public static function getEntityFqcn(): string
    {
        return Meta::class;
    }
}
