<?php

namespace App\Controller;

use App\Form\SearchType;
use App\Repository\CategoryRepository;
use App\Repository\ProductRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class SearchController extends AbstractController
{
    #[Route('/search', name: 'app_search')]
    public function index(
        Request $request,
        ProductRepository $productRepository,
        CategoryRepository $categoryRepository
    ): Response {
        // Get parameters
        $query = $request->query->get('query');
        $category = $request->query->get('category');
        $sort = $request->query->get('sort', 'newest');

        // Search products
        $products = $productRepository->searchProducts($query, $category, $sort);

        // Get category filters with counts
        $categories = $productRepository->getCategoryFilters();

        // Get all categories for the menu
        $allCategories = $categoryRepository->findAll();

        return $this->render('search/index.html.twig', [
            'products' => $products,
            'query' => $query,
            'category' => $category,
            'sort' => $sort,
            'categories' => $categories,
            'allCategories' => $allCategories,
        ]);
    }

    #[Route('/search/suggest', name: 'app_search_suggest')]
    public function suggest(Request $request, ProductRepository $productRepository): Response
    {
        $query = $request->query->get('q');

        if (!$query || strlen($query) < 2) {
            return $this->json([]);
        }

        $products = $productRepository->createQueryBuilder('p')
            ->where('p.name LIKE :query')
            ->setParameter('query', '%' . $query . '%')
            ->setMaxResults(5)
            ->getQuery()
            ->getResult();

        $suggestions = [];
        foreach ($products as $product) {
            $suggestions[] = [
                'name' => $product->getName(),
                'slug' => $product->getSlug(),
                'price' => $product->getPriceWt(),
                'illustration' => $product->getIllustration(),
            ];
        }

        return $this->json($suggestions);
    }
}
