<?php

namespace App\Tests\Unit;

use App\Entity\Track;
use App\Entity\User;
use App\EventSubscriber\DisableSubscriber;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\PreUpdateEventArgs;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;

class ModerationResetTest extends TestCase
{
    public function testRejectClearsValidatedBy(): void
    {
        $track = new Track()->accept();
        $track->setValidatedBy(new User('a@example.com'));

        $track->reject();

        $this->assertNull($track->getValidatedBy());
    }

    public function testAcceptClearsRejectedBy(): void
    {
        $track = new Track()->reject();
        $track->setRejectedBy(new User('a@example.com'));

        $track->accept();

        $this->assertNull($track->getRejectedBy());
    }

    public function testUncheckingValidatedInAdminClearsValidatedBy(): void
    {
        $track = new Track()->accept();
        $track->setValidatedBy(new User('a@example.com'));
        $track->setValidated(false);

        $security = $this->createStub(Security::class);
        $security->method('getUser')->willReturn(new User('admin@example.com'));
        $changeSet = ['validated' => [true, false]];
        $args = new PreUpdateEventArgs($track, $this->createStub(EntityManagerInterface::class), $changeSet);

        new DisableSubscriber($security)->preUpdate($args);

        $this->assertNull($track->getValidatedBy());
    }
}
