<?php
namespace App\Classe;

use Symfony\Component\HttpFoundation\RequestStack;

class Cart{
public function __construct (private  RequestStack $requestStack){


}

public function add($product)
{
#appeler session symfonyrequestStack->getSession()->get('cart');
    $cart = $this->getCart();
    #ajouter quantiti +1
    if(isset($cart[$product->getId()])){
   $cart[$product->getId()] = [
       'object'=>$product,
       'qty'=>$cart[$product->getId()]['qty'] + 1

       ];
    }else{
        $cart[$product->getId()] = [
            'object'=>$product,
            'qty'=> 1

        ];

}
    #cree ma session cart
   $this->requestStack->getSession()->set("cart",$cart);
}

public function getCart(){
    return $this->requestStack->getSession()->get("cart");
}
public function remove(){
    $cart = $this->requestStack->getSession()->remove('cart');
}
public function decrease($idt)
{
    $cart = $this->getCart();
    if (isset($cart[$idt])) {
        if ($cart[$idt]['qty'] > 1) {
            $cart[$idt]['qty']--;
        } else {
            unset($cart[$idt]);
        }
        $this->requestStack->getSession()->set("cart", $cart);
    }


}
public function fullQuantity()
{

    $cart = $this->getCart();
    $quantity = 0;
    if(!isset($cart)){
        return $quantity;
    }
    foreach ($cart as $product) {
        $quantity += $product['qty'];

    }
    return $quantity;

}
public function getTotalWt(){
    $cart = $this->getCart();
    $price = 0;
    if(!isset($cart)){
        return $price;
    }
    foreach ($cart as $product) {
        $price += $product['object']->getPriceWt() * $product['qty'];

    }
    return $price;
}


}

