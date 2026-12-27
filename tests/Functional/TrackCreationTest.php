<?php

namespace App\Tests\Functional;

use App\Entity\Attachment;
use App\Entity\FeatureToggle;
use App\Entity\Track;
use App\Repository\TrackRepository;
use App\Tests\Abstract\AuthenticatedWebTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class TrackCreationTest extends AuthenticatedWebTestCase
{
    public function setUp(): void
    {
        parent::setUp();
        $em = $this->getEntityManager();
        $em->persist(new FeatureToggle()->setName('local_storage')->setEnabled(true));
        $em->flush();
    }

    public function testAnonymousCreatesTrackWithImageThenPublishesIt(): void
    {
        $attachmentId = $this->uploadImage();

        $crawler = $this->request('GET', '/track/new/1');
        $this->assertNotNull($crawler);
        $this->client?->submit($crawler->filter('form[name=track]')->form(), [
            'track[name]' => 'Ma banderole',
            'track[attachmentsIds]' => (string) $attachmentId,
            'track[captcha]' => 'test',
        ], ['HTTP_ACCEPT' => 'text/html']);
        $this->assertResponseRedirects('/track/new/2');

        $track = $this->findTrack('Ma banderole');
        $this->assertTrue($track->isDraft());
        $this->assertSame(1, $track->countAttachments());

        // The draft is in the session, so its anonymous author can see the image.
        $this->request('GET', '/attachment/'.$attachmentId.'/small');
        $this->assertResponseIsSuccessful();

        // Skip steps 2 to 4, which only fill optional fields.
        $this->findTrack('Ma banderole')->setCreationStep(5)->setEmail('author@example.com');
        $this->getEntityManager()->flush();

        $this->request('GET', '/track/new/5');
        $this->assertResponseRedirects('/track');
        $this->assertEmailCount(1);
        $track = $this->findTrack('Ma banderole');
        $this->assertFalse($track->isDraft());
        $this->assertTrue($track->needsModeration());

        // The session no longer holds the draft: a stranger cannot read the pending image.
        $this->client?->restart();
        $this->request('GET', '/attachment/'.$attachmentId.'/small');
        $this->assertResponseRedirects('http://localhost/login');
    }

    public function testUploaderSeesAndDeletesItsImageBeforeTheTrackIsSaved(): void
    {
        $url = '/attachment/'.$this->uploadImage().'/small';
        $otherId = $this->uploadImage();

        $this->request('GET', $url);
        $this->assertResponseIsSuccessful();
        $this->request('GET', '/attachments/'.$otherId.'/delete');
        $this->assertResponseRedirects('/attachments/previews?ids=');

        $this->client?->restart();
        $this->request('GET', $url);
        $this->assertResponseRedirects('http://localhost/login');
    }

    public function testAnonymousChangesCoverAndOrderOfItsOwnDraftOnly(): void
    {
        $first = $this->uploadImage();
        $second = $this->uploadImage();
        $foreign = $this->uploadImage();
        $crawler = $this->request('GET', '/track/new/1');
        $this->assertNotNull($crawler);
        $this->client?->submit($crawler->filter('form[name=track]')->form(), [
            'track[name]' => 'Deux images',
            'track[attachmentsIds]' => $first.','.$second,
            'track[captcha]' => 'test',
        ]);
        $this->assertResponseRedirects('/track/new/2');
        $url = '/track/'.$this->findTrack('Deux images')->getId();

        $this->request('GET', $url.'/update_cover?newCoverId='.$second);
        $this->assertResponseIsSuccessful();
        $track = $this->findTrack('Deux images');
        $this->assertSame($second, $track->getCoverAttachment()?->getId());

        // An attachment of another track cannot become the cover.
        $this->request('GET', $url.'/update_cover?newCoverId='.$foreign);
        $track = $this->findTrack('Deux images');
        $this->assertSame($second, $track->getCoverAttachment()?->getId());

        $this->request('GET', $url.'/reorder_attachments');
        $this->assertResponseIsSuccessful();
        $this->request('POST', $url.'/reorder_attachments', ['positions' => $first.','.$second, 'step' => '2']);
        $this->assertResponseRedirects('/track/new/2');
        $ids = $this->findTrack('Deux images')->sortAttachments()->map(static fn (Attachment $a) => $a->getId())->toArray();
        $this->assertSame([$first, $second], $ids);

        // Once published, the track is no longer editable, even if its id is still in the session.
        $this->findTrack('Deux images')->setDraft(false);
        $this->getEntityManager()->flush();
        $this->request('GET', $url.'/update_cover');
        $this->assertResponseRedirects('http://localhost/login');

        $this->findTrack('Deux images')->setDraft(true);
        $this->getEntityManager()->flush();
        $this->client?->restart();
        foreach (['/update_cover', '/reorder_attachments'] as $path) {
            $this->request('GET', $url.$path);
            $this->assertResponseRedirects('http://localhost/login');
        }
        $this->request('POST', $url.'/reorder_attachments', ['positions' => $second.','.$first]);
        $this->assertResponseRedirects('http://localhost/login');
    }

    public function testStepZeroDeletesTheDraft(): void
    {
        $attachmentId = $this->uploadImage();
        $crawler = $this->request('GET', '/track/new/1');
        $this->assertNotNull($crawler);
        $this->client?->submit($crawler->filter('form[name=track]')->form(), [
            'track[name]' => 'À jeter',
            'track[attachmentsIds]' => (string) $attachmentId,
            'track[captcha]' => 'test',
        ]);

        $this->request('GET', '/track/new/0');

        $this->assertResponseRedirects('/track');
        $this->assertNull(self::getContainer()->get(TrackRepository::class)->findOneBy(['name' => 'À jeter']));
    }

    public function testStepOneRequiresAnAttachmentOrUrl(): void
    {
        $crawler = $this->request('GET', '/track/new/1');
        $this->assertNotNull($crawler);
        $this->client?->submit($crawler->filter('form[name=track]')->form(), [
            'track[name]' => 'Sans rien',
            'track[captcha]' => 'test',
        ]);

        $this->assertResponseStatusCodeSame(422);
    }

    public function testUploadWithoutFileReturnsNullId(): void
    {
        $this->request('POST', '/attachments');

        $this->assertResponseIsSuccessful();
        $this->assertSame('{"id":null}', $this->client?->getResponse()->getContent());
    }

    private function findTrack(string $name): Track
    {
        // Each request reboots the kernel and clears the previous entity manager: always read from the current one.
        $track = self::getContainer()->get(TrackRepository::class)->findOneBy(['name' => $name]);
        $this->assertInstanceOf(Track::class, $track);

        return $track;
    }

    private function uploadImage(): int
    {
        $path = tempnam(sys_get_temp_dir(), 'img').'.png';
        $image = new \Imagick();
        $image->newImage(40, 30, 'red');
        $image->setImageFormat('png');
        $image->writeImage($path);

        $this->request('POST', '/attachments', files: ['file' => new UploadedFile($path, 'banderole.png', 'image/png', null, true)]);
        $this->assertResponseIsSuccessful();
        $json = json_decode((string) $this->client?->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        $this->assertIsArray($json);
        $this->assertIsInt($json['id']);

        return $json['id'];
    }
}
