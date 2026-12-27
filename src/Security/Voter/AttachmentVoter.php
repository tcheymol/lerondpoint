<?php

namespace App\Security\Voter;

use App\Entity\Attachment;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/** @extends Voter<string, Attachment> */
final class AttachmentVoter extends Voter
{
    public function __construct(
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly RequestStack $requestStack,
    ) {
    }

    #[\Override]
    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [Constants::EDIT, Constants::VIEW], true)
            && $subject instanceof Attachment;
    }

    #[\Override]
    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $track = $subject->getTrack();
        // An upload has no track until the form is submitted: only the session that uploaded it has access.
        if (!$track) {
            return in_array($subject->getId(), (array) $this->requestStack->getSession()->get('uploaded-attachment-ids', []), true);
        }
        // Published tracks are public, including to anonymous visitors (who the track voter refuses).
        if (Constants::VIEW === $attribute && $track->isValidated() && !$track->isRejected() && !$track->isDisabled() && !$track->isDraft()) {
            return true;
        }
        // Anonymous visitors create tracks too: the draft is theirs if its id is in their session (see TrackPersister::fetchSessionTrack()).
        if (Constants::VIEW === $attribute && $track->getId() && $track->getId() === $this->requestStack->getSession()->get('being-created-track-id')) {
            return true;
        }

        return $this->authorizationChecker->isGranted($attribute, $track);
    }
}
