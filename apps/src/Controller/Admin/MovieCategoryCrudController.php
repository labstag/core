<?php

namespace Labstag\Controller\Admin;

use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use Labstag\Entity\MovieCategory;
use Override;
use Symfony\Component\Translation\TranslatableMessage;

/**
 * @extends CategoryCrudControllerAbstract<object>
 */
class MovieCategoryCrudController extends CategoryCrudControllerAbstract
{
    #[Override]
    public function configureFields(string $pageName): iterable
    {
        $this->crudFieldFactory->setTabPrincipal($this->getContext());
        $titleField = $this->crudFieldFactory->titleField();
        $titleField->setFormattedValue(
            fn ($entity) => $entity->getTitle() ?? (new TranslatableMessage('Label not found'))
        );
        $this->crudFieldFactory->addFieldsToTab('principal', [$this->crudFieldFactory->slugField(), $titleField]);
        $associationField = AssociationField::new('movies', new TranslatableMessage('Movies'));
        $associationField->formatValue(fn ($entity): int => count($entity));
        $associationField->hideOnForm();

        $this->crudFieldFactory->addFieldsToTab('principal', [$associationField]);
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
        return MovieCategory::class;
    }
}
