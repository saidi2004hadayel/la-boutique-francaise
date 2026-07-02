<?php

namespace App\Controller\Admin;

use App\Repository\ProductRepository;
use App\Repository\CategoryRepository;
use App\Repository\OrderRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class StockDashboardController extends AbstractController
{
    #[Route('/admin/stock/dashboard', name: 'admin_stock_dashboard')]
    public function index(
        ProductRepository $productRepository,
        CategoryRepository $categoryRepository,
        OrderRepository $orderRepository
    ): Response {
        // Get all products
        $allProducts = $productRepository->findAll();

        // Initialize statistics
        $totalProducts = count($allProducts);
        $outOfStock = 0;
        $lowStock = 0;
        $inStock = 0;
        $totalStockValue = 0;
        $totalStockQuantity = 0;

        // Arrays for products
        $lowStockProducts = [];
        $outOfStockProducts = [];
        $inStockProducts = [];

        // Category stats
        $categoryStats = [];

        foreach ($allProducts as $product) {
            $stock = $product->getStock();

            // Stock status
            if ($stock === null || $stock <= 0) {
                $outOfStock++;
                $outOfStockProducts[] = $product;
            } elseif ($stock <= 5) {
                $lowStock++;
                $lowStockProducts[] = $product;
            } else {
                $inStock++;
                $inStockProducts[] = $product;
            }

            // Total stock value and quantity
            $totalStockQuantity += ($stock ?? 0);
            $totalStockValue += (($product->getPriceWt() ?? 0) * ($stock ?? 0));

            // Category stats
            $category = $product->getCategory();
            if ($category) {
                $categoryName = $category->getName();
                if (!isset($categoryStats[$categoryName])) {
                    $categoryStats[$categoryName] = [
                        'total' => 0,
                        'inStock' => 0,
                        'lowStock' => 0,
                        'outOfStock' => 0,
                        'stock' => 0,
                        'value' => 0
                    ];
                }
                $categoryStats[$categoryName]['total']++;
                $categoryStats[$categoryName]['stock'] += ($stock ?? 0);
                $categoryStats[$categoryName]['value'] += (($product->getPriceWt() ?? 0) * ($stock ?? 0));

                if ($stock === null || $stock <= 0) {
                    $categoryStats[$categoryName]['outOfStock']++;
                } elseif ($stock <= 5) {
                    $categoryStats[$categoryName]['lowStock']++;
                } else {
                    $categoryStats[$categoryName]['inStock']++;
                }
            }
        }

        // Get recent orders for turnover
        $recentOrders = $orderRepository->findBy(
            ['state' => [2, 3, 4]],
            ['createdAt' => 'DESC'],
            30
        );

        $totalSold = 0;
        foreach ($recentOrders as $order) {
            foreach ($order->getOrderDetails() as $detail) {
                $totalSold += $detail->getProductQuantity();
            }
        }

        // Prepare chart data - MAKE SURE DATA EXISTS
        $chartData = [
            'stockStatus' => [
                'labels' => ['✅ En Stock', '⚠️ Stock Limité', '❌ Rupture'],
                'data' => [$inStock, $lowStock, $outOfStock],
                'colors' => ['#28a745', '#ffc107', '#dc3545']
            ],
            'categoryStock' => [
                'labels' => array_keys($categoryStats),
                'data' => array_values(array_column($categoryStats, 'stock')),
                'colors' => ['#3498db', '#2ecc71', '#e74c3c', '#f39c12', '#9b59b6', '#1abc9c', '#e67e22']
            ],
            'categoryValue' => [
                'labels' => array_keys($categoryStats),
                'data' => array_values(array_column($categoryStats, 'value')),
                'colors' => ['#3498db', '#2ecc71', '#e74c3c', '#f39c12', '#9b59b6', '#1abc9c', '#e67e22']
            ]
        ];

        return $this->render('admin/stock_dashboard/index.html.twig', [
            'totalProducts' => $totalProducts,
            'outOfStock' => $outOfStock,
            'lowStock' => $lowStock,
            'inStock' => $inStock,
            'totalStockValue' => $totalStockValue,
            'totalStockQuantity' => $totalStockQuantity,
            'totalSold' => $totalSold,
            'categoryStats' => $categoryStats,
            'lowStockProducts' => $lowStockProducts,
            'outOfStockProducts' => $outOfStockProducts,
            'inStockProducts' => $inStockProducts,
            'chartData' => $chartData,
        ]);
    }


    // In StockDashboardController
    #[Route('/admin/stock/dashboard/refresh', name: 'admin_stock_refresh')]
    public function refresh(ProductRepository $productRepository): Response
    {
        // You could add logic to update stock from a CSV or external system
        $this->addFlash('success', 'Stock mis à jour !');
        return $this->redirectToRoute('admin_stock_dashboard');
    }
    #[Route('/admin/stock/dashboard/export', name: 'admin_stock_export')]
    public function export(ProductRepository $productRepository): Response
    {
        $products = $productRepository->findAll();

        $csv = "Nom,Catégorie,Stock,Prix,Valeur\n";
        foreach ($products as $product) {
            $csv .= sprintf(
                "%s,%s,%d,%.2f,%.2f\n",
                $product->getName(),
                $product->getCategory() ? $product->getCategory()->getName() : 'Sans catégorie',
                $product->getStock(),
                $product->getPrice(),
                $product->getStock() * $product->getPrice()
            );
        }

        return new Response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="stock_report.csv"'
        ]);
    }
}
