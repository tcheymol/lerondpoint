<?php

namespace App\Domain\Images;

use App\Entity\Attachment;
use App\Repository\FeatureToggleRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Reconnect\S3Bundle\Service\FlysystemS3Client;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Uid\UuidV4;

readonly class AttachmentHelper
{
    public function __construct(
        private EntityManagerInterface $em,
        private FlysystemS3Client $s3Adapter,
        private ThumbnailGenerator $thumbnailGenerator,
        private ImageManipulator $imageManipulator,
        private LoggerInterface $logger,
        private LocalStorage $localStorage,
        private UrlGeneratorInterface $urlGenerator,
        private FeatureToggleRepository $featureToggleRepository,
    ) {
    }

    public function rotate(Attachment $attachment): Attachment
    {
        $objectId = $attachment->getObjectId() ?? throw new \InvalidArgumentException('Attachment has no objectId');
        $tempFilePath = sys_get_temp_dir().'/'.UuidV4::v4()->toString();
        $this->download($attachment, $objectId, $tempFilePath);
        $imagick = new \Imagick($tempFilePath);

        $this->imageManipulator->rotateImage($imagick, $tempFilePath);

        return $this->reuploadFile($attachment, $tempFilePath);
    }

    public function reuploadFile(Attachment $attachment, string $tempFilePath): Attachment
    {
        $file = new UploadedFile($tempFilePath, $attachment->getObjectId() ?? '');
        $this->deleteObjects($attachment);
        $attachment->setStorage($this->targetStorage());
        $this->uploadFile($file, $attachment);
        $this->uploadThumbnails($file, $attachment);

        unlink($tempFilePath);

        $this->em->flush();

        return $attachment;
    }

    public function createAttachment(?UploadedFile $file): ?Attachment
    {
        if (!$file) {
            return null;
        }
        try {
            $attachment = Attachment::fromFile($file)->setStorage($this->targetStorage());
            $this->uploadFile($file, $attachment);
            $this->uploadThumbnails($file, $attachment);
            $this->storeFileInfo($file, $attachment);

            unlink($file->getPathname());

            $this->em->persist($attachment);
            $this->em->flush();

            return $attachment;
        } catch (\Exception $e) {
            $this->logger->error(sprintf('Error while uploading attachment: %s', $e->getMessage()));

            return null;
        }
    }

    public function getThumbUrl(Attachment $attachment, ThumbSize $size): ?string
    {
        if ($attachment->getPreviewUrl()) {
            return $attachment->getPreviewUrl();
        }
        if (!$attachment->isLocal()) {
            return $this->s3Adapter->getPreSignedUrl($attachment->getImageObjectId($size));
        }

        return $attachment->getImageObjectId($size)
            ? $this->urlGenerator->generate('attachment_file', ['id' => $attachment->getId(), 'size' => $size->value])
            : null;
    }

    private function targetStorage(): string
    {
        return $this->featureToggleRepository->findOneBy(['name' => 'local_storage'])?->isEnabled() ? 'local' : 's3';
    }

    private function put(Attachment $attachment, File $file): string
    {
        $key = UuidV4::v4()->toString();

        return $attachment->isLocal() ? $this->localStorage->put($file, $key) : $this->s3Adapter->uploadFile($file, $key);
    }

    private function download(Attachment $attachment, string $key, string $destination): void
    {
        if ($attachment->isLocal()) {
            copy($this->localStorage->path($key), $destination);
        } else {
            $this->s3Adapter->downloadFile($key, $destination);
        }
    }

    private function remove(Attachment $attachment, string $key): void
    {
        $attachment->isLocal() ? $this->localStorage->delete($key) : $this->s3Adapter->deleteFile($key);
    }

    /** @throws \Exception */
    private function uploadFile(UploadedFile $file, Attachment $attachment): void
    {
        $attachment->setObjectId($this->put($attachment, $file));
    }

    /** @throws \Exception */
    private function uploadThumbnails(UploadedFile $file, Attachment $attachment): void
    {
        $attachment->setThumbnailObjectId($this->uploadThumbnail($file, $attachment));
        $attachment->setMediumThumbnailObjectId($this->uploadThumbnail($file, $attachment, 512));
        $attachment->setBigThumbnailObjectId($this->uploadThumbnail($file, $attachment, 1024));
    }

    /** @throws \Exception */
    public function uploadMissingThumbnails(Attachment $attachment): void
    {
        if (!$attachment->hasMissingThumbnail() || !$attachment->getObjectId()) {
            return;
        }

        $tempFilePath = (string) new UuidV4();
        $this->download($attachment, $attachment->getObjectId(), $tempFilePath);
        $originalFile = new UploadedFile($tempFilePath, $tempFilePath);

        if (!$attachment->getThumbnailObjectId()) {
            $attachment->setThumbnailObjectId($this->uploadThumbnail($originalFile, $attachment));
        }
        if (!$attachment->getMediumThumbnailObjectId()) {
            $attachment->setMediumThumbnailObjectId($this->uploadThumbnail($originalFile, $attachment, 512));
        }
        if (!$attachment->getBigThumbnailObjectId()) {
            $attachment->setBigThumbnailObjectId($this->uploadThumbnail($originalFile, $attachment, 1024));
        }

        unlink($tempFilePath);

        $this->em->flush();
    }

    /** @throws \Exception */
    private function uploadThumbnail(UploadedFile $file, Attachment $attachment, int $size = 255): ?string
    {
        $thumbnailPath = $this->thumbnailGenerator->buildThumbnail($file, $size);
        if ($thumbnailPath) {
            $thumbnailId = $this->put($attachment, new File($thumbnailPath));
            unlink($thumbnailPath);

            return $thumbnailId;
        }

        return null;
    }

    private function storeFileInfo(UploadedFile $file, Attachment $attachment): void
    {
        $imageInfo = getimagesize($file);
        if ($imageInfo) {
            $attachment->setWidth((string) $imageInfo[0])->setHeight((string) $imageInfo[1]);
        } elseif ('application/pdf' === $attachment->getKind()) {
            $attachment->setWidth('595')->setHeight('842');
        }
    }

    public function delete(Attachment $attachment): void
    {
        $this->deleteObjects($attachment);
        $this->em->remove($attachment);
        $this->em->flush();
    }

    public function deleteObjects(Attachment $attachment): void
    {
        foreach ($attachment->getObjectIds() as $objectId) {
            try {
                $this->remove($attachment, $objectId);
            } catch (\Exception $e) {
                $this->logger->error(sprintf('Error while deleting attachment %s objet with id %s: %s', $attachment->getId(), $objectId, $e->getMessage()));
            }
        }
    }
}
