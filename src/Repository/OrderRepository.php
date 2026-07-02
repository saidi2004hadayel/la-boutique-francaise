<?php

namespace App\Repository;

use App\Entity\Order;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Order>
 */
class OrderRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Order::class);
    }

    /**
     * Get orders with their totals calculated (for admin display)
     */
    public function findOrdersWithCalculatedTotals()
    {
        $qb = $this->createQueryBuilder('o')
            ->leftJoin('o.user', 'u')
            ->addSelect('u')
            ->orderBy('o.createdAt', 'DESC');

        return $qb->getQuery()->getResult();
    }

    /**
     * Get order with all details for admin
     */
    public function findOrderWithDetails($id)
    {
        return $this->createQueryBuilder('o')
            ->leftJoin('o.user', 'u')
            ->leftJoin('o.orderDetails', 'od')
            ->addSelect('u')
            ->addSelect('od')
            ->where('o.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Get orders by user
     */
    public function findByUser($user)
    {
        return $this->createQueryBuilder('o')
            ->where('o.user = :user')
            ->setParameter('user', $user)
            ->orderBy('o.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Get orders by state
     */
    public function findByState($state)
    {
        return $this->createQueryBuilder('o')
            ->where('o.state = :state')
            ->setParameter('state', $state)
            ->orderBy('o.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Get total sales
     */
    public function getTotalSales()
    {
        $result = $this->createQueryBuilder('o')
            ->select('SUM(o.total) as total')
            ->where('o.state = 2 OR o.state = 3 OR o.state = 4')
            ->getQuery()
            ->getSingleScalarResult();

        return $result ?: 0;
    }

    /**
     * Get order count by state
     */
    public function getOrderCountByState()
    {
        return $this->createQueryBuilder('o')
            ->select('o.state, COUNT(o.id) as count')
            ->groupBy('o.state')
            ->getQuery()
            ->getResult();
    }
}
