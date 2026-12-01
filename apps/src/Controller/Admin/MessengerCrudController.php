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
use ReflectionClass;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Stamp\DelayStamp;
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
        $bodyField = TextField::new('body', new TranslatableMessage('Body'));
        if (Crud::PAGE_INDEX === $pageName) {
            $bodyField->formatValue(
                static function (?string $value): string {
                    $formatted = self::formatMessengerBody($value);
                    if ('' === $formatted) {
                        return '';
                    }

                    return strtok($formatted, "\n") ?: $formatted;
                }
            );
        } else {
            $bodyField->renderAsHtml()->formatValue(
                static fn (?string $value): string => nl2br(
                    htmlspecialchars(self::formatMessengerBody($value), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                )
            );
        }

        yield $bodyField;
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

    public static function formatMessengerBody(?string $value): string
    {
        if (!is_string($value) || '' === $value) {
            return '';
        }

        $decoded = @unserialize($value);
        if (false === $decoded && 'b:0;' !== $value) {
            $decoded = @unserialize(stripslashes($value));
        }

        if (false === $decoded && 'b:0;' !== $value) {
            return $value;
        }

        $envelope = null;
        $message  = $decoded;
        if ($decoded instanceof Envelope) {
            $envelope = $decoded;
            $message  = $decoded->getMessage();
        }

        if (!is_object($message)) {
            return $value;
        }

        $lines = [$message::class];
        $lines = [
            ...$lines,
            ...self::formatMessengerProperties($message),
        ];

        if ($envelope instanceof Envelope) {
            $delayStamp = $envelope->last(DelayStamp::class);
            if ($delayStamp instanceof DelayStamp) {
                $lines[] = 'delay: ' . $delayStamp->getDelay() . ' ms';
            }
        }

        return implode("\n", $lines);
    }

    public static function getEntityFqcn(): string
    {
        return MessengerMessage::class;
    }

    /**
     * @return list<string>
     */
    private static function formatMessengerProperties(object $message): array
    {
        $lines           = [];
        $reflectionClass = new ReflectionClass($message);
        foreach ($reflectionClass->getProperties() as $reflectionProperty) {
            $name    = $reflectionProperty->getName();
            $val     = $reflectionProperty->getValue($message);
            $lines[] = $name . ': ' . self::formatMessengerValue($val);
        }

        return $lines;
    }

    private static function formatMessengerValue(mixed $value): string
    {
        if (null === $value) {
            return 'null';
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        if (is_string($value)) {
            return $value;
        }

        $json = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        if (is_string($json)) {
            return $json;
        }

        return get_debug_type($value);
    }
}
