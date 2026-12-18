<?php

namespace App\Repository;

use App\Entity\Oeuvre;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Oeuvre>
 *
 * @method Oeuvre|null find($id, $lockMode = null, $lockVersion = null)
 * @method Oeuvre|null findOneBy(array $criteria, array $orderBy = null)
 * @method Oeuvre[]    findAll()
 * @method Oeuvre[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class OeuvreRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Oeuvre::class);
    }

    public function countTotalArtworks()
    {
        $conn = $this->getEntityManager()->getConnection();

        $sql = "
            SELECT COUNT(*) AS `sum`
            FROM `oeuvre`;
";

        return $conn->executeQuery($sql)->fetchOne();
    }

    public function countArtworksByCategory()
    {
        $conn = $this->getEntityManager()->getConnection();

        $sql = "
            SELECT
            IFNULL(parent_ac.`name`, ac.`name`) AS `category_name`,
            COUNT(DISTINCT o.`id`) AS `artwork_count`
            FROM `oeuvre` AS `o`
                JOIN `artwork_category` AS `ac`
                    ON `o`.`artwork_category_id` = `ac`.`id`
                LEFT JOIN `artwork_category` AS `parent_ac`
                    ON `ac`.`parent_id` = `parent_ac`.`id`
            GROUP BY `category_name`
            ORDER BY `category_name`;
        ";

        return $conn->executeQuery($sql)->fetchAllAssociative();
    }

    public function countArtworksByYear()
    {
        $conn = $this->getEntityManager()->getConnection();

        $sql = "
            SELECT
                `o`.`first_year`,
                COUNT(`o`.`first_year`) AS `sum`
            FROM `oeuvre` AS `o`
            GROUP BY `o`.`first_year`
            ORDER BY `o`.`first_year` DESC;
        ";

        return $conn->executeQuery($sql)->fetchAllAssociative();
    }

    public function getLastInventoryNumber()
    {
        $conn = $this->getEntityManager()->getConnection();

        $sql = "
            SELECT 
                MAX(CAST(REGEXP_REPLACE(num_inventaire, '[^0-9] ', '') AS UNSIGNED)) AS max_num_inventaire
            FROM `oeuvre`
            WHERE num_inventaire NOT LIKE 'PH%';
        ";

        return $conn->executeQuery($sql)->fetchOne();
    }

    /**
     * Return the most recent location of each artwork, based on its date, then on its id.
     * Must stay consistent with Oeuvre::getLastOeuvreStockage().
     */
    public function getMultipleLastLocalisation(array $ids): array
    {
        $conn = $this->getEntityManager()->getConnection();

        $sql = "
            SELECT
                `o`.`id`,
                `l`.`nom` AS `external_location_name`,
                (
                    SELECT GROUP_CONCAT(
                                   CONCAT(`anc`.`room_code`, ': ', `anc`.`room_label`)
                                       ORDER BY `anc`.`lft` ASC
                        SEPARATOR ' > '
                           )
                    FROM `internal_location` AS `anc`
                    WHERE `anc`.`lft`     <= `il`.`lft`
                      AND `anc`.`rgt`     >= `il`.`rgt`
                      AND `anc`.`root_id`  = `il`.`root_id`
                ) AS `internal_location_label`
            FROM `oeuvre` AS `o`
                     JOIN `oeuvre_stockage` AS `os`
                          ON `os`.`oeuvre_id` = `o`.`id`
                          AND `os`.`id` = (
                              SELECT `os2`.`id`
                              FROM `oeuvre_stockage` AS `os2`
                              WHERE `os2`.`oeuvre_id` = `o`.`id`
                              ORDER BY
                                  `os2`.`first_year` DESC,
                                  COALESCE(`os2`.`first_month`, 0) DESC,
                                  COALESCE(`os2`.`first_day`, 0) DESC,
                                  `os2`.`id` DESC
                              LIMIT 1
                          )
                     LEFT JOIN `lieu` AS `l`
                               ON `os`.`lieu_id` = `l`.`id`
                     LEFT JOIN `internal_location` AS `il`
                               ON `os`.`internal_location_id` = `il`.`id`
            WHERE `o`.`id` IN (:ids);
        ";

        $results = $conn->executeQuery($sql, ['ids' => $ids], ['ids' => ArrayParameterType::INTEGER])->fetchAllAssociative();

        return array_reduce($results, function ($carry, $row) {
            $id = $row['id'];
            unset($row['id']);
            $carry[$id] = $row;
            return $carry;
        }, []);
    }

//    /**
//     * @return Oeuvre[] Returns an array of Oeuvre objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('o')
//            ->andWhere('o.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('o.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Oeuvre
//    {
//        return $this->createQueryBuilder('o')
//            ->andWhere('o.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
