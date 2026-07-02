<?php

namespace App\Controller;

use App\Classe\Cart;
use App\Entity\Order;
use App\Entity\OrderDetail;
use App\Entity\Product;
use App\Form\OrderType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class OrderController extends AbstractController
{
    #[Route('/commande/livreaison', name: 'app_order')]
    public function index(Cart $cart): Response
    {
        // Check if cart is empty
        if (empty($cart->getCart())) {
            $this->addFlash('warning', 'Votre panier est vide.');
            return $this->redirectToRoute('app_carte');
        }

        $addresses = $this->getUser()->getAddresses();
        if (count($addresses) == 0) {
            return $this->redirectToRoute('app_account_address_form');
        }

        $form = $this->createForm(OrderType::class, null, [
            'addresses' => $addresses,
            'action' => $this->generateUrl('app_order_summary'),
        ]);

        return $this->render('order/index.html.twig', [
            'deliveryForm' => $form->createView(),
            'cart' => $cart->getCart(),
            'totalWt' => $cart->getTotalWt(),
            'fullCartQuantity' => $cart->fullQuantity(),
            'coupon' => $cart->getCoupon(),
            'couponDiscount' => $cart->getCouponDiscount(),
            'totalWithDiscount' => $cart->getTotalWithDiscount(),
        ]);
    }

    #[Route('/commande/recapitulatif', name: 'app_order_summary')]
    public function add(Request $request, Cart $cart, EntityManagerInterface $entityManager): Response
    {
        if ($request->getMethod() != 'POST') {
            return $this->redirectToRoute('app_carte');
        }

        $products = $cart->getCart();

        // Check if cart is empty
        if (empty($products)) {
            $this->addFlash('warning', 'Votre panier est vide.');
            return $this->redirectToRoute('app_carte');
        }

        // Get coupon info
        $coupon = $cart->getCoupon();
        $couponDiscount = $cart->getCouponDiscount();
        $totalWithDiscount = $cart->getTotalWithDiscount();

        $form = $this->createForm(OrderType::class, null, [
            'addresses' => $this->getUser()->getAddresses(),
        ]);

        $form->handleRequest($request);
        $order = null;

        if ($form->isSubmitted() && $form->isValid()) {
            // Check stock before creating order
            $stockErrors = [];
            foreach ($products as $product) {
                $productObj = $product['object'];
                $qty = $product['qty'];

                if (method_exists($productObj, 'getStock')) {
                    $availableStock = $productObj->getStock();
                    if ($availableStock < $qty) {
                        $stockErrors[] = sprintf(
                            'Le produit "%s" n\'a que %d disponible(s) (vous en avez %d dans votre panier).',
                            $productObj->getName(),
                            $availableStock,
                            $qty
                        );
                    }
                }
            }

            if (!empty($stockErrors)) {
                foreach ($stockErrors as $error) {
                    $this->addFlash('error', $error);
                }
                return $this->redirectToRoute('app_carte');
            }

            // Create order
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

            // Create order details and decrease stock using direct SQL
            foreach ($products as $product) {
                $productObj = $product['object'];
                $qty = $product['qty'];

                $orderDetail = new OrderDetail();
                $orderDetail->setProductName($productObj->getName());
                $orderDetail->setProductIllustration($productObj->getIllustration());
                $orderDetail->setProductPrice($productObj->getPrice());
                $orderDetail->setProductTva($productObj->getTva());
                $orderDetail->setProductQuantity($qty);

                // Add to order (this now works because OrderDetail has setOrderRef)
                $order->addOrderDetail($orderDetail);

                // Update stock directly in the database
                if (method_exists($productObj, 'getStock')) {
                    $conn = $entityManager->getConnection();
                    $conn->executeStatement(
                        'UPDATE product SET stock = stock - :qty WHERE id = :id',
                        ['qty' => $qty, 'id' => $productObj->getId()]
                    );
                }
            }

            // ===== CALCULATE AND SAVE TOTALS =====
            $totalWt = 0;
            $totalTva = 0;

            foreach ($order->getOrderDetails() as $detail) {
                $price = $detail->getProductPrice();
                $qty = $detail->getProductQuantity();
                $tvaRate = $detail->getProductTva() ?? 20;

                // Calculate HT (without tax)
                $priceHt = $price / (1 + ($tvaRate / 100));
                $totalWt += $price * $qty;
                $totalTva += ($priceHt * $qty) * ($tvaRate / 100);
            }

            // Add carrier price to total
            $totalWt += $order->getCarrierPrice();

            // Set totals on order
            $order->setTotalWt($totalWt);
            $order->setTotalTva($totalTva);

            // ===== COUPON: Apply to order =====
            if ($coupon) {
                $order->setCouponCode($coupon->getCode());
                $order->setCouponDiscount($couponDiscount);
                // Set total with discount
                $orderTotal = $totalWithDiscount + $order->getCarrierPrice();
                $order->setTotalWt($orderTotal);  // ← Correct

                // Increment coupon usage count
                $coupon->setUsedCount($coupon->getUsedCount() + 1);
                $entityManager->persist($coupon);
            } else {
                // Set total without discount
                $orderTotal = $totalWt;
                $order->setTotalWt($orderTotal);  // ← Correct;
            }

            // Persist order (cascade will persist order details automatically)
            $entityManager->persist($order);
            $entityManager->flush();

            // Clear the cart and coupon
            $cart->remove(); // This also removes coupon

            $this->addFlash('success', 'Votre commande a été créée avec succès !');

            // Redirect to payment
            return $this->redirectToRoute('app_payment', ['id_order' => $order->getId()]);
        }

        if (!$order) {
            $order = $entityManager->getRepository(Order::class)->findOneBy(
                ['user' => $this->getUser()],
                ['id' => 'DESC']
            );

            if (!$order) {
                $this->addFlash('error', 'Aucune commande trouvée.');
                return $this->redirectToRoute('app_carte');
            }
        }

        return $this->render('order/summary.html.twig', [
            'choices' => $form->getData(),
            'cart' => $products,
            'order' => $order,
            'totalWt' => $cart->getTotalWt(),
            'fullCartQuantity' => $cart->fullQuantity(),
            'coupon' => $coupon,
            'couponDiscount' => $couponDiscount,
            'totalWithDiscount' => $totalWithDiscount,
        ]);
    }

    /**
     * Restore stock when order is cancelled
     */
    public function restoreStock(Order $order, EntityManagerInterface $entityManager): void
    {
        foreach ($order->getOrderDetails() as $detail) {
            $product = $entityManager->getRepository(Product::class)->findOneBy([
                'name' => $detail->getProductName()
            ]);

            if ($product && method_exists($product, 'getStock')) {
                $newStock = $product->getStock() + $detail->getProductQuantity();
                $product->setStock($newStock);
                $entityManager->persist($product);
            }
        }
        $entityManager->flush();
    }
}
