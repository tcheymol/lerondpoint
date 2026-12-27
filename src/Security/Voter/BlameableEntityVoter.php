<?php

namespace App\Security\Voter;

use App\Entity\Interface\BlameableInterface;
use App\Entity\Track;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\User\UserInterface;

/** @extends Voter<string, mixed> */
final class BlameableEntityVoter extends Voter
{
    public function __construct(
        private readonly BlameableEntitySecurityChecker $blameableEntitySecurityChecker,
        private readonly RequestStack $requestStack,
    ) {
    }

    #[\Override]
    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [Constants::EDIT, Constants::VIEW], true)
            && $subject instanceof BlameableInterface;
    }

    #[\Override]
    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();
        if (!$user instanceof UserInterface && $subject instanceof Track && $this->isSessionDraft($subject)) {
            return true;
        }

        if (
            !$user instanceof UserInterface || !$subject instanceof BlameableInterface
        ) {
            return false;
        }

        return match ($attribute) {
            Constants::EDIT => $this->blameableEntitySecurityChecker->canEdit($subject),
            Constants::VIEW => $this->blameableEntitySecurityChecker->canView($subject),
            default => false,
        };
    }

    // Anonymous visitors create tracks too: the draft is theirs if its id is in their session (see TrackPersister::fetchSessionTrack()).
    private function isSessionDraft(Track $track): bool
    {
        $request = $this->requestStack->getCurrentRequest();

        return $track->isDraft()
            && $track->getId()
            && $request?->hasSession()
            && $track->getId() === $request->getSession()->get('being-created-track-id');
    }
}
