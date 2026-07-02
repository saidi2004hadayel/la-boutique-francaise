<?php

namespace App\Controller;

use App\Entity\Product;
use App\Entity\Review;
use App\Form\ReviewType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ReviewController extends AbstractController
{
    #[Route('/review/add/{id}', name: 'app_review_add')]
    public function add(Request $request, Product $product, EntityManagerInterface $entityManager): Response
    {
        // Check if user is logged in
        $user = $this->getUser();
        if (!$user) {
            $this->addFlash('warning', 'Vous devez être connecté pour laisser un avis.');
            return $this->redirectToRoute('app_product', ['slug' => $product->getSlug()]);
        }

        // Check if user already reviewed this product
        $existingReview = $entityManager->getRepository(Review::class)->findOneBy([
            'product' => $product,
            'user' => $user,
        ]);

        if ($existingReview) {
            $this->addFlash('warning', 'Vous avez déjà laissé un avis pour ce produit.');
            return $this->redirectToRoute('app_product', ['slug' => $product->getSlug()]);
        }

        $review = new Review();
        $review->setProduct($product);
        $review->setUser($user);

        $form = $this->createForm(ReviewType::class, $review);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($review);
            $entityManager->flush();

            $this->addFlash('success', 'Votre avis a été publié avec succès !');
            return $this->redirectToRoute('app_product', ['slug' => $product->getSlug()]);
        }

        return $this->render('review/index.html.twig', [
            'form' => $form->createView(),
            'product' => $product,
        ]);
    }

    #[Route('/review/delete/{id}', name: 'app_review_delete')]
    public function delete(Review $review, EntityManagerInterface $entityManager): Response
    {
        // Check if user owns this review
        if ($review->getUser() !== $this->getUser()) {
            $this->addFlash('error', 'Vous ne pouvez pas supprimer cet avis.');
            return $this->redirectToRoute('app_product', ['slug' => $review->getProduct()->getSlug()]);
        }

        $productSlug = $review->getProduct()->getSlug();
        $entityManager->remove($review);
        $entityManager->flush();

        $this->addFlash('success', 'Votre avis a été supprimé.');
        return $this->redirectToRoute('app_product', ['slug' => $productSlug]);
    }
}
