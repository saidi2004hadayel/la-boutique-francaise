<?php

namespace App\Controller;

use App\Classe\Cart;
use App\Entity\Order;
use App\Entity\OrderDetail;
use App\Form\OrderType;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class OrderController extends AbstractController
{
    #&1etape d'achat et choix du addresse de livraison et  transporteur
    #[Route('/commande/livreaison', name: 'app_order')]
    public function index(): Response
    {
        $addresses = $this->getUser()->getAddresses();
        if (count($addresses) == 0) {
            return $this->redirectToRoute('app_account_address_form');
        }
        #here second param should be null cause not like in register form we passed the user we had an object to pass
        $form = $this->createForm(OrderType::class, null, [
            'addresses' => $addresses,
            'action' => $this->generateUrl('app_order_summary'),
        ]);
        return $this->render('order/index.html.twig', [
            'deliveryForm' => $form->createView(),
        ]);
    }
    #recap et insertion en bd
    #preparation du paiement ver strap
    /**#[Route('/commande/recapitulatif', name: 'app_order_summary')]
    public function add(Request $request, Cart $cart, EntityManagerInterface $entityManager): Response
    {
        if ($request->getMethod() != 'POST') {
            return $this->redirectToRoute('app_cart');
        }
        $products = $cart->getCart();

        $form = $this->createForm(OrderType::class, null, [
            'addresses' => $this->getUser()->getAddresses(),
        ]);

        $form->handleRequest($request);
        $order = null;

        if ($form->isSubmitted() && $form->isValid()) {
            // ... create order ...
            $entityManager->persist($order);
            $entityManager->flush();
        }

        // FIX: If order is still null, get the latest order for this user
        if (!$order) {
            $order = $entityManager->getRepository(Order::class)->findOneBy(
                ['user' => $this->getUser()],
                ['id' => 'DESC']
            );

            // If still no order, redirect back
            if (!$order) {
                $this->addFlash('error', 'Aucune commande trouvée.');
                return $this->redirectToRoute('app_cart');
            }
        }

        return $this->render('order/summary.html.twig', [
            'choices' => $form->getData(),
            'cart' => $products,
            'order' => $order,
            'totalWt' => $cart->getTotalWt(),
        ]);
    }**/



    #[Route('/commande/recapitulatif', name: 'app_order_summary')]
    public function add(Request $request, Cart $cart, EntityManagerInterface $entityManager): Response
    {
        // Debug: Log request method
        dump('Request method: ' . $request->getMethod());

        if ($request->getMethod() != 'POST') {
            return $this->redirectToRoute('app_cart');
        }

        $products = $cart->getCart();

        // Debug: Check if cart has products
        dump('Products in cart: ' . count($products));

        $form = $this->createForm(OrderType::class, null, [
            'addresses' => $this->getUser()->getAddresses(),
        ]);

        $form->handleRequest($request);

        // Debug: Check form submission status
        dump('Form submitted: ' . ($form->isSubmitted() ? 'YES' : 'NO'));
        dump('Form valid: ' . ($form->isValid() ? 'YES' : 'NO'));

        // Debug: Get form data
        dump('Form data:', $form->getData());

        // Debug: Get form errors if any
        if ($form->isSubmitted() && !$form->isValid()) {
            foreach ($form->getErrors(true) as $error) {
                dump('Form error: ' . $error->getMessage());
            }
        }

        $order = null;

        if ($form->isSubmitted() && $form->isValid()) {
            $addressObj = $form->get('adresses')->getData();
            $address = $addressObj->getFirstName() . ' ' . $addressObj->getLastName() . '<br/>';
            $address .= $addressObj->getAddress() . '<br/>';
            $address .= $addressObj->getPostal() . ' ' . $addressObj->getCity() . '<br/>';
            $address .= $addressObj->getCountry() . '<br/>';
            $address .= $addressObj->getPhone() . '<br/>';

            $order = new Order();
            $order->setUser($this->getUser());
            $order->setCreatedAt(new \DateTime());
            $order->setState(1);
            $order->setCarrierName($form->get('carriers')->getData()->getName());
            $order->setCarrierPrice($form->get('carriers')->getData()->getPrice());
            $order->setDelivery($address);

            foreach ($products as $product) {
                $orderDetail = new OrderDetail();
                $orderDetail->setProductName($product['object']->getName());
                $orderDetail->setProductIllustration($product['object']->getIllustration());
                $orderDetail->setProductPrice($product['object']->getPrice());
                $orderDetail->setProductTva($product['object']->getTva());
                $orderDetail->setProductQuantity($product['qty']);
                $order->addOrderDetail($orderDetail);
            }

            $entityManager->persist($order);
            $entityManager->flush();

            dump('Order created with ID: ' . $order->getId());
        }

        if (!$order) {
            $order = $entityManager->getRepository(Order::class)->findOneBy(
                ['user' => $this->getUser()],
                ['id' => 'DESC']
            );

            if (!$order) {
                $this->addFlash('error', 'Aucune commande trouvée.');
                return $this->redirectToRoute('app_cart');
            }
        }

        return $this->render('order/summary.html.twig', [
            'choices' => $form->getData(),
            'cart' => $products,
            'order' => $order,
            'totalWt' => $cart->getTotalWt(),
        ]);
    }
}
