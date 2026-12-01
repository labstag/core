<?php

namespace Labstag\Controller\Admin;

use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use Labstag\Entity\Post;
use Labstag\Field\WysiwygField;
use Override;
use Symfony\Component\Translation\TranslatableMessage;

/**
 * @extends CrudControllerAbstract<object>
 */
class PostCrudController extends CrudControllerAbstract
{
    #[Override]
    public function configureActions(Actions $actions): Actions
    {
        $this->actionsFactory->init($actions, self::getEntityFqcn(), static::class);

        return $this->actionsFactory->show();
    }

    #[Override]
    public function configureCrud(Crud $crud): Crud
    {
        $crud = parent::configureCrud($crud);
        $crud->setEntityLabelInSingular(new TranslatableMessage('Post'));
        $crud->setEntityLabelInPlural(new TranslatableMessage('Posts'));
        $crud->setDefaultSort(
            ['createdAt' => 'DESC']
        );

        return $crud;
    }

    #[Override]
    public function configureFields(string $pageName): iterable
    {
        $this->crudFieldFactory->setTabPrincipal($this->getContext());
        $this->crudFieldFactory->addFieldsToTab(
            'principal',
            [
                $this->crudFieldFactory->slugField(),
                $this->crudFieldFactory->booleanField('enable', new TranslatableMessage('Enable')),
                $this->crudFieldFactory->titleField(),
                $this->crudFieldFactory->imageField('img', $pageName, self::getEntityFqcn()),
            ]
        );

        $this->crudFieldFactory->addFieldsToTab(
            'principal',
            $this->crudFieldFactory->taxonomySet(self::getEntityFqcn(), $pageName)
        );

        // Additional specific field (resume) not yet in factory bundle - placed at end of principal tab
        $translatableMessage = new TranslatableMessage('resume');
        $wysiwygField        = WysiwygField::new('resume', $translatableMessage->getMessage());
        $wysiwygField->hideOnIndex();

        $this->crudFieldFactory->addFieldsToTab('principal', [$wysiwygField]);
        $this->crudFieldFactory->setTabDate($pageName);

        yield from $this->crudFieldFactory->getConfigureFields($pageName);
    }

    #[Override]
    public function configureFilters(Filters $filters): Filters
    {
        $this->crudFieldFactory->addFilterRefUserFor($filters, self::getEntityFqcn());
        $this->crudFieldFactory->addFilterEnable($filters);
        $this->crudFieldFactory->addFilterTagsFor($filters, self::getEntityFqcn());
        $this->crudFieldFactory->addFilterCategoriesFor($filters, self::getEntityFqcn());

        $this->crudFieldFactory->addFilterCreatedAtFor($filters, self::getEntityFqcn());
        $this->crudFieldFactory->addFilterStateFor($filters, self::getEntityFqcn());
        return $filters;
    }

    public static function getEntityFqcn(): string
    {
        return Post::class;
    }
}
