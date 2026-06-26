<?php

namespace App\Controller;

use App\Entity\Product;
use App\Repository\ProductRepository;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ProductController extends AbstractController
{



    #see what i comented here is the previous function working with injection of repositories
    #public function index($slug,ProductRepository $productRepository): Response
    #[Route('/produit/{slug}', name: 'app_product')]

    #hdi mslètch tni public function index(#[MapEntity(slug:'slug')] Product $product): Response
    #public function index(#[MapEntity(mapping: ['slug' => 'slug'])] Product $product): Response
    public function index($slug,ProductRepository $productRepository): Response
    {
        $product = $productRepository->findOneBySlug($slug);
        if(!$product){
            return $this->redirectToRoute('app_home');
        }

        return $this->render('product/index.html.twig', [
            'product' => $product,

        ]);
    }
}
