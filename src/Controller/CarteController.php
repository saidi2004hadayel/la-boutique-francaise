<?php

namespace App\Controller;

use App\Classe\Cart;
use App\Repository\ProductRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class CarteController extends AbstractController
{
    #[Route('/mon-panier/{motif}', name: 'app_carte', defaults: ['motif' => null])]
    public function index(Cart $cart, $motif): Response
    {
        if ($motif == "annulation") {
            $this->addFlash(
                'info',
                'Paiement annulé : Vous pouvez mettre à jour votre panier et votre commande'
            );
        }

        // Get cart data with coupon info
        $cartData = $cart->getCart();
        $totalWt = $cart->getTotalWt();
        $fullCartQuantity = $cart->fullQuantity();
        $coupon = $cart->getCoupon();
        $couponDiscount = $cart->getCouponDiscount();
        $totalWithDiscount = $cart->getTotalWithDiscount();

        return $this->render('carte/index.html.twig', [
            'cart' => $cartData,
            'totalWt' => $totalWt,
            'fullCartQuantity' => $fullCartQuantity,
            'coupon' => $coupon,
            'couponDiscount' => $couponDiscount,
            'totalWithDiscount' => $totalWithDiscount,
        ]);
    }

    #[Route('/cart/add/{id}', name: 'app_cart_add')]
    public function add($id, Cart $cart, ProductRepository $productRepository, Request $request): Response
    {
        $product = $productRepository->findOneBy(['id' => $id]);

        if (!$product) {
            $this->addFlash('error', 'Produit non trouvé.');
            return $this->redirect($request->headers->get('referer'));
        }

        try {
            // Check if product is in stock
            if (method_exists($product, 'getStock') && $product->getStock() <= 0) {
                $this->addFlash('error', 'Ce produit est en rupture de stock.');
                return $this->redirect($request->headers->get('referer'));
            }

            // Check if adding one more exceeds stock
            $cartItems = $cart->getCart();
            $currentQty = isset($cartItems[$product->getId()]) ? $cartItems[$product->getId()]['qty'] : 0;

            if (method_exists($product, 'getStock') && ($currentQty + 1) > $product->getStock()) {
                $this->addFlash('error', 'Stock insuffisant. Seulement ' . $product->getStock() . ' disponible(s).');
                return $this->redirect($request->headers->get('referer'));
            }

            $cart->add($product);
            $this->addFlash('success', 'Votre produit est correctement ajouté au panier');

        } catch (\Exception $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirect($request->headers->get('referer'));
    }

    #[Route('/cart/remove', name: 'app_cart_remove')]
    public function remove(Cart $cart): Response
    {
        $cart->remove();
        $this->addFlash('success', 'Votre panier a été vidé.');
        return $this->redirectToRoute('app_carte');
    }

    #[Route('/cart/decrease/{id}', name: 'app_cart_decrease')]
    public function decrease($id, Cart $cart): Response
    {
        $cart->decrease($id);
        $this->addFlash('success', 'Votre produit est correctement supprimé du panier');
        return $this->redirectToRoute('app_carte');
    }
}
