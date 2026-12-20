<?php

namespace App\Repository;

use App\Entity\Post;
use App\Entity\Topic;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class PostRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Post::class);
    }

    /**
     * Compte le nombre de réponses par topic en une seule requête.
     *
     * Évite le N+1 lorsque la vue liste plusieurs topics (ex. page de
     * section du forum) : chaque Topic peut alors recevoir son compteur
     * via setPostCount().
     *
     * @param Topic[] $topics
     *
     * @return array<int, int> tableau indexé par ID de topic => nombre de posts
     */
    public function countPostsByTopics(array $topics): array
    {
        if ($topics === []) {
            return [];
        }

        // selectPartial() n'existe pas dans Doctrine ORM : on sélectionne
        // directement l'identifiant du topic via IDENTITY() pour indexer
        // le tableau résultat sans hydrater d'entité (pas de N+1).
        $rows = $this->createQueryBuilder('p')
            ->select('COUNT(p.id) AS total')
            ->addSelect('IDENTITY(p.topic) AS topicId')
            ->where('p.topic IN (:topics)')
            ->setParameter('topics', $topics)
            ->groupBy('p.topic')
            ->getQuery()
            ->getResult();

        $counts = [];
        foreach ($rows as $row) {
            $counts[(int) $row['topicId']] = (int) $row['total'];
        }

        return $counts;
    }
}