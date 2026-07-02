<?php

namespace App\Controller\Admin;

use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpFoundation\Response;

#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
class DashboardController extends AbstractDashboardController
{
    public function index(): Response
    {
        // Option 1. You can make your dashboard redirect to some common page of your backend
        //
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
        yield MenuItem::linkToRoute('📊 Stock Dashboard', 'fa fa-chart-bar', 'admin_stock_dashboard');
        //hdi diff ala 7 hna mknch LinkToCrud

        yield MenuItem::linkTo(UserCrudController::class,'Users', 'fa fa-user')->setAction('index');
        yield MenuItem::linkTo(CategoryCrudController::class,'Categories', 'fa fa-list')->setAction('index');

#the syntax is diff from the video also mknch def l class just the crud
        yield MenuItem::linkTo(ProductCrudController::class,'Products', 'fa fa-list')->setAction('index');
        yield MenuItem::linkTo(CarrierCrudController::class,'Transporteur', 'fa fa-list')->setAction('index');

        yield MenuItem::linkTo(OrderCrudController::class,'Commande', 'fa fa-list')->setAction('index');
        yield MenuItem::linkTo(CouponCrudController::class,'Coupon', 'fa fa-list')->setAction('index');

        // In DashboardController.php

        yield MenuItem::linkTo(HeaderCrudController::class,'Header', 'fa fa-list')->setAction('index');

    }
}
