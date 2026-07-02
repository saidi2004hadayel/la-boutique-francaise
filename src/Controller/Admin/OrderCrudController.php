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
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\NumberField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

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
            ->setEntityLabelInPlural('Commandes')
            ->setDefaultSort(['createdAt' => 'DESC']);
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

    #[Route('/admin/order/change-state/{id}/{state}', name: 'admin_order_change_state')]
    public function changeStateRoute($id, $state, EntityManagerInterface $entityManager): Response
    {
        $order = $entityManager->getRepository(Order::class)->find($id);

        if (!$order) {
            $this->addFlash('error', 'Commande non trouvée');
            return $this->redirectToRoute('admin_order_index');
        }

        // Validate state
        $validStates = [1, 2, 3, 4, 5];
        if (!in_array((int)$state, $validStates)) {
            $this->addFlash('error', 'Statut invalide');
            return $this->redirectToRoute('admin_order_index');
        }

        $order->setState((int)$state);

        // Set timestamps based on state
        if ($state == 2) {
            $order->setPaidAt(new \DateTime());
        }

        $entityManager->flush();

        $stateLabels = [
            1 => 'En attente de paiement',
            2 => 'Payée',
            3 => 'En préparation',
            4 => 'Expédiée',
            5 => 'Annulée',
        ];

        $this->addFlash('success', 'La commande est maintenant: ' . $stateLabels[(int)$state]);

        return $this->redirectToRoute('admin_order_show', ['entityId' => $id]);
    }

    public function changeState($order, $state)
    {
        $order->setState((int)$state);

        // Set timestamps based on state
        if ($state == 2) {
            $order->setPaidAt(new \DateTime());
        }
        if ($state == 3) {
            $order->setProcessingAt(new \DateTime());
        }
        if ($state == 4) {
            $order->setShippedAt(new \DateTime());
        }

        $this->em->flush();

        // Send email notification
        try {
            $mail = new Mail();
            $vars = [
                'firstname' => $order->getUser()->getFirstname(),
                'lastname' => $order->getUser()->getLastname(),
                'order_id' => $order->getId(),
                'state' => $state
            ];

            $mail->send(
                $order->getUser()->getEmail(),
                $order->getUser()->getFirstname() . ' ' . $order->getUser()->getLastname(),
                'Modification de statut de votre commande',
                'order_state_' . $state . '.html',
                $vars
            );
        } catch (\Exception $e) {
            // Email failed but state still updated
        }

        $this->addFlash('success', 'Le statut de la commande a été mis à jour.');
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
            // Refresh order after state change
            $this->em->refresh($order);
        }

        return $this->render('admin/order.html.twig', [
            'order' => $order,
            "current_url" => $url,
        ]);
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')->setLabel('ID'),
            DateTimeField::new('createdAt')->setLabel('Date')->setFormat('d/m/Y H:i'),
            NumberField::new('state')->setLabel('État')->setTemplatePath('admin/state.html.twig'),
            AssociationField::new('user')->setLabel('Utilisateur'),
            TextField::new('carrierName')->setLabel('Transporteur'),
            NumberField::new('totalWt')
                ->setLabel('Total TTC')
                ->setNumDecimals(2)
                ->formatValue(function ($value) {
                    return $value !== null ? number_format($value, 2, ',', ' ') . ' €' : '0,00 €';
                }),
            NumberField::new('totalTva')
                ->setLabel('Total TVA')
                ->setNumDecimals(2)
                ->formatValue(function ($value) {
                    return $value !== null ? number_format($value, 2, ',', ' ') . ' €' : '0,00 €';
                }),
            TextField::new('couponCode')->setLabel('Code promo')->hideOnIndex(),
            NumberField::new('couponDiscount')
                ->setLabel('Réduction')
                ->setNumDecimals(2)
                ->formatValue(function ($value) {
                    return $value ? '- ' . number_format($value, 2, ',', ' ') . ' €' : '-';
                })->hideOnIndex(),
            NumberField::new('total')
                ->setLabel('Total à payer')
                ->setNumDecimals(2)
                ->formatValue(function ($value) {
                    return $value !== null ? number_format($value, 2, ',', ' ') . ' €' : '0,00 €';
                })->hideOnIndex(),
            TextField::new('trackingNumber')->setLabel('Numéro de suivi'),
        ];
    }
}
