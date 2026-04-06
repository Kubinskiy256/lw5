<?php

namespace App\Repository;

use App\Entity\Memo;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class MemoRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Memo::class);
    }

    /**
     * Получение списка с фильтрацией и сортировкой
     */
    public function findAllWithFilters(?string $keyword, ?string $sortBy, string $direction): array
    {
        $queryBuilder = $this->createQueryBuilder('m');

        // Поиск по заголовку и тексту
        if (!empty($keyword)) {
            $queryBuilder->andWhere('m.headline LIKE :keyword OR m.body LIKE :keyword')
                         ->setParameter('keyword', '%' . $keyword . '%');
        }

        // Сортировка (разрешённые поля)
        $validFields = ['createdOn', 'headline', 'id'];
        if (in_array($sortBy, $validFields)) {
            $orderDirection = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';
            $queryBuilder->orderBy("m.$sortBy", $orderDirection);
        } else {
            $queryBuilder->orderBy('m.createdOn', 'DESC');
        }

        return $queryBuilder->getQuery()->getResult();
    }
}