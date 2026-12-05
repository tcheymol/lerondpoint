<?php

namespace App\Command;

use App\Domain\Images\LocalStorage;
use App\Domain\Images\S3Storage;
use App\Repository\AttachmentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\HttpFoundation\File\File;

#[AsCommand(
    name: 'app:migrate-attachments-to-local',
    description: 'Copy the files of S3 attachments to the local storage and mark them as local',
)]
readonly class MigrateAttachmentsToLocalCommand
{
    public function __construct(
        private AttachmentRepository $repository,
        private EntityManagerInterface $em,
        private S3Storage $s3Storage,
        private LocalStorage $localStorage,
    ) {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $attachments = $this->repository->findBy(['storage' => 's3']);
        $io->note(sprintf('%d attachments to migrate', count($attachments)));

        $failures = 0;
        foreach ($io->progressIterate($attachments) as $attachment) {
            try {
                foreach ($attachment->getObjectIds() as $key) {
                    $tmp = (string) tempnam(sys_get_temp_dir(), 'att');
                    try {
                        $this->s3Storage->download($key, $tmp);
                        $this->localStorage->put(new File($tmp), $key);
                    } finally {
                        @unlink($tmp);
                    }
                }
            } catch (\Exception $e) {
                ++$failures;
                $io->warning(sprintf('Attachment %d stays on S3: %s', $attachment->getId(), $e->getMessage()));
                continue;
            }
            // S3 objects are kept, so a rollback only needs storage = 's3' in the database.
            $attachment->setStorage('local');
            // Flush each attachment, so that an interrupted run resumes where it stopped.
            $this->em->flush();
        }

        if ($failures) {
            $io->error(sprintf('%d attachments could not be migrated. Run the command again after a fix.', $failures));

            return Command::FAILURE;
        }
        $io->success('All attachments are local');

        return Command::SUCCESS;
    }
}
