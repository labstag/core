<?php

namespace Labstag\Controller\Admin;

use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\ChoiceFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\DateTimeFilter;
use Labstag\Entity\MessengerMessage;
use Override;
use Symfony\Component\Translation\TranslatableMessage;
use Throwable;

/**
 * @extends CrudControllerAbstract<object>
 */
class MessengerCrudController extends CrudControllerAbstract
{
    public function configureActions(Actions $actions): Actions
    {
        return $actions->disable(Action::NEW)->disable(Action::EDIT)->add(Crud::PAGE_INDEX, Action::DETAIL);
    }

    public function configureCrud(Crud $crud): Crud
    {
        $crud = parent::configureCrud($crud);
        $crud->setEntityLabelInSingular(new TranslatableMessage('Message'));
        $crud->setEntityLabelInPlural(new TranslatableMessage('Messages'));
        $crud->setDefaultSort(
            ['createdAt' => 'DESC']
        );

        return $crud;
    }

    public function configureFields(string $pageName): iterable // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter,Generic.Metrics.CyclomaticComplexity.TooHigh
    {
        yield IdField::new('id', new TranslatableMessage('ID'))->onlyOnDetail();
        yield TextField::new('queueName', new TranslatableMessage('Queue'));
        yield TextField::new('body', new TranslatableMessage('Body'))->formatValue(
            function (?string $value): string {
                if (!is_string($value) || '' === $value) {
                    return '';
                }

                if (preg_match('/Labstag\\\\\\\\Message\\\\\\\\\w+/', $value, $matches)) {
                    return stripslashes($matches[0]);
                }

                return mb_substr($value, 0, 80);
            }
        )->onlyOnIndex();
        yield TextField::new('body', new TranslatableMessage('Body'))->formatValue(
            function (?string $value): string {
                if (!is_string($value) || '' === $value) {
                    return '';
                }

                if (!preg_match('/Labstag\\\\\\\\Message\\\\\\\\\w+/', $value, $matches)) {
                    return $value;
                }

                $norm  = str_replace('\\"', '"', $value);
                $norm  = str_replace('\\\\\\\\', '\\\\', $norm);

                $class = stripslashes($matches[0]);
                $lines = [$class];

                if (preg_match('/correlationId";s:\d+:"([^"]*)"/', $norm, $m)) {
                    $lines[] = 'correlationId: ' . $m[1];
                }

                if (preg_match('/delay";i:(\d+)/', $norm, $m)) {
                    $lines[] = 'delay: ' . $m[1] . ' ms';
                }

                // Extract message properties (private fields): \0Class\0prop";N or s:.. or i:..
                if (preg_match_all('/\x00[A-Za-z0-9_\\\\]+Message\x00(\w+)";(?:N|s:\d+:"([^"]*)"|i:(-?\d+))/', $norm, $pm, PREG_SET_ORDER)) {
                    foreach ($pm as $p) {
                        $name = $p[1];
                        $val  = $p[3] ?? ($p[2] ?? 'null');
                        if ('null' === $val && isset($p[2]) && '' === $p[2]) {
                            $val = '""';
                        }

                        $lines[] = $name . ': ' . $val;
                    }
                }

                return implode("\n", $lines);
            }
        )->onlyOnDetail();
        yield TextField::new('status', new TranslatableMessage('Status'))->formatValue(
            function ($value, ?MessengerMessage $entity): string {
                $status = $entity instanceof MessengerMessage ? $entity->getStatus() : (string) $value;
                $colors = [
                    'pending'    => 'warning',
                    'processing' => 'info',
                    'failed'     => 'danger',
                ];
                $color = $colors[$status] ?? 'secondary';

                return sprintf('<span class="badge bg-%s">%s</span>', $color, $status);
            }
        )->renderAsHtml();
        yield DateTimeField::new('createdAt', new TranslatableMessage('Created At'));
        yield DateTimeField::new('availableAt', new TranslatableMessage('Available At'));
        yield DateTimeField::new('deliveredAt', new TranslatableMessage('Delivered At'));
        yield TextField::new('headers', new TranslatableMessage('Headers'))->onlyOnDetail();
    }

    #[Override]
    public function configureFilters(Filters $filters): Filters
    {
        $connection = $this->managerRegistry->getConnection();
        try {
            $queues = $connection->fetchFirstColumn('SELECT DISTINCT queue_name FROM messenger_messages ORDER BY queue_name');
        } catch (Throwable) {
            $queues = [];
        }

        $choices = [];
        foreach ($queues as $queue) {
            if (is_string($queue) && '' !== $queue) {
                $choices[$queue] = $queue;
            }
        }

        if ([] === $choices) {
            $filters->add('queueName');
        } else {
            $filters->add(
                ChoiceFilter::new('queueName', new TranslatableMessage('Queue'))->setChoices($choices)
            );
        }

        $filters->add(DateTimeFilter::new('createdAt', new TranslatableMessage('Created At')));
        $filters->add(DateTimeFilter::new('availableAt', new TranslatableMessage('Available At')));
        $filters->add(DateTimeFilter::new('deliveredAt', new TranslatableMessage('Delivered At')));

        return $filters;
    }

    public static function getEntityFqcn(): string
    {
        return MessengerMessage::class;
    }
}
