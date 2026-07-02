<?php

namespace App\Controller\Account;

use App\Repository\OrderRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/compte', name: 'app_account')]
    public function index(OrderRepository $orderRepository): Response
    {
        // Show ALL orders (no state filter), newest first
        $orders = $orderRepository->findBy(
            ['user' => $this->getUser()],
            ['id' => 'DESC'] // Newest first
        );

        return $this->render('account/index.html.twig', [
            'orders' => $orders
        ]);
    }
}
