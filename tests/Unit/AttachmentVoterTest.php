<?php

namespace App\Tests\Unit;

use App\Entity\Attachment;
use App\Entity\Track;
use App\Security\Voter\AttachmentVoter;
use App\Security\Voter\Constants;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Security\Core\Authentication\Token\NullToken;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

class AttachmentVoterTest extends TestCase
{
    public function testAnonymousCanViewAttachmentOfTheTrackInItsSession(): void
    {
        $track = new Track()->setDraft(true);
        new \ReflectionProperty(Track::class, 'id')->setValue($track, 42);
        $attachment = new Attachment()->setTrack($track);

        $session = new Session(new MockArraySessionStorage());
        $session->set('being-created-track-id', 42);
        $request = new Request();
        $request->setSession($session);
        $requestStack = new RequestStack([$request]);

        $checker = $this->createStub(AuthorizationCheckerInterface::class);
        $checker->method('isGranted')->willReturn(false);
        $voter = new AttachmentVoter($checker, $requestStack);

        $this->assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote(new NullToken(), $attachment, [Constants::VIEW]));

        $session->set('being-created-track-id', 7);
        $this->assertSame(VoterInterface::ACCESS_DENIED, $voter->vote(new NullToken(), $attachment, [Constants::VIEW]));
    }
}
