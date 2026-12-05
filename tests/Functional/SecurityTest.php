<?php

namespace App\Tests\Functional;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Tests\Abstract\AuthenticatedWebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class SecurityTest extends AuthenticatedWebTestCase
{
    public function testSignUpCreatesUserAndSendsConfirmationEmail(): void
    {
        $email = 'new-'.uniqid().'@example.com';
        $crawler = $this->request('GET', '/sign_up');
        $this->assertNotNull($crawler);

        $this->client?->submit($crawler->filter('form[name=user] button[type=submit]')->form(), [
            'user[email]' => $email,
            'user[plainPassword][first]' => 'Correct-Horse-Battery-42',
            'user[plainPassword][second]' => 'Correct-Horse-Battery-42',
            'user[captcha]' => 'test',
        ]);

        $this->assertResponseRedirects();
        $this->assertStringStartsWith('/sign_up/success', (string) $this->client?->getResponse()->headers->get('Location'));
        $this->assertEmailCount(1);
        $user = $this->findUser($email);
        $this->assertNotNull($user);
        $this->assertFalse((bool) $user->isValidatedEmail());
        $this->assertNotSame('Correct-Horse-Battery-42', $user->getPassword());
    }

    public function testSignUpRejectsWeakPassword(): void
    {
        $email = 'weak-'.uniqid().'@example.com';
        $crawler = $this->request('GET', '/sign_up');
        $this->assertNotNull($crawler);

        $this->client?->submit($crawler->filter('form[name=user] button[type=submit]')->form(), [
            'user[email]' => $email,
            'user[plainPassword][first]' => 'azerty',
            'user[plainPassword][second]' => 'azerty',
            'user[captcha]' => 'test',
        ]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertNull($this->findUser($email));
    }

    public function testLoginWithVerifiedEmail(): void
    {
        $user = $this->createUserWithPassword(validatedEmail: true);

        $this->submitLogin((string) $user->getEmail(), 'secret-password');

        $this->assertResponseRedirects();
        $this->client?->followRedirect();
        $this->assertNotNull(self::getContainer()->get('security.token_storage')->getToken()?->getUser());
    }

    public function testLoginIsRefusedUntilEmailIsVerified(): void
    {
        $user = $this->createUserWithPassword(validatedEmail: false);

        $this->submitLogin((string) $user->getEmail(), 'secret-password');

        $this->assertResponseRedirects('/login');
        $this->client?->followRedirect();
        $this->assertSelectorExists('.alert-danger');
    }

    public function testLoginIsRefusedForDisabledUser(): void
    {
        $user = $this->createUserWithPassword(validatedEmail: true);
        $user->setDisabled(true);
        $this->getEntityManager()->flush();

        $this->submitLogin((string) $user->getEmail(), 'secret-password');

        $this->assertResponseRedirects('/login');
        $this->client?->followRedirect();
        $this->assertSelectorExists('.alert-danger');
    }

    public function testUserWhoDidNotAcceptTermsIsRedirected(): void
    {
        $user = new User('terms-'.uniqid().'@example.com')->setPassword('x');
        $em = $this->getEntityManager();
        $em->persist($user);
        $em->flush();
        $this->client?->loginUser($user);

        $this->request('GET', '/track');
        $this->assertResponseRedirects('/accept_terms');

        $this->request('GET', '/do_accept_terms');
        $this->assertResponseRedirects('/home');
        $this->assertTrue((bool) $this->findUser((string) $user->getEmail())?->hasAcceptedTerms());
    }

    public function testVerifyEmailWithoutIdRedirectsToLogin(): void
    {
        $this->request('GET', '/verify/email?id=999999');

        $this->assertResponseRedirects('/login');
    }

    private function createUserWithPassword(bool $validatedEmail): User
    {
        $user = new User('login-'.uniqid().'@example.com')->acceptTerms()->setValidatedEmail($validatedEmail);
        $hasher = self::getContainer()->get(UserPasswordHasherInterface::class);
        $user->setPassword($hasher->hashPassword($user, 'secret-password'));
        $em = $this->getEntityManager();
        $em->persist($user);
        $em->flush();

        return $user;
    }

    private function submitLogin(string $email, string $password): void
    {
        $crawler = $this->request('GET', '/login');
        $this->assertNotNull($crawler);
        $this->client?->submit($crawler->filter('form button[type=submit]')->form(), [
            '_username' => $email,
            '_password' => $password,
        ]);
    }

    private function findUser(string $email): ?User
    {
        $this->getEntityManager()->clear();

        return self::getContainer()->get(UserRepository::class)->findOneBy(['email' => $email]);
    }
}
