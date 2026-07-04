<?php

namespace App\Controller\Admin;

use App\Entity\Conversation;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpFoundation\Response;

#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
class DashboardController extends AbstractDashboardController
{
    private EntityManagerInterface $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }

    public function index(): Response
    {
        $adminUrlGenerator = $this->container->get(AdminUrlGenerator::class);
        return $this->redirect($adminUrlGenerator->setController(UserCrudController::class)->generateUrl());
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()
            ->setTitle('Site 74');
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('Dashboard', 'fa fa-home');
        yield MenuItem::section('📊 Analytics', 'fa fa-chart');

        yield MenuItem::linkToRoute('📊 Stock Dashboard', 'fa fa-chart-bar', 'admin_stock_dashboard');
        yield MenuItem::linkToRoute('Customer Segmentation', 'fa fa-users', 'admin_segmentation');
        yield MenuItem::section('', 'fa fa-chart');

        // Users
        yield MenuItem::linkTo(UserCrudController::class, '👤 Users', 'fa fa-user')->setAction('index');
        yield MenuItem::linkTo(CategoryCrudController::class, 'Categories', 'fa fa-list')->setAction('index');
        yield MenuItem::linkTo(ProductCrudController::class, '🏷️ Products', 'fa fa-list')->setAction('index');
        yield MenuItem::linkTo(CarrierCrudController::class, 'Transporteur', 'fa fa-list')->setAction('index');

        // Orders
        yield MenuItem::linkTo(OrderCrudController::class, '📦 Commande', 'fa fa-list')->setAction('index');
        yield MenuItem::linkTo(CouponCrudController::class, '🎫 Coupon', 'fa fa-list')->setAction('index');
        yield MenuItem::linkTo(HeaderCrudController::class, 'Header', 'fa fa-list')->setAction('index');

        // ===== CHAT SECTION =====
        yield MenuItem::section('💬 Support', 'fa fa-headset');

        // Get active conversation count
        $activeConversations = $this->entityManager
            ->getRepository(Conversation::class)
            ->count(['status' => 'active']);

        // Conversations with badge
        yield MenuItem::linkTo(ConversationCrudController::class, '💬 Conversations', 'fa fa-comments')
            ->setAction('index')
            ->setBadge($activeConversations > 0 ? $activeConversations : null);

        yield MenuItem::linkTo(MessageCrudController::class, '📩 Messages', 'fa fa-envelope')
            ->setAction('index');



        // In DashboardController.php - add this line with your other menu items



    }


}
