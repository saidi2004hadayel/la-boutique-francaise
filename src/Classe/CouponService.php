<?php

namespace App\Classe;

use App\Entity\Coupon;
use Doctrine\ORM\EntityManagerInterface;

class CouponService
{
    private $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }

    public function validateCoupon(string $code, float $subtotal): ?Coupon
    {
        $coupon = $this->entityManager->getRepository(Coupon::class)
            ->findOneBy(['code' => strtoupper($code)]);

        if (!$coupon) {
            return null;
        }

        if (!$coupon->isValid()) {
            return null;
        }

        if ($coupon->getMinPurchase() && $subtotal < $coupon->getMinPurchase()) {
            return null;
        }

        return $coupon;
    }

    public function applyCoupon(Coupon $coupon, float $subtotal): float
    {
        $discount = $coupon->calculateDiscount($subtotal);
        return max(0, $subtotal - $discount);
    }

    public function useCoupon(Coupon $coupon): void
    {
        $coupon->setUsedCount($coupon->getUsedCount() + 1);
        $this->entityManager->flush();
    }
}
