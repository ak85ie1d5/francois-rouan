<?php

namespace App\Controller\Admin\Filter;

use App\Entity\OeuvreStockage;
use App\Form\Type\LocationFilterType;
use Doctrine\ORM\QueryBuilder;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Filter\FilterInterface;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\FieldDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\FilterDataDto;
use EasyCorp\Bundle\EasyAdminBundle\Filter\FilterTrait;

class LocationFilter implements FilterInterface
{
    use FilterTrait;

    public static function new(string $propertyName, $label = null): self
    {
        return (new self())
            ->setFilterFqcn(__CLASS__)
            ->setProperty($propertyName)
            ->setLabel($label)
            ->setFormType(LocationFilterType::class);
    }

    public function apply(QueryBuilder $queryBuilder, FilterDataDto $filterDataDto, ?FieldDto $fieldDto, EntityDto $entityDto): void
    {
        $values = $filterDataDto->getValue();

        if ($values !== null) {
            $queryBuilder->leftJoin($filterDataDto->getEntityAlias() . '.oeuvreStockages', 'os');

            // Only keep the most recent location of each artwork: no other location may be later.
            // Must stay consistent with Oeuvre::getLastOeuvreStockage().
            $date = '(%1$s.FirstYear * 10000 + COALESCE(%1$s.FirstMonth, 0) * 100 + COALESCE(%1$s.FirstDay, 0))';
            $currentDate = sprintf($date, 'os');
            $laterDate = sprintf($date, 'os_later');

            $queryBuilder->andWhere(sprintf(
                'NOT EXISTS (
                    SELECT os_later.id
                    FROM %s os_later
                    WHERE os_later.oeuvre = os.oeuvre
                    AND (%s > %s OR (%s = %s AND os_later.id > os.id))
                )',
                OeuvreStockage::class,
                $laterDate,
                $currentDate,
                $laterDate,
                $currentDate
            ));

            if ($values->getType() !== null) {
                $queryBuilder
                    ->andWhere('os.type = :type')
                    ->setParameter('type', $values->getType());
            }

            if ($values->getPrecisions() !== null) {
                $queryBuilder
                    ->andWhere('os.precisions = :precisions')
                    ->setParameter('precisions', $values->getPrecisions());
            }

            if ($values->getLieu() !== null) {
                $queryBuilder
                    ->andWhere('os.lieu = :lieu')
                    ->setParameter('lieu', $values->getLieu());
            }

            if ($values->getInternalLocation() !== null) {
                $queryBuilder
                    ->andWhere('os.internalLocation = :internalLocation')
                    ->setParameter('internalLocation', $values->getInternalLocation());
            }

            if ($values->getDescription() !== null) {
                $queryBuilder
                    ->andWhere('os.description LIKE :description')
                    ->setParameter('description', '%' . $values->getDescription() . '%');
            }
        }
    }
}
