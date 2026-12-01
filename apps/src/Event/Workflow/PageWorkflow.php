<?php

namespace Labstag\Event\Workflow;

use Symfony\Component\Workflow\Attribute\AsTransitionListener;
use Symfony\Component\Workflow\Event\TransitionEvent;

class PageWorkflow extends WorkflowAbstract
{
    /**
     * @param TransitionEvent<object> $transitionEvent
     */
    #[AsTransitionListener(workflow: 'page', transition: 'fix')]
    public function onFix(TransitionEvent $transitionEvent): void
    {
        $page = $transitionEvent->getSubject();
        unset($page);
        // Ton code pour la transition "correct"
    }

    /**
     * @param TransitionEvent<object> $transitionEvent
     */
    #[AsTransitionListener(workflow: 'page', transition: 'publish')]
    public function onPublish(TransitionEvent $transitionEvent): void
    {
        $page = $transitionEvent->getSubject();
        unset($page);
        // Ton code pour la transition "publish"
    }

    /**
     * @param TransitionEvent<object> $transitionEvent
     */
    #[AsTransitionListener(workflow: 'page', transition: 'reject')]
    public function onReject(TransitionEvent $transitionEvent): void
    {
        $page = $transitionEvent->getSubject();
        unset($page);
        // Ton code pour la transition "reject"
    }

    /**
     * @param TransitionEvent<object> $transitionEvent
     */
    #[AsTransitionListener(workflow: 'page', transition: 'reread')]
    public function onReread(TransitionEvent $transitionEvent): void
    {
        $page = $transitionEvent->getSubject();
        unset($page);
        // Ton code pour la transition "reread"
    }

    /**
     * @param TransitionEvent<object> $transitionEvent
     */
    #[AsTransitionListener(workflow: 'page', transition: 'submit')]
    public function onSubmit(TransitionEvent $transitionEvent): void
    {
        $page = $transitionEvent->getSubject();
        unset($page);
        // Ton code : ex. mettre à jour une date, notifier un user...
    }
}
