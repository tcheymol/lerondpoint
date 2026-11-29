<?php

namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bridge\Doctrine\Security\User\UserLoaderInterface;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/** @extends ServiceEntityRepository<User> */
class UserRepository extends ServiceEntityRepository implements PasswordUpgraderInterface, UserLoaderInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    /**
     * Used to upgrade (rehash) the user's password automatically over time.
     */
    #[\Override]
    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException(sprintf('Instances of "%s" are not supported.', $user::class));
        }

        $user->setPassword($newHashedPassword);
        $this->getEntityManager()->persist($user);
        $this->getEntityManager()->flush();
    }

    /** @return User[] */
    public function findModerators(): array
    {
        /** @var User[] $moderators */
        $moderators = $this->createQueryBuilder('u')
            ->andWhere('u.roles LIKE :roleModerator OR u.roles LIKE :roleAdmin')
            ->setParameter('roleModerator', '%ROLE_MODERATOR%')
            ->setParameter('roleAdmin', '%ROLE_ADMIN%')
            ->orderBy('u.username', 'ASC')
            ->getQuery()
            ->getResult();

        return $moderators;
    }

    public function loadUserByIdentifier(string $identifier): ?UserInterface
    {
        /** @var ?User $user */
        $user = $this->createQueryBuilder('u')
            ->andWhere('u.username = :query OR u.email = :query')
            ->setParameter('query', $identifier)
            ->getQuery()
            ->getOneOrNullResult();

        return $user;
    }
}
