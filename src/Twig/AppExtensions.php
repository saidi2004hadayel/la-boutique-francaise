<?php
namespace App\Twig;

use App\Classe\Cart;
use App\Repository\CategoryRepository;
use App\Repository\ProductRepository;
use Twig\Extension\AbstractExtension;
use Twig\Extension\GlobalsInterface;
use Twig\TwigFilter;
use Twig\TwigFunction;

class AppExtensions extends AbstractExtension implements GlobalsInterface
{
    private $categoryRepository;
    private $cart;

    public function __construct(CategoryRepository $categoryRepository, Cart $cart)
    {
        $this->categoryRepository = $categoryRepository;
        $this->cart = $cart;
    }

    // ✅ FIXED: Added :array return type
    public function getFilters(): array
    {
        return [
            new TwigFilter('price', [$this, 'formatPrice']),
        ];
    }

    // ✅ FIXED: Added :array return type
    public function getFunctions(): array
    {
        return [
            new TwigFunction('isNew', [$this, 'isNew']),
        ];
    }

    public function formatPrice($number): string
    {
        return number_format($number, 2, ',', '.');
    }

    public function getGlobals(): array
    {
        return [
            'allCategories' => $this->categoryRepository->findAll(),
            'fullCartQuantity' => $this->cart->fullQuantity(),
        ];
    }

    public function isNew($product): bool
    {
        if (!$product || !$product->getCreatedAt()) {
            return false;
        }

        $now = new \DateTime();
        $sevenDaysAgo = (new \DateTime())->modify('-7 days');

        return $product->getCreatedAt() > $sevenDaysAgo;
    }
}
