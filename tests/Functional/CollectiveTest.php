<?php

namespace App\Tests\Functional;

use App\Entity\Collective;
use App\Entity\Invitation;
use App\Entity\User;
use App\Tests\Abstract\AuthenticatedWebTestCase;

class CollectiveTest extends AuthenticatedWebTestCase
{
    public function testShowAndMap(): void
    {
        $collective = $this->createCollective();

        $this->request('GET', '/collective/'.$collective->getId());
        $this->assertResponseIsSuccessful();
        $this->assertAnySelectorTextContains('body', (string) $collective->getName());

        $this->request('GET', '/collective/map/metropolis');
        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString((string) $collective->getName(), (string) $this->client?->getResponse()->getContent());
    }

    public function testDeleteNeedsOwnerAndCsrfToken(): void
    {
        $owner = $this->createTestUser('owner-'.uniqid().'@example.com');
        $collective = $this->createCollective($owner);
        $id = $collective->getId();

        $this->login('other-'.uniqid().'@example.com');
        $this->request('POST', '/collective/'.$id);
        $this->assertResponseStatusCodeSame(403);

        $this->client?->loginUser($owner);
        $this->request('POST', '/collective/'.$id, ['_token' => 'forged']);
        $this->assertResponseRedirects('/collective/map');
        $this->getEntityManager()->clear();
        $this->assertNotNull($this->getEntityManager()->find(Collective::class, $id), 'An invalid CSRF token must not delete.');
    }

    public function testMemberCanInvite(): void
    {
        $member = $this->createTestUser('member-'.uniqid().'@example.com');
        $collective = $this->createCollective();
        $member->addCollective($collective);
        $this->getEntityManager()->flush();
        $this->client?->loginUser($member);

        $crawler = $this->request('GET', '/collective/invite/'.$collective->getId());
        $this->assertResponseIsSuccessful();
        $this->assertNotNull($crawler);
        $this->client?->submit($crawler->filter('form button[type=submit]')->form(), ['form[email]' => 'stranger-'.uniqid().'@example.com']);

        $this->assertResponseRedirects('/user/account/collectives');
        $this->assertEmailCount(1);
    }

    public function testNonMemberCannotInvite(): void
    {
        $collective = $this->createCollective();
        $this->login('outsider-'.uniqid().'@example.com');

        $this->request('GET', '/collective/invite/'.$collective->getId());

        $this->assertResponseStatusCodeSame(403);
    }

    public function testOnlyInvitedUserCanAcceptInvitation(): void
    {
        [$invitation, $invited] = $this->createInvitation();

        $this->request('GET', '/invitation/'.$invitation->getId().'/accept');
        $this->assertResponseRedirects('/login');

        $this->login('intruder-'.uniqid().'@example.com');
        $this->request('GET', '/invitation/'.$invitation->getId().'/accept');
        $this->assertResponseStatusCodeSame(403);

        $this->client?->loginUser($invited);
        $this->request('GET', '/invitation/'.$invitation->getId().'/accept');
        $this->assertResponseRedirects('/user/account/collectives');
        $this->getEntityManager()->clear();
        $invited = $this->getEntityManager()->find(User::class, $invited->getId());
        $this->assertCount(1, $invited?->getCollectives() ?? []);
    }

    public function testOnlyInvitedUserCanRejectInvitation(): void
    {
        [$invitation, $invited] = $this->createInvitation();
        $id = $invitation->getId();

        $this->login('intruder-'.uniqid().'@example.com');
        $this->request('GET', '/invitation/'.$id.'/reject');
        $this->assertResponseStatusCodeSame(403);

        $this->client?->loginUser($invited);
        $this->request('GET', '/invitation/'.$id.'/reject');
        $this->assertResponseRedirects('/user/account/collectives');
        $this->getEntityManager()->clear();
        $this->assertNull($this->getEntityManager()->find(Invitation::class, $id));
    }

    public function testAnonymousCannotAcceptUnregisteredInvitation(): void
    {
        $owner = $this->createTestUser('owner-'.uniqid().'@example.com');
        $invitation = new Invitation($this->createCollective($owner), null, $owner);
        $invitation->setUnregisteredEmail('nobody@example.com');
        $em = $this->getEntityManager();
        $em->persist($invitation);
        $em->flush();

        $this->request('GET', '/invitation/'.$invitation->getId().'/reject');

        $this->assertResponseRedirects('/login');
    }

    /** @return array{Invitation, User} */
    private function createInvitation(): array
    {
        $owner = $this->createTestUser('owner-'.uniqid().'@example.com');
        $invited = $this->createTestUser('invited-'.uniqid().'@example.com');
        $invitation = new Invitation($this->createCollective($owner), $invited, $owner);
        $em = $this->getEntityManager();
        $em->persist($invitation);
        $em->flush();

        return [$invitation, $invited];
    }
}
