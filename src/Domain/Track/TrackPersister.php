<?php

namespace App\Domain\Track;

use App\Domain\Moderation\ModerationMailer;
use App\Domain\Security\SessionAwareTrait;
use App\Entity\Track;
use App\Entity\User;
use App\Form\Model\RejectTrack;
use App\Form\TrackType;
use App\Repository\AttachmentRepository;
use App\Repository\TrackRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

readonly class TrackPersister
{
    use SessionAwareTrait;

    public function __construct(
        private EntityManagerInterface $em,
        private TrackAttachmentHelper $attachmentHelper,
        private TrackVideoHelper $videoHelper,
        private RequestStack $requestStack,
        private TrackRepository $trackRepository,
        private AuthorizationCheckerInterface $authorizationChecker,
        private AttachmentRepository $attachmentRepository,
        private Security $security,
        private ModerationMailer $moderationMailer,
    ) {
    }

    public function persist(Track $track, ?int $creationStep = 1): Track
    {
        $isInSession = null === $track->getId();

        $track->bumpCreationStep($creationStep);
        $this->attachmentHelper->handleAttachments($track);
        $this->videoHelper->handleVideo($track);
        $this->em->persist($track);
        $this->em->flush();

        if ($isInSession) {
            $this->updateSessionTrack($track);
        }

        return $track;
    }

    public function publish(Track $track): void
    {
        $this->clearSessionTrack();
        $track->setCreationStep(TrackType::STEPS_COUNT + 1);
        $track->publish();
        $this->em->flush();
    }

    public function accept(Track $track): void
    {
        $track->accept();
        /** @var User $user */
        $user = $this->security->getUser();
        $track->setValidatedBy($user);
        $this->em->flush();
    }

    public function reject(Track $track, RejectTrack $rejectTrack): void
    {
        $track->reject($rejectTrack);
        /** @var User $user */
        $user = $this->security->getUser();
        $track->setRejectedBy($user);
        $this->em->flush();
    }

    public function assign(Track $track, ?User $assignee): void
    {
        $track->setAssignedTo($assignee);
        $track->setAssignedAt($assignee ? new \DateTimeImmutable() : null);
        $this->em->flush();

        if ($assignee && $assignee !== $this->security->getUser()) {
            $this->moderationMailer->assign($track, $assignee);
        }
    }

    public function remove(Track $track): void
    {
        $this->attachmentHelper->deleteAttachments($track);
        $this->em->remove($track);
        $this->em->flush();
    }

    public function fetchSessionTrack(): Track
    {
        $trackId = $this->getSession()->get('being-created-track-id');
        $track = !$trackId ? null : $this->trackRepository->find($trackId);

        if (
            $this->authorizationChecker->isGranted('ROLE_USER')
            && !$this->authorizationChecker->isGranted('EDIT', $track)
        ) {
            $track = null;
        }

        return !$track ? new Track() : $track;
    }

    public function updateSessionTrack(Track $track): void
    {
        $this->requestStack->getSession()->set('being-created-track-id', $track->getId());
    }

    public function markTrackFinished(Track $track): void
    {
        $track->setCreationStep(TrackType::STEPS_COUNT + 1);
        $this->em->flush();
    }

    private function clearSessionTrack(): void
    {
        $this->requestStack->getSession()->remove('being-created-track-id');
    }

    public function updateCover(Track $track, ?int $newCoverId): void
    {
        if (!$newCoverId) {
            return;
        }

        $cover = $this->attachmentRepository->find($newCoverId);
        if ($cover) {
            $track->setCoverAttachment($cover);
            $this->em->flush();
        }
    }

    /** @param string[] $orderedIds */
    public function reorderAttachments(Track $track, array $orderedIds): void
    {
        $attachments = $track->getAttachments();
        foreach ($orderedIds as $position => $id) {
            $attachment = $attachments->filter(fn ($a) => (string) $a->getId() === $id)->first();
            if ($attachment) {
                $attachment->setPosition($position);
            }
        }
        $this->em->flush();
    }
}
