<?php

namespace App\Repository;

use App\Entity\SujetsForum;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<SujetsForum>
 */
class SujetsForumRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SujetsForum::class);
    }

    /**
     * Recherche, filtre et tri des sujets.
     *
     * @param string|null $search   Recherche dans titre, créé par, catégorie
     * @param string|null $categorie Filtrer par catégorie (exact)
     * @param string      $sort     Champ de tri: titre, date_creation, nb_messages
     * @param string      $order    Ordre: asc ou desc
     * @return SujetsForum[]
     */
    public function searchFilterSort(?string $search, ?string $categorie, string $sort = 'date_creation', string $order = 'desc'): array
    {
        $qb = $this->createQueryBuilder('s')
            ->leftJoin('s.messagesForum', 'm')
            ->addSelect('m')
            ->addSelect('s')
            ->groupBy('s.id');

        if ($search !== null && trim($search) !== '') {
            $term = '%' . trim($search) . '%';
            $qb->andWhere('s.titre LIKE :search OR s.cree_par LIKE :search OR s.categorie LIKE :search')
                ->setParameter('search', $term);
        }
        if ($categorie !== null && $categorie !== '') {
            $qb->andWhere('s.categorie = :categorie')
                ->setParameter('categorie', $categorie);
        }

        $allowedSort = ['titre', 'date_creation', 'cree_par', 'categorie'];
        if ($sort === 'nb_messages') {
            $qb->addOrderBy('COUNT(m.id)', strtoupper($order) === 'ASC' ? 'ASC' : 'DESC');
        } elseif (\in_array($sort, $allowedSort, true)) {
            $qb->addOrderBy('s.' . $sort, strtoupper($order) === 'ASC' ? 'ASC' : 'DESC');
        } else {
            $qb->addOrderBy('s.date_creation', 'DESC');
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Statistiques par catégorie pour la prédiction IA (moyenne de messages par sujet).
     *
     * @return array<string, array{categorie: string, avg_messages: float, total: int}>
     */
    public function getStatsByCategory(): array
    {
        $conn = $this->getEntityManager()->getConnection();
        $sql = '
            SELECT s.categorie, COUNT(m.id) as nb_msg, COUNT(DISTINCT s.id) as nb_sujets
            FROM sujets_forum s
            LEFT JOIN messages_forum m ON m.sujets_forum_id = s.id
            WHERE s.categorie IS NOT NULL AND s.categorie != ""
            GROUP BY s.categorie
        ';
        $rows = $conn->executeQuery($sql)->fetchAllAssociative();

        $stats = [];
        foreach ($rows as $r) {
            $nbSujets = max(1, (int) $r['nb_sujets']);
            $nbMsg = (int) $r['nb_msg'];
            $stats[$r['categorie']] = [
                'categorie' => $r['categorie'],
                'avg_messages' => $nbMsg / $nbSujets,
                'total' => $nbMsg,
            ];
        }

        return $stats;
    }

    /**
     * Liste des catégories distinctes.
     * @return string[]
     */
    public function getDistinctCategories(): array
    {
        $result = $this->createQueryBuilder('s')
            ->select('DISTINCT s.categorie')
            ->orderBy('s.categorie', 'ASC')
            ->getQuery()
            ->getSingleColumnResult();
        return array_values(array_filter($result));
    }
}
