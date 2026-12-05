<?php

namespace App\Command;

use App\Domain\Moderation\ModerationMailer;
use App\Repository\TrackRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:notify-assignees',
    description: 'Send the assignment email for every track that waits for moderation and has an assignee',
)]
readonly class NotifyAssigneesCommand
{
    public function __construct(private TrackRepository $trackRepository, private ModerationMailer $mailer)
    {
    }

    public function __invoke(SymfonyStyle $io, #[Option] bool $dryRun = false): int
    {
        $count = 0;
        foreach ($this->trackRepository->findToModerate() as $track) {
            $assignee = $track->getAssignedTo();
            if (!$assignee) {
                continue;
            }

            $io->writeln(sprintf('%s -> %s', $track->getName(), $assignee->getEmail()));
            if (!$dryRun) {
                $this->mailer->assign($track, $assignee);
            }
            ++$count;
        }

        $io->success(sprintf('%d email(s) %s', $count, $dryRun ? 'to send (dry run)' : 'sent'));

        return Command::SUCCESS;
    }
}
