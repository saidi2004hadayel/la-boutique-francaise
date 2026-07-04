<?php

namespace App\Service;

use App\Entity\User;
use App\Entity\Order;
use App\Repository\UserRepository;
use App\Repository\OrderRepository;
use Doctrine\ORM\EntityManagerInterface;

class CustomerSegmentationService
{
    private UserRepository $userRepository;
    private OrderRepository $orderRepository;
    private EntityManagerInterface $entityManager;

    public function __construct(
        UserRepository $userRepository,
        OrderRepository $orderRepository,
        EntityManagerInterface $entityManager
    ) {
        $this->userRepository = $userRepository;
        $this->orderRepository = $orderRepository;
        $this->entityManager = $entityManager;
    }

    /**
     * Get all customer segments
     */
    public function getSegments(): array
    {
        return [
            'vip' => $this->getVIPCustomers(),
            'regular' => $this->getRegularCustomers(),
            'new' => $this->getNewCustomers(),
            'inactive' => $this->getInactiveCustomers(),
            'highValue' => $this->getHighValueCustomers(),
            'atRisk' => $this->getAtRiskCustomers(),
        ];
    }

    /**
     * VIP Customers: Total spent > 500€
     */
    public function getVIPCustomers(): array
    {
        $users = $this->userRepository->findAll();
        $vip = [];

        foreach ($users as $user) {
            $totalSpent = $this->getUserTotalSpent($user);
            if ($totalSpent > 500) {
                $vip[] = [
                    'user' => $user,
                    'totalSpent' => $totalSpent,
                    'orderCount' => count($user->getOrders()),
                    'averageOrder' => $this->getUserAverageOrder($user),
                ];
            }
        }

        usort($vip, function($a, $b) {
            return $b['totalSpent'] <=> $a['totalSpent'];
        });

        return $vip;
    }

    /**
     * Regular Customers: Made at least 3 orders in last 3 months
     */
    public function getRegularCustomers(): array
    {
        $users = $this->userRepository->findAll();
        $regular = [];
        $threeMonthsAgo = new \DateTime('-3 months');

        foreach ($users as $user) {
            $orders = $user->getOrders();
            $recentOrders = array_filter($orders->toArray(), function(Order $order) use ($threeMonthsAgo) {
                return $order->getCreatedAt() >= $threeMonthsAgo;
            });

            if (count($recentOrders) >= 3) {
                $regular[] = [
                    'user' => $user,
                    'recentOrders' => count($recentOrders),
                    'totalOrders' => count($orders),
                    'totalSpent' => $this->getUserTotalSpent($user),
                ];
            }
        }

        return $regular;
    }

    /**
     * New Customers: First order in last 30 days
     */
    public function getNewCustomers(): array
    {
        $users = $this->userRepository->findAll();
        $new = [];
        $thirtyDaysAgo = new \DateTime('-30 days');

        foreach ($users as $user) {
            $firstOrder = $this->getFirstOrderDate($user);

            if ($firstOrder && $firstOrder >= $thirtyDaysAgo) {
                $new[] = [
                    'user' => $user,
                    'firstOrder' => $firstOrder,
                    'orders' => count($user->getOrders()),
                    'totalSpent' => $this->getUserTotalSpent($user),
                ];
            }
        }

        return $new;
    }

    /**
     * Inactive Customers: No purchase in last 6 months
     */
    public function getInactiveCustomers(): array
    {
        $users = $this->userRepository->findAll();
        $inactive = [];
        $sixMonthsAgo = new \DateTime('-6 months');

        foreach ($users as $user) {
            $orders = $user->getOrders();
            $hasRecentOrder = false;

            foreach ($orders as $order) {
                if ($order->getCreatedAt() >= $sixMonthsAgo) {
                    $hasRecentOrder = true;
                    break;
                }
            }

            if (!$hasRecentOrder && count($orders) > 0) {
                $inactive[] = [
                    'user' => $user,
                    'lastOrder' => $this->getLastOrderDate($user),
                    'totalOrders' => count($orders),
                    'totalSpent' => $this->getUserTotalSpent($user),
                ];
            }
        }

        return $inactive;
    }

    /**
     * High Value Customers: Average order value > 100€
     */
    public function getHighValueCustomers(): array
    {
        $users = $this->userRepository->findAll();
        $highValue = [];

        foreach ($users as $user) {
            $avgOrder = $this->getUserAverageOrder($user);
            if ($avgOrder > 100 && count($user->getOrders()) > 0) {
                $highValue[] = [
                    'user' => $user,
                    'averageOrder' => $avgOrder,
                    'totalOrders' => count($user->getOrders()),
                    'totalSpent' => $this->getUserTotalSpent($user),
                ];
            }
        }

        return $highValue;
    }

    /**
     * At Risk Customers: Haven't purchased in 3-6 months
     */
    public function getAtRiskCustomers(): array
    {
        $users = $this->userRepository->findAll();
        $atRisk = [];
        $threeMonthsAgo = new \DateTime('-3 months');
        $sixMonthsAgo = new \DateTime('-6 months');

        foreach ($users as $user) {
            $orders = $user->getOrders();
            $hasRecentOrder = false;
            $hasOldOrder = false;

            foreach ($orders as $order) {
                if ($order->getCreatedAt() >= $threeMonthsAgo) {
                    $hasRecentOrder = true;
                }
                if ($order->getCreatedAt() >= $sixMonthsAgo && $order->getCreatedAt() < $threeMonthsAgo) {
                    $hasOldOrder = true;
                }
            }

            if (!$hasRecentOrder && $hasOldOrder) {
                $atRisk[] = [
                    'user' => $user,
                    'lastOrder' => $this->getLastOrderDate($user),
                    'totalOrders' => count($orders),
                    'totalSpent' => $this->getUserTotalSpent($user),
                ];
            }
        }

        return $atRisk;
    }

    /**
     * Get segment for a specific user
     */
    public function getUserSegment(User $user): string
    {
        $totalSpent = $this->getUserTotalSpent($user);
        $orderCount = count($user->getOrders());

        // VIP check
        if ($totalSpent > 500) {
            return 'vip';
        }

        // High value check
        $avgOrder = $this->getUserAverageOrder($user);
        if ($avgOrder > 100 && $orderCount > 0) {
            return 'highValue';
        }

        // New check - based on first order
        $thirtyDaysAgo = new \DateTime('-30 days');
        $firstOrder = $this->getFirstOrderDate($user);
        if ($firstOrder && $firstOrder >= $thirtyDaysAgo) {
            return 'new';
        }

        // If user has no orders
        if ($orderCount === 0) {
            return 'new';
        }

        // Inactive check
        $sixMonthsAgo = new \DateTime('-6 months');
        $lastOrder = $this->getLastOrderDate($user);
        if ($lastOrder && $lastOrder < $sixMonthsAgo) {
            return 'inactive';
        }

        // Regular check
        $threeMonthsAgo = new \DateTime('-3 months');
        if ($lastOrder && $lastOrder >= $threeMonthsAgo && $orderCount >= 3) {
            return 'regular';
        }

        return 'occasional';
    }

    /**
     * Get segment statistics
     */
    public function getSegmentStats(): array
    {
        $segments = $this->getSegments();
        $stats = [];

        foreach ($segments as $name => $users) {
            $stats[$name] = [
                'count' => count($users),
                'averageSpent' => $this->calculateAverageSpent($users),
                'totalRevenue' => $this->calculateSegmentRevenue($users),
            ];
        }

        return $stats;
    }

    /**
     * Get segment content for marketing
     */
    public function getSegmentContent(string $segment): array
    {
        $content = [
            'vip' => [
                'title' => '👑 Exclusive VIP Offer',
                'message' => 'As a VIP customer, enjoy 20% off your next purchase!',
                'discount' => 20,
                'color' => 'warning',
                'badge' => '👑 VIP',
            ],
            'regular' => [
                'title' => '🌟 Loyal Customer Reward',
                'message' => 'Thank you for being a regular customer! Here\'s 10% off.',
                'discount' => 10,
                'color' => 'primary',
                'badge' => '⭐ Regular',
            ],
            'new' => [
                'title' => '🎉 Welcome to the family!',
                'message' => 'Enjoy 15% off your first order with us!',
                'discount' => 15,
                'color' => 'success',
                'badge' => '🆕 New',
            ],
            'inactive' => [
                'title' => '💝 We miss you!',
                'message' => 'Come back and get 10% off your next purchase!',
                'discount' => 10,
                'color' => 'warning',
                'badge' => '💤 Inactive',
            ],
            'highValue' => [
                'title' => '💎 Premium Selection',
                'message' => 'Discover our exclusive collection just for high-value customers.',
                'discount' => null,
                'color' => 'info',
                'badge' => '💎 Premium',
            ],
            'atRisk' => [
                'title' => '🔔 We\'re here for you',
                'message' => 'Special 15% off to welcome you back!',
                'discount' => 15,
                'color' => 'danger',
                'badge' => '⚠️ At Risk',
            ],
            'occasional' => [
                'title' => '🛍️ Special Offer',
                'message' => 'Discover our latest products with free shipping!',
                'discount' => null,
                'color' => 'secondary',
                'badge' => '🛍️ Customer',
            ],
        ];

        return $content[$segment] ?? $content['occasional'];
    }

    // ===== HELPER METHODS =====

    private function getUserTotalSpent(User $user): float
    {
        $total = 0;
        foreach ($user->getOrders() as $order) {
            $total += $order->getTotalWt() ?? 0;
        }
        return $total;
    }

    private function getUserAverageOrder(User $user): float
    {
        $orders = $user->getOrders();
        $count = count($orders);
        if ($count === 0) {
            return 0;
        }

        $total = 0;
        foreach ($orders as $order) {
            $total += $order->getTotalWt() ?? 0;
        }

        return $total / $count;
    }

    private function getLastOrderDate(User $user): ?\DateTimeInterface
    {
        $orders = $user->getOrders();
        if (count($orders) === 0) {
            return null;
        }

        $lastOrder = null;
        foreach ($orders as $order) {
            if (!$lastOrder || $order->getCreatedAt() > $lastOrder) {
                $lastOrder = $order->getCreatedAt();
            }
        }

        return $lastOrder;
    }

    private function getFirstOrderDate(User $user): ?\DateTimeInterface
    {
        $orders = $user->getOrders();
        if (count($orders) === 0) {
            return null;
        }

        $firstOrder = null;
        foreach ($orders as $order) {
            if (!$firstOrder || $order->getCreatedAt() < $firstOrder) {
                $firstOrder = $order->getCreatedAt();
            }
        }

        return $firstOrder;
    }

    private function calculateSegmentRevenue(array $users): float
    {
        $total = 0;
        foreach ($users as $userData) {
            $user = $userData['user'] ?? $userData;
            if ($user instanceof User) {
                $total += $this->getUserTotalSpent($user);
            }
        }
        return $total;
    }

    private function calculateAverageSpent(array $users): float
    {
        if (count($users) === 0) {
            return 0;
        }

        $total = $this->calculateSegmentRevenue($users);
        return $total / count($users);
    }
    /**
     * Get total number of unique customers
     */
    public function getTotalUniqueCustomers(): int
    {
        $users = $this->userRepository->findAll();
        return count($users);
    }
}
