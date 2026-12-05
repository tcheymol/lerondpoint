<?php

namespace App\Tests\Unit;

use App\Entity\Collective;
use App\Entity\Track;
use App\Entity\User;
use App\Security\Voter\BlameableEntitySecurityChecker;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class BlameableEntitySecurityCheckerTest extends TestCase
{
    public function testAnonymousCanNeitherViewNorEdit(): void
    {
        $checker = $this->checker(null);

        $this->assertFalse($checker->canView(new Track()->accept()));
        $this->assertFalse($checker->canEdit(new Track()));
    }

    public function testAuthorCanViewAndEditOwnUnvalidatedTrack(): void
    {
        $author = new User('author@example.com');
        $track = new Track();
        $track->setCreatedBy($author);
        $checker = $this->checker($author);

        $this->assertTrue($checker->canView($track));
        $this->assertTrue($checker->canEdit($track));
    }

    public function testCollectiveOwnerCanEdit(): void
    {
        $owner = new User('owner@example.com');

        $this->assertTrue($this->checker($owner)->canEdit(new Collective('C')->setOwner($owner)));
    }

    public function testOtherUserSeesOnlyValidatedEnabledEntities(): void
    {
        $checker = $this->checker(new User('other@example.com'));
        $disabled = new Track()->accept();
        $disabled->setDisabled(true);

        $this->assertTrue($checker->canView(new Track()->accept()));
        $this->assertFalse($checker->canView(new Track()));
        $this->assertFalse($checker->canView($disabled));
        $this->assertFalse($checker->canEdit(new Track()->accept()));
    }

    public function testModeratorCanEditAndValidatedUserCanView(): void
    {
        $this->assertTrue($this->checker(new User('m@example.com'), ['ROLE_MODERATOR'])->canEdit(new Track()));
        $this->assertTrue($this->checker(new User('v@example.com'), ['ROLE_VALIDATED_USER'])->canView(new Track()));
    }

    /** @param list<string> $roles */
    private function checker(?User $user, array $roles = []): BlameableEntitySecurityChecker
    {
        $security = $this->createStub(Security::class);
        $security->method('getUser')->willReturn($user);
        $authorizationChecker = $this->createStub(AuthorizationCheckerInterface::class);
        $authorizationChecker->method('isGranted')->willReturnCallback(static fn (mixed $role): bool => in_array($role, $roles, true));

        return new BlameableEntitySecurityChecker($security, $authorizationChecker);
    }
}
