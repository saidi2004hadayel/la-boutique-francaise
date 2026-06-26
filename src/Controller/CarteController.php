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
    #[Route('/mon-panier/{motif}', name: 'app_carte',defaults: ['motif'=>null])]
    public function index(Cart $cart,$motif): Response
    {
        if ($motif =="annulation") {
$this->addFlash(
    'info',
    'Paiement annulè : Vous pouvez mettre a jour votre panier et voter commande '
);
        }
        return $this->render('carte/index.html.twig',[
            'cart' => $cart->getCart(),
            'totalWt' => $cart->getTotalWt(),
        ]);
    }
    #[Route('/cart/add/{id}}', name: 'app_cart_add')]
    public function add($id,Cart $cart,ProductRepository $productRepository,Request $request): Response
    {
        #hdi kant mn t" instructor bsh mknch hna
       # $product = $productRepository->findOneById($id);
        $product = $productRepository->findOneBy(['id' => $id]);
         $cart -> add($product);


         $this->addFlash(
           type: 'success',
           message: 'Votre produit est crrrectement ajoutee au panier'
         );
     return $this->redirect($request->headers->get('referer'));
    }
    #[Route('/cart/remove', name: 'app_cart_remove')]
    public function remove(Cart $cart): Response
    {
        #hdi kant mn t" instructor bsh mknch hna
        # $product = $productRepository->findOneById($id);

        $cart -> remove();


        return $this->redirectToRoute('app_home');
    }

    #[Route('/cart/decrease/{id}}', name: 'app_cart_decrease')]
    public function decrease($id,Cart $cart): Response
    {
        #hdi kant mn t" instructor bsh mknch hna
        # $product = $productRepository->findOneById($id);
        $cart -> decrease($id);


        $this->addFlash(
            type: 'success',
            message: 'Votre produit est crrrectement supprimee de panier'
        );
        return $this->redirectToRoute('app_carte');

    }
}
