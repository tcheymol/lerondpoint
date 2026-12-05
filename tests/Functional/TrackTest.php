<?php

namespace App\Tests\Functional;

use App\Tests\Abstract\AuthenticatedWebTestCase;

class TrackTest extends AuthenticatedWebTestCase
{
    public function testPublishedTrackIsPublic(): void
    {
        $track = $this->createTrack();

        $this->request('GET', '/track/'.$track->getId());

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', (string) $track->getName());
    }

    public function testListShowsPublishedTracksOnly(): void
    {
        $published = $this->createTrack();
        $draft = $this->createTrack(published: false);

        $this->request('GET', '/track');

        $this->assertResponseIsSuccessful();
        $this->assertAnySelectorTextContains('body', (string) $published->getName());
        $this->assertAnySelectorTextNotContains('body', (string) $draft->getName());
    }

    public function testAjaxSearchReturnsJson(): void
    {
        $this->createTrack();

        $this->request('POST', '/track/search', server: ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);

        $this->assertResponseIsSuccessful();
        $json = json_decode((string) $this->client?->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        $this->assertIsArray($json);
        $this->assertArrayHasKey('html', $json);
        $this->assertArrayHasKey('hasNoMoreResults', $json);
    }

    public function testNonAjaxSearchRedirectsToList(): void
    {
        $this->request('POST', '/track/search?q=foo');

        $this->assertResponseRedirects();
        $this->assertStringContainsString('q=foo', (string) $this->client?->getResponse()->headers->get('Location'));
    }

    public function testOnlyAuthorCanEdit(): void
    {
        $author = $this->createTestUser('author-'.uniqid().'@example.com');
        $track = $this->createTrack($author);

        $this->login('other-'.uniqid().'@example.com');
        $this->request('GET', '/track/'.$track->getId().'/edit');
        $this->assertResponseStatusCodeSame(403);

        $this->client?->loginUser($author);
        $this->request('GET', '/track/'.$track->getId().'/edit');
        $this->assertResponseRedirects('/track/new/1');
    }

    public function testModeratorCanEditAnyTrack(): void
    {
        $track = $this->createTrack();

        $this->login('modo-'.uniqid().'@example.com', ['ROLE_MODERATOR']);
        $this->request('GET', '/track/'.$track->getId().'/edit');

        $this->assertResponseRedirects('/track/new/1');
    }

    public function testRegeneratePreviewsRequiresAdmin(): void
    {
        $track = $this->createTrack();

        $this->login('modo-'.uniqid().'@example.com', ['ROLE_MODERATOR']);
        $this->request('GET', '/track/'.$track->getId().'/regenerate_previews');

        $this->assertResponseStatusCodeSame(403);
    }

    public function testAnonymousCanStartTrackCreation(): void
    {
        $this->request('GET', '/track/new/1');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('form');
    }

    public function testStepZeroDeletesTheSessionTrack(): void
    {
        $this->request('GET', '/track/new/0');

        $this->assertResponseRedirects();
    }
}
