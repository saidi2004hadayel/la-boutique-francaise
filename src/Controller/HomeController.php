<?php

namespace App\Controller;

use App\Classe\Mail;
use App\Repository\HeaderRepository;
use App\Repository\ProductRepository;
use App\Repository\ReviewRepository;
use Mailjet\Client;
use Mailjet\Resources;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(
        HeaderRepository $headerRepository,
        ProductRepository $productRepository,
        ReviewRepository $reviewRepository  // ← ADD THIS
    ): Response {
        return $this->render('home/index.html.twig', [
            'headers' => $headerRepository->findAll(),
            'productsInHomePage' => $productRepository->findBy(['isHomePage' => true]),
            'recentReviews' => $reviewRepository->findBy([], ['createdAt' => 'DESC'], 6),  // ← ADD THIS
        ]);
    }
}
