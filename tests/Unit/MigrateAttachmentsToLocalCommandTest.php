<?php

namespace App\Tests\Unit;

use App\Command\MigrateAttachmentsToLocalCommand;
use App\Domain\Images\LocalStorage;
use App\Domain\Images\S3Storage;
use App\Entity\Attachment;
use App\Repository\AttachmentRepository;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Uid\UuidV4;

class MigrateAttachmentsToLocalCommandTest extends TestCase
{
    public function testCopiesFilesAndKeepsFailedAttachmentsOnS3(): void
    {
        $ok = new Attachment()->setObjectId($okKey = UuidV4::v4()->toString())->setThumbnailObjectId($thumbKey = UuidV4::v4()->toString());
        $broken = new Attachment()->setObjectId($missingKey = UuidV4::v4()->toString());

        $repository = $this->createStub(AttachmentRepository::class);
        $repository->method('findBy')->willReturn([$ok, $broken]);
        $s3 = $this->createStub(S3Storage::class);
        $s3->method('download')->willReturnCallback(function (string $key, string $destination) use ($missingKey) {
            if ($key === $missingKey) {
                throw new \RuntimeException('NoSuchKey');
            }
            file_put_contents($destination, 'content of '.$key);
        });
        $local = new LocalStorage($dir = sys_get_temp_dir().'/lrp-'.UuidV4::v4());

        $command = new MigrateAttachmentsToLocalCommand($repository, $this->createStub(EntityManagerInterface::class), $s3, $local);
        $status = $command(new SymfonyStyle(new ArrayInput([]), new NullOutput()));

        $this->assertSame(Command::FAILURE, $status);
        $this->assertTrue($ok->isLocal());
        $this->assertFalse($broken->isLocal());
        $this->assertSame('content of '.$okKey, file_get_contents($local->path($okKey)));
        $this->assertSame('content of '.$thumbKey, file_get_contents($local->path($thumbKey)));

        array_map(unlink(...), glob($dir.'/*') ?: []);
        rmdir($dir);
    }
}
