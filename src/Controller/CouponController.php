<?php

namespace App\Controller;

use App\Classe\Cart;
use App\Entity\Coupon;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class CouponController extends AbstractController
{
    #[Route('/coupon/apply', name: 'app_coupon_apply', methods: ['POST'])]
    public function applyCoupon(Request $request, EntityManagerInterface $entityManager, Cart $cart): Response
    {
        $code = $request->request->get('coupon_code');

        if (!$code) {
            $this->addFlash('danger', 'Veuillez entrer un code promo');
            return $this->redirectToRoute('app_cart');
        }

        // Find the coupon
        $coupon = $entityManager->getRepository(Coupon::class)->findValidCoupon($code);

        if (!$coupon) {
            $this->addFlash('danger', 'Code promo invalide ou expiré');
            return $this->redirectToRoute('app_cart');
        }

        // Check if coupon has max uses limit
        if ($coupon->getMaxUses() && $coupon->getUsedCount() >= $coupon->getMaxUses()) {
            $this->addFlash('danger', 'Ce code promo a atteint sa limite d\'utilisations');
            return $this->redirectToRoute('app_carte');
        }

        // Check minimum purchase
        $cartTotal = $cart->getTotalWt();
        if ($coupon->getMinPurchase() && $cartTotal < $coupon->getMinPurchase()) {
            $this->addFlash('danger', sprintf('Ce code promo nécessite un achat minimum de %s €', $coupon->getMinPurchase()));
            return $this->redirectToRoute('app_carte');
        }

        // Apply coupon
        $cart->applyCoupon($coupon->getId());

        $this->addFlash('success', 'Code promo appliqué avec succès !');
        return $this->redirectToRoute('app_carte');
    }

    #[Route('/coupon/remove', name: 'app_coupon_remove')]
    public function removeCoupon(Cart $cart): Response
    {
        $cart->removeCoupon();
        $this->addFlash('success', 'Code promo retiré');
        return $this->redirectToRoute('app_carte');
    }
}
