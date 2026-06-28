<?php

namespace App\Controller\Admin;

use App\Classe\Mail;
use App\Entity\Order;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\NumberField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpFoundation\Response;

class OrderCrudController extends AbstractCrudController
{
    private $em;

    public function __construct(EntityManagerInterface $entityManagerInterface)
    {
        $this->em = $entityManagerInterface;
    }

    public static function getEntityFqcn(): string
    {
        return Order::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Commande')
            ->setEntityLabelInPlural('Commandes');
    }

    public function configureActions(Actions $actions): Actions
    {
        $show = Action::new('afficher')->linkToCrudAction('showOrder');
        return $actions
            ->add(Crud::PAGE_INDEX, $show)
            ->remove(Crud::PAGE_INDEX, Action::NEW)
            ->remove(Crud::PAGE_INDEX, Action::EDIT)
            ->remove(Crud::PAGE_INDEX, Action::DELETE);
    }

    public function changeState($order, $state)
    {
        $order->setState((int)$state); // ← Cast to integer
        $this->em->flush();
         $this->addFlash('success', 'Le statut de la commande a été mis à jour.');

         //informer user par mail de son statut

        $mail=new Mail();
        $vars =[
            'firstname' => $order->getUser()->getFirstname(),
        ];

        $mail->send($order->getUser()->getEmail(), $order->getUser()->getFirstname().' '.$order->getUser()->getLastname(),State::STATE[$state]['email_subject'] ,State::STATE[$state]['email_template'] , "order_state_".$state.".html", $vars);

    }

    #[AdminRoute(path: '/{entityId}', name: 'show')]
    public function showOrder(AdminContext $context, AdminUrlGenerator $adminUrlGenerator): Response
    {
        $order = $context->getEntity()->getInstance();

        $url = $adminUrlGenerator->setController(self::class)
            ->setAction('showOrder')
            ->setEntityId($order->getId())
            ->generateUrl();

        $request = $context->getRequest();

        if ($request && $request->get('state')) {
            $this->changeState($order, $request->get('state'));
        }

        return $this->render('admin/order.html.twig', [
            'order' => $order,
            "current_url" => $url,
        ]);
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id'),
            DateField::new('createdAt')->setLabel('Date'),
            NumberField::new('state')->setLabel('State')->setTemplatePath('admin/state.html.twig'),
            AssociationField::new('user')->setLabel('Utilisateur'),
            TextField::new('carrierName')->setLabel('Transporteur'),
            NumberField::new('totalWt')->setLabel('Total TTC'),
            NumberField::new('totalTva')->setLabel('Total TVA'),
        ];
    }
}
