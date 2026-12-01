<?php

namespace Labstag\Controller\Admin;

use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Labstag\Email\EmailAbstract;
use Labstag\Entity\Template;
use Labstag\Field\WysiwygField;
use Override;
use Symfony\Component\Translation\TranslatableMessage;

/**
 * @extends CrudControllerAbstract<object>
 */
class TemplateCrudController extends CrudControllerAbstract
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
        $crud->setDefaultSort(
            ['title' => 'ASC']
        );
        $crud->setEntityLabelInSingular(new TranslatableMessage('Template'));
        $crud->setEntityLabelInPlural(new TranslatableMessage('Templates'));

        return $crud;
    }

    #[Override]
    public function configureFields(string $pageName): iterable
    {
        $this->crudFieldFactory->setTabPrincipal($this->getContext());
        $currentEntity = $this->getContext()->getEntity()->getInstance();
        $textField     = TextField::new('code', new TranslatableMessage('Code'));
        if (Crud::PAGE_NEW !== $pageName) {
            $textField->setDisabled(true);
        }

        $translatableMessage = new TranslatableMessage('HTML');
        $wysiwygField        = WysiwygField::new('html', $translatableMessage->getMessage());
        $wysiwygField->onlyOnForms();

        $textareaField = TextareaField::new('text', new TranslatableMessage('Texte brut'));
        $textareaField->onlyOnForms();

        $this->crudFieldFactory->addFieldsToTab('principal', [$textField, $this->crudFieldFactory->titleField()]);

        if (!is_null($currentEntity)) {
            $template = $this->emailService->get($currentEntity->getCode());
            if ($template instanceof EmailAbstract) {
                $wysiwygField->setHelp($template->getHelp());
                $textareaField->setHelp($template->getHelp());
            }
        }

        $this->crudFieldFactory->addFieldsToTab('principal', [$wysiwygField, $textareaField]);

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
        return Template::class;
    }
}
