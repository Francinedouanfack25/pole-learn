<?php

namespace App\Repository;

use App\Entity\Comment;
use App\Entity\Course;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use App\Entity\User;

/**
 * @extends ServiceEntityRepository<Comment>
 */
class CommentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Comment::class);
    }

    //    /**
    //     * @return Comment[] Returns an array of Comment objects
    //     */
    public function getRatingStats(Course $course): array
    {
        // Calcule uniquement les notes des commentaires visibles.
        $result = $this->createQueryBuilder('c')
            ->select('AVG(c.rating) AS average', 'COUNT(c.id) AS total')
            ->andWhere('c.course = :course')
            ->andWhere('c.isPublished = :published')
            ->setParameter('course', $course)
            ->setParameter('published', true)
            ->getQuery()
            ->getSingleResult();

        return [
            'average' => $result['average'] !== null
                ? (float) $result['average']
                : null,
            'total' => (int) $result['total'],
        ];
    }
    public function findForModeration(): array
    {
        return $this->createQueryBuilder('c')
            ->leftJoin('c.user', 'u')
            ->addSelect('u')
            ->leftJoin('c.course', 'formation')
            ->addSelect('formation')
            ->orderBy('c.createdAt', 'DESC')
            ->addOrderBy('c.id', 'DESC')
            ->getQuery()
            ->getResult();
    }
    public function findHiddenForUser(User $user): array
    {
        return $this->createQueryBuilder('c')
            ->leftJoin('c.course', 'formation')
            ->addSelect('formation')
            ->andWhere('c.user = :user')
            ->andWhere('c.isPublished = :published')
            ->setParameter('user', $user)
            ->setParameter('published', false)
            ->orderBy('c.createdAt', 'DESC')
            ->addOrderBy('c.id', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
