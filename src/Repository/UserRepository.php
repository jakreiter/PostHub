<?php

namespace App\Repository;

use SortDirection;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

/**
 * @method User|null find($id, $lockMode = null, $lockVersion = null)
 * @method User|null findOneBy(array $criteria, array $orderBy = null)
 * @method User[]    findAll()
 * @method User[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class UserRepository extends ServiceEntityRepository implements UserProviderInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    public function refreshUser(UserInterface $user): UserInterface
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException(sprintf('Instances of "%s" are not supported.', $user::class));
        }

        $refreshedUser = $this->find($user->getId(), LockMode::NONE);
        if (!$refreshedUser instanceof User) {
            throw new UserNotFoundException(sprintf('User with id "%s" was not found.', $user->getId()));
        }

        return $refreshedUser;
    }

    public function supportsClass(string $class): bool
    {
        return $class === User::class || is_subclass_of($class, User::class);
    }

    public function loadUserByIdentifier(string $identifier): UserInterface
    {
        $user = $this->findOneBy(['email' => $identifier]);
        if (!$user instanceof User) {
            throw new UserNotFoundException(sprintf('User "%s" was not found.', $identifier));
        }

        return $user;
    }


    public function findByFragment($fragment)
    {
        $results1 = $this->createQueryBuilder('o')
            ->andWhere('o.email LIKE :fragment OR o.lastName LIKE :fragment')
            ->setParameter('fragment', $fragment.'%')
            ->orderBy('o.email', SortDirection::Ascending)
            ->setMaxResults(5)
            ->getQuery()
            ->getResult()
        ;
        $results2 = $this->createQueryBuilder('o')
            ->andWhere('o.firstName LIKE :fragment OR o.email LIKE :fragment OR o.lastName LIKE :fragment')
            ->setParameter('fragment', '%'.$fragment.'%')
            ->orderBy('o.email', SortDirection::Ascending)
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
        foreach ($results1 as $one) {
            /**
             * @var User $one
             */
            $ids1[$one->getId()] = $one->getId();
        }
        $mergedResults = $results1;
        foreach ($results2 as $one) {
            if (!isset($ids1[$one->getId()])) $mergedResults[]=$one;
        }
        return $mergedResults;
    }

    // /**
    //  * @return User[] Returns an array of User objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('u')
            ->andWhere('u.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('u.id', SortDirection::Ascending)
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?User
    {
        return $this->createQueryBuilder('u')
            ->andWhere('u.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */
}
