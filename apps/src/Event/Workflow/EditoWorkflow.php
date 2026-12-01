<?php

namespace Labstag\Event\Workflow;

use Symfony\Component\Workflow\Attribute\AsTransitionListener;
use Symfony\Component\Workflow\Event\TransitionEvent;

class EditoWorkflow extends WorkflowAbstract
{
    /**
     * @param TransitionEvent<object> $transitionEvent
     */
    #[AsTransitionListener(workflow: 'edito', transition: 'fix')]
    public function onFix(TransitionEvent $transitionEvent): void
    {
        $edito = $transitionEvent->getSubject();
        unset($edito);
        // Ton code pour la transition "correct"
    }

    /**
     * @param TransitionEvent<object> $transitionEvent
     */
    #[AsTransitionListener(workflow: 'edito', transition: 'publish')]
    public function onPublish(TransitionEvent $transitionEvent): void
    {
        $edito = $transitionEvent->getSubject();
        unset($edito);
        // Ton code pour la transition "publish"
    }

    /**
     * @param TransitionEvent<object> $transitionEvent
     */
    #[AsTransitionListener(workflow: 'edito', transition: 'reject')]
    public function onReject(TransitionEvent $transitionEvent): void
    {
        $edito = $transitionEvent->getSubject();
        unset($edito);
        // Ton code pour la transition "reject"
    }

    /**
     * @param TransitionEvent<object> $transitionEvent
     */
    #[AsTransitionListener(workflow: 'edito', transition: 'reread')]
    public function onReread(TransitionEvent $transitionEvent): void
    {
        $edito = $transitionEvent->getSubject();
        unset($edito);
        // Ton code pour la transition "reread"
    }

    /**
     * @param TransitionEvent<object> $transitionEvent
     */
    #[AsTransitionListener(workflow: 'edito', transition: 'submit')]
    public function onSubmit(TransitionEvent $transitionEvent): void
    {
        $edito = $transitionEvent->getSubject();
        unset($edito);
        // Ton code : ex. mettre à jour une date, notifier un user...
    }
}
