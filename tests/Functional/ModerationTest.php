<?php

namespace App\Tests\Functional;

use App\Command\NotifyAssigneesCommand;
use App\Entity\RejectionCause;
use App\Entity\Track;
use App\Tests\Abstract\AuthenticatedWebTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Mime\Email;

class ModerationTest extends AuthenticatedWebTestCase
{
    public function testRegularUserIsDenied(): void
    {
        $this->login('user-'.uniqid().'@example.com');

        $this->request('GET', '/moderation');

        $this->assertResponseStatusCodeSame(403);
    }

    public function testModeratorSeesPendingTrack(): void
    {
        $track = $this->createPendingTrack();
        $this->login('modo-'.uniqid().'@example.com', ['ROLE_MODERATOR']);

        $this->request('GET', '/moderation');
        $this->assertResponseIsSuccessful();
        $this->assertAnySelectorTextContains('body', (string) $track->getName());

        foreach (['me', 'unassigned', 'rejected'] as $filter) {
            $this->request('GET', '/moderation?filter='.$filter);
            $this->assertResponseIsSuccessful();
        }

        $this->request('GET', '/moderation/'.$track->getId());
        $this->assertResponseIsSuccessful();
    }

    public function testAcceptValidatesTrackAndMailsAuthor(): void
    {
        $track = $this->createPendingTrack();
        $moderator = $this->login('modo-'.uniqid().'@example.com', ['ROLE_MODERATOR']);

        $this->request('GET', '/moderation/'.$track->getId().'/accept');

        $this->assertResponseRedirects('/moderation');
        $this->assertEmailCount(1);
        $track = $this->reload($track);
        $this->assertTrue($track->isValidated());
        $this->assertSame($moderator->getId(), $track->getValidatedBy()?->getId());
    }

    public function testRejectStoresCauseAndMailsAuthor(): void
    {
        $track = $this->createPendingTrack();
        $this->login('modo-'.uniqid().'@example.com', ['ROLE_MODERATOR']);
        $cause = $this->getEntityManager()->getRepository(RejectionCause::class)->findOneBy([]);
        $this->assertNotNull($cause);

        $this->request('GET', '/moderation/'.$track->getId().'/reject');
        $this->assertResponseIsSuccessful();
        $this->client?->submitForm('Valider', [
            'reject_track[rejectionCause]' => (string) $cause->getId(),
            'reject_track[rejectionMessage]' => 'Hors sujet',
        ]);

        $this->assertResponseRedirects('/moderation');
        $this->assertEmailCount(1);
        $track = $this->reload($track);
        $this->assertTrue($track->isRejected());
        $this->assertFalse($track->isValidated());
        $this->assertSame('Hors sujet', $track->getRejectionMessage());
    }

    public function testModeratorCanAssignSelfButNotOthers(): void
    {
        $track = $this->createPendingTrack();
        $other = $this->createTestUser('modo-other-'.uniqid().'@example.com', ['ROLE_MODERATOR']);
        $moderator = $this->login('modo-'.uniqid().'@example.com', ['ROLE_MODERATOR']);

        $this->request('POST', '/moderation/'.$track->getId().'/assign', ['assigned_to_id' => (string) $other->getId()]);
        $this->assertResponseStatusCodeSame(403);

        $this->request('POST', '/moderation/'.$track->getId().'/assign', ['assigned_to_id' => (string) $moderator->getId(), 'filter' => 'me']);
        $this->assertResponseRedirects('/moderation?filter=me');
        $this->assertEmailCount(0);
        $this->assertSame($moderator->getId(), $this->reload($track)->getAssignedTo()?->getId());

        $this->request('POST', '/moderation/'.$track->getId().'/assign', ['assigned_to_id' => '']);
        $this->assertNull($this->reload($track)->getAssignedTo());
    }

    public function testAdminCanAssignOthers(): void
    {
        $track = $this->createPendingTrack();
        $other = $this->createTestUser('modo-other-'.uniqid().'@example.com', ['ROLE_MODERATOR']);
        $this->login('admin-'.uniqid().'@example.com', ['ROLE_ADMIN']);

        $this->request('POST', '/moderation/'.$track->getId().'/assign', ['assigned_to_id' => (string) $other->getId()]);

        $this->assertResponseRedirects();
        $this->assertSame($other->getId(), $this->reload($track)->getAssignedTo()?->getId());
        $this->assertEmailCount(1);
        $this->assertEmailAddressContains($this->getMailerMessage() ?? $this->fail('No email sent'), 'To', (string) $other->getEmail());
    }

    public function testAssignToUnknownUserIs404(): void
    {
        $track = $this->createPendingTrack();
        $this->login('admin-'.uniqid().'@example.com', ['ROLE_ADMIN']);

        $this->request('POST', '/moderation/'.$track->getId().'/assign', ['assigned_to_id' => '999999']);

        $this->assertResponseStatusCodeSame(404);
    }

    public function testNotifyAssigneesCommandMailsEachAssignee(): void
    {
        $track = $this->createPendingTrack();
        $assignee = $this->createTestUser('modo-'.uniqid().'@example.com', ['ROLE_MODERATOR']);
        $track->setAssignedTo($assignee);
        $this->getEntityManager()->flush();

        $tester = new CommandTester(static::getContainer()->get(NotifyAssigneesCommand::class));

        $tester->execute(['--dry-run' => true]);
        $this->assertEmailCount(0);

        $tester->execute([]);
        $tester->assertCommandIsSuccessful();
        $recipients = array_map(fn ($m) => $m instanceof Email ? $m->getTo()[0]->getAddress() : null, $this->getMailerMessages());
        $this->assertContains($assignee->getEmail(), $recipients);
    }

    private function createPendingTrack(): Track
    {
        // Inserted as already submitted: a preUpdate on isDraft would send the creation email.
        $track = new Track()->setName('Track '.uniqid())->setDraft(false)->setEmail('author@example.com');
        $em = $this->getEntityManager();
        $em->persist($track);
        $em->flush();

        return $track;
    }

    private function reload(Track $track): Track
    {
        $em = $this->getEntityManager();
        $em->clear();
        $reloaded = $em->find(Track::class, $track->getId());
        $this->assertNotNull($reloaded);

        return $reloaded;
    }
}
