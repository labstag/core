<?php

namespace Labstag\Event\Subscriber;

use EasyCorp\Bundle\EasyAdminBundle\Exception\EntityNotFoundException;
use Labstag\Context\ExceptionContext;
use Symfony\Component\ErrorHandler\Exception\FlattenException;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Translation\TranslatableMessage;

class ExceptionSubscriber
{
    public function __construct(
        private ExceptionContext $exceptionContext,
    )
    {
    }

    #[AsEventListener(event: KernelEvents::EXCEPTION, priority: 10)]
    public function onKernelException(ExceptionEvent $exceptionEvent): void
    {
        $throwable = $exceptionEvent->getThrowable();
        if ($throwable instanceof EntityNotFoundException) {
            $request        = $exceptionEvent->getRequest();
            $crudController = $request->query->get('crudControllerFqcn');
            if (!is_string($crudController) || '' === $crudController) {
                $attr = $request->attributes->get('crudControllerFqcn');
                if (is_string($attr) && '' !== $attr) {
                    $crudController = $attr;
                }
            }

            if (is_string($crudController) && '' !== $crudController) {
                $session = $request->getSession();
                assert($session instanceof Session);
                $session->getFlashBag()->add('danger', new TranslatableMessage('The requested data does not exist.'));
                $query = [
                    'crudControllerFqcn' => $crudController,
                    'crudAction'         => 'index',
                ];
                // preserve dashboard/menu params if present
                foreach (['menuIndex', 'submenuIndex', 'referrer'] as $key) {
                    $value = $request->query->get($key);
                    if (null !== $value) {
                        $query[$key] = $value;
                    }
                }

                $url = '/admin?' . http_build_query($query);
                $exceptionEvent->setResponse(new RedirectResponse($url));
                $exceptionEvent->stopPropagation();

                return;
            }
        }

        $flattenException = FlattenException::createFromThrowable($throwable);
        $this->exceptionContext->setException($flattenException);
    }
}
