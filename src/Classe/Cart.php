<?php
namespace App\Classe;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

class Cart
{
    private $entityManager;

    public function __construct(private RequestStack $requestStack, EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }

    public function add($product)
    {
        // Check if product is in stock
        if (method_exists($product, 'getStock') && $product->getStock() <= 0) {
            throw new \Exception('Ce produit n\'est pas disponible en stock.');
        }

        $cart = $this->getCart();

        if (isset($cart[$product->getId()])) {
            // Check if adding one more exceeds stock
            $currentQty = $cart[$product->getId()]['qty'];
            if (method_exists($product, 'getStock') && $currentQty + 1 > $product->getStock()) {
                throw new \Exception('Stock insuffisant pour ce produit.');
            }

            $cart[$product->getId()] = [
                'object' => $product,
                'qty' => $currentQty + 1
            ];
        } else {
            // Check if stock allows adding at least 1
            if (method_exists($product, 'getStock') && $product->getStock() < 1) {
                throw new \Exception('Ce produit n\'est pas disponible en stock.');
            }

            $cart[$product->getId()] = [
                'object' => $product,
                'qty' => 1
            ];
        }

        $this->requestStack->getSession()->set("cart", $cart);
    }

    public function getCart()
    {
        $cart = $this->requestStack->getSession()->get("cart");
        return is_array($cart) ? $cart : [];
    }

    public function remove()
    {
        $this->requestStack->getSession()->remove('cart');
        $this->requestStack->getSession()->remove('coupon_id'); // Also remove coupon
    }

    public function decrease($id)
    {
        $cart = $this->getCart();
        if (isset($cart[$id])) {
            if ($cart[$id]['qty'] > 1) {
                $cart[$id]['qty']--;
            } else {
                unset($cart[$id]);
            }
            $this->requestStack->getSession()->set("cart", $cart);
        }
    }

    public function fullQuantity()
    {
        $cart = $this->getCart();
        $quantity = 0;

        foreach ($cart as $product) {
            $quantity += $product['qty'];
        }

        return $quantity;
    }

    public function getTotalWt()
    {
        $cart = $this->getCart();
        $price = 0;

        foreach ($cart as $product) {
            $price += $product['object']->getPriceWt() * $product['qty'];
        }

        return $price;
    }

    /**
     * Get total quantity for a specific product in cart
     */
    public function getProductQuantity($productId)
    {
        $cart = $this->getCart();
        return isset($cart[$productId]) ? $cart[$productId]['qty'] : 0;
    }

    /**
     * Check if product can be added (stock check)
     */
    public function canAdd($product): bool
    {
        if (!method_exists($product, 'getStock')) {
            return true; // Stock management not enabled
        }

        if ($product->getStock() <= 0) {
            return false;
        }

        $currentQty = $this->getProductQuantity($product->getId());
        return ($currentQty + 1) <= $product->getStock();
    }

    /**
     * Get cart items with stock info
     */
    public function getCartWithStockInfo()
    {
        $cart = $this->getCart();
        $cartWithStock = [];

        foreach ($cart as $id => $item) {
            $product = $item['object'];
            $cartWithStock[$id] = [
                'object' => $product,
                'qty' => $item['qty'],
                'in_stock' => method_exists($product, 'getStock') ? $product->getStock() > 0 : true,
                'available_qty' => method_exists($product, 'getStock') ? $product->getStock() : null,
            ];
        }

        return $cartWithStock;
    }

    // ============ NEW COUPON METHODS ============

    /**
     * Get the coupon from session
     */
    public function getCoupon()
    {
        $couponId = $this->requestStack->getSession()->get('coupon_id');
        if (!$couponId) {
            return null;
        }

        return $this->entityManager->getRepository('App\Entity\Coupon')->find($couponId);
    }

    /**
     * Calculate coupon discount
     */
    public function getCouponDiscount(): float
    {
        $coupon = $this->getCoupon();
        if (!$coupon) {
            return 0;
        }

        $total = $this->getTotalWt();

        if ($coupon->getType() === 'percentage') {
            return $total * ($coupon->getValue() / 100);
        } else { // fixed amount
            return min($coupon->getValue(), $total);
        }
    }

    /**
     * Get total with discount applied
     */
    public function getTotalWithDiscount(): float
    {
        return $this->getTotalWt() - $this->getCouponDiscount();
    }

    /**
     * Apply coupon to session
     */
    public function applyCoupon($couponId): void
    {
        $this->requestStack->getSession()->set('coupon_id', $couponId);
    }

    /**
     * Remove coupon from session
     */
    public function removeCoupon(): void
    {
        $this->requestStack->getSession()->remove('coupon_id');
    }
}
