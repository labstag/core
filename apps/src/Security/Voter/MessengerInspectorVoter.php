<?php

namespace Labstag\Security\Voter;

use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\User\UserInterface;

class MessengerInspectorVoter extends Voter
{
    public const DELETE = 'MESSENGER_INSPECTOR_DELETE';

    public const PURGE = 'MESSENGER_INSPECTOR_PURGE';

    public const RETRY = 'MESSENGER_INSPECTOR_RETRY';

    public const VIEW_DASHBOARD = 'MESSENGER_INSPECTOR_VIEW_DASHBOARD';

    public const VIEW_ERRORS = 'MESSENGER_INSPECTOR_VIEW_ERRORS';

    public const VIEW_MESSAGES = 'MESSENGER_INSPECTOR_VIEW_MESSAGES';

    public const VIEW_PAYLOAD = 'MESSENGER_INSPECTOR_VIEW_PAYLOAD';

    protected function supports(string $attribute, mixed $subject): bool // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
    {
        return in_array(
            $attribute,
            [
                self::VIEW_DASHBOARD,
                self::VIEW_MESSAGES,
                self::VIEW_PAYLOAD,
                self::VIEW_ERRORS,
                self::RETRY,
                self::DELETE,
                self::PURGE,
            ],
            true
        );
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
    {
        $user = $token->getUser();
        if (!$user instanceof UserInterface) {
            return false;
        }

        return in_array('ROLE_ADMIN', $user->getRoles(), true);
    }
}
