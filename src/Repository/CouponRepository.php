<?php

namespace App\Repository;

use App\Entity\Coupon;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class CouponRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Coupon::class);
    }

    public function findValidCoupon(string $code): ?Coupon
    {
        $now = new \DateTime();

        return $this->createQueryBuilder('c')
            ->where('c.code = :code')
            ->andWhere('c.isActive = :active')
            ->andWhere('c.expirationDate IS NULL OR c.expirationDate > :now')
            ->setParameter('code', $code)
            ->setParameter('active', true)
            ->setParameter('now', $now)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function incrementUsedCount(Coupon $coupon): void
    {
        $coupon->setUsedCount($coupon->getUsedCount() + 1);
        $this->getEntityManager()->flush();
    }
}
