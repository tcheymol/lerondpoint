<?php

namespace App\Tests\Functional;

use App\Entity\FeatureToggle;
use App\Entity\NewsletterRegistration;
use App\Entity\User;
use App\Repository\FeatureToggleRepository;
use App\Tests\Abstract\AuthenticatedWebTestCase;

class AccountTest extends AuthenticatedWebTestCase
{
    public function testAccountRequiresLogin(): void
    {
        $this->request('GET', '/user/account/profile');

        $this->assertResponseRedirects('http://localhost/login');
    }

    public function testUserUpdatesProfile(): void
    {
        $user = $this->login('profile-'.uniqid().'@example.com');

        foreach (['profile', 'tracks', 'collectives'] as $page) {
            $this->request('GET', '/user/account/'.$page);
            $this->assertResponseIsSuccessful();
        }

        $crawler = $this->request('GET', '/user/account/profile');
        $this->assertNotNull($crawler);
        $this->client?->submit($crawler->filter('form[name=user] button[type=submit]')->form(), ['user[username]' => 'Jojo']);

        $this->assertResponseRedirects('/user/account');
        $this->getEntityManager()->clear();
        $this->assertSame('Jojo', $this->getEntityManager()->find(User::class, $user->getId())?->getUsername());
    }

    public function testUserCannotDeleteSomeoneElse(): void
    {
        $victim = $this->createTestUser('victim-'.uniqid().'@example.com');
        $this->login('attacker-'.uniqid().'@example.com');

        $this->request('POST', '/user/'.$victim->getId());

        $this->assertResponseStatusCodeSame(403);
    }

    public function testUserDeletesOwnAccount(): void
    {
        $user = $this->login('leaving-'.uniqid().'@example.com');
        $id = $user->getId();

        $crawler = $this->request('GET', '/user/account/profile');
        $this->assertNotNull($crawler);
        $this->client?->submit($crawler->filter('form[action="/user/'.$id.'"]')->form());

        $this->assertResponseRedirects('/home');
        $this->getEntityManager()->clear();
        $this->assertNull($this->getEntityManager()->find(User::class, $id));
    }

    public function testNewsletterSubscribeAndUnsubscribe(): void
    {
        $email = 'news-'.uniqid().'@example.com';

        $crawler = $this->request('GET', '/newsletter/subscribe');
        $this->assertNotNull($crawler);
        $this->client?->submit($crawler->filter('form')->last()->form(), [
            'newsletter_registration_form[email]' => $email,
            'newsletter_registration_form[captcha]' => 'test',
        ]);
        $this->assertResponseRedirects('/newsletter/subscribe/success');
        $registration = $this->findRegistration($email);
        $this->assertFalse((bool) $registration?->isUnsubscribed());

        $crawler = $this->request('GET', '/newsletter/unsubscribe?email='.urlencode($email));
        $this->assertNotNull($crawler);
        $this->client?->submit($crawler->filter('form')->last()->form(), [
            'newsletter_registration_form[captcha]' => 'test',
        ]);
        $this->assertResponseRedirects('/newsletter/unsubscribe');
        $this->assertTrue((bool) $this->findRegistration($email)?->isUnsubscribed());
    }

    public function testMaintenanceModeRedirectsAnonymousVisitorsOnly(): void
    {
        $toggle = self::getContainer()->get(FeatureToggleRepository::class)->findOneBy(['name' => 'website-online']);
        $this->assertInstanceOf(FeatureToggle::class, $toggle);
        $toggle->setEnabled(false);
        $this->getEntityManager()->flush();

        $this->request('GET', '/track');
        $this->assertResponseRedirects('/maintenance');
        $this->client?->followRedirect();
        $this->assertResponseRedirects('/home');
        $this->client?->followRedirect();
        $this->assertResponseIsSuccessful();

        $this->login('insider-'.uniqid().'@example.com');
        $this->request('GET', '/track');
        $this->assertResponseIsSuccessful();
    }

    private function findRegistration(string $email): ?NewsletterRegistration
    {
        $this->getEntityManager()->clear();

        return $this->getEntityManager()->getRepository(NewsletterRegistration::class)->findOneBy(['email' => $email]);
    }
}
