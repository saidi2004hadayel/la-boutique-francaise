<?php

namespace App\Controller\Account;

use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class WishListController extends AbstractController
{
    #[Route('/compte/liste-de-souhait', name: 'app_account_wishlist')]
    public function index(): Response
    {
        return $this->render('account/wishlist/index.html.twig');
    }

    #[Route('/compte/liste-de-souhait/add/{id}', name: 'app_account_wishlist_add')]
    public function add(ProductRepository $productRepository,EntityManagerInterface $entityManager ,Request $request,$id): Response
    {
        //recuprer de l'objet du produit souhaite
        $product = $productRepository->find($id);
        //si user connecter(but already checked because compte est dans security.yaml for user role ) et produit existe ajouter le produit a wishlist
        if ($product) {
            $this->getUser()->addWishliste($product);

            //sauvgarder en bd
            $entityManager->flush();


        }
        $this->addFlash(
            type: 'success',
            message: 'Votre produit est correctement ajoutee a votre wishlist'
        );
        return $this->redirect($request->headers->get('referer'));

    }

    #[Route('/compte/liste-de-souhait/remove/{id}', name: 'app_account_wishlist_remove')]
    public function remove(ProductRepository $productRepository, EntityManagerInterface $entityManager,Request $request,$id): Response
    {
        //recuprer de l'objet du produit souhaite
        $product = $productRepository->find($id);
        //si user connecter(but already checked because compte est dans security.yaml for user role ) et produit existe ajouter le produit a wishlist
        if ($product) {
            $this->addFlash('success', 'produit correctement supprimé');
            $this->getUser()->removeWishliste($product);

            //sauvgarder en bd
            $entityManager->flush();


        }else{
            $this->addFlash('warning', 'produit non supprimer car introuvable');
        }
        return $this->redirect($request->headers->get('referer'));


    }
}
