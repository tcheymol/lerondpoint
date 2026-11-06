<?php

namespace App\Controller;

use App\Domain\Images\LocalStorage;
use App\Domain\Images\ThumbSize;
use App\Entity\Attachment;
use App\Security\Voter\Constants;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;

class AttachmentFileController extends AbstractController
{
    private const array INLINE_MIMES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'application/pdf'];

    #[Route('/attachment/{id<\d+>}/{size}', name: 'attachment_file', methods: ['GET'])]
    public function show(Request $request, Attachment $attachment, string $size, LocalStorage $storage): Response
    {
        $this->denyAccessUnlessGranted(Constants::VIEW, $attachment);

        $key = $attachment->isLocal() && ($thumbSize = ThumbSize::tryFrom($size)) ? $attachment->getImageObjectId($thumbSize) : null;
        if (!$key) {
            throw $this->createNotFoundException();
        }

        // ponytail: no-op unless nginx sends X-Sendfile-Type (X-Accel-Redirect), PHP streams otherwise
        BinaryFileResponse::trustXSendfileTypeHeader();
        $path = $storage->path($key);
        if (!is_file($path)) {
            throw $this->createNotFoundException();
        }

        // Same origin as the app: never let the browser sniff, and only inline known-safe types (no SVG/HTML).
        $mime = (string) mime_content_type($path);
        $inline = in_array($mime, self::INLINE_MIMES, true);

        $response = new BinaryFileResponse($path, 200, ['Content-Type' => $inline ? $mime : 'application/octet-stream']);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        if (!$inline) {
            $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $key);
        }
        $response->setPrivate()->setMaxAge(86400); // key changes on re-upload, so the content is immutable
        $response->setAutoLastModified()->isNotModified($request);

        return $response;
    }
}
