<?php

namespace App\Twig;

use App\Classe\Cart;
use App\Repository\CategoryRepository;
use App\Repository\ConversationRepository;
use App\Service\CustomerSegmentationService;
use Twig\Extension\AbstractExtension;
use Twig\Extension\GlobalsInterface;
use Twig\TwigFilter;
use Twig\TwigFunction;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class AppExtensions extends AbstractExtension implements GlobalsInterface
{
    private CategoryRepository $categoryRepository;
    private Cart $cart;
    private ConversationRepository $conversationRepository;
    private TokenStorageInterface $tokenStorage;
    private CustomerSegmentationService $segmentationService;

    public function __construct(
        CategoryRepository $categoryRepository,
        Cart $cart,
        ConversationRepository $conversationRepository,
        TokenStorageInterface $tokenStorage,
        CustomerSegmentationService $segmentationService
    ) {
        $this->categoryRepository = $categoryRepository;
        $this->cart = $cart;
        $this->conversationRepository = $conversationRepository;
        $this->tokenStorage = $tokenStorage;
        $this->segmentationService = $segmentationService;
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('price', [$this, 'formatPrice']),
        ];
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('isNew', [$this, 'isNew']),
            new TwigFunction('get_unread_messages', [$this, 'getUnreadMessages']),
            new TwigFunction('get_user_segment', [$this, 'getUserSegment']),
            new TwigFunction('get_segment_content', [$this, 'getSegmentContent']),
        ];
    }

    public function formatPrice($number): string
    {
        return number_format($number, 2, ',', '.');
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

    public function getUnreadMessages(): int
    {
        $token = $this->tokenStorage->getToken();
        if (!$token) {
            return 0;
        }

        $user = $token->getUser();
        if (!$user) {
            return 0;
        }

        return $this->conversationRepository->getUnreadCount($user);
    }

    public function getGlobals(): array
    {
        return [
            'allCategories' => $this->categoryRepository->findAll(),
            'fullCartQuantity' => $this->cart->fullQuantity(),
            'unreadMessages' => $this->getUnreadMessages(),
        ];
    }

    public function getUserSegment($user): string
    {
        if (!$user) {
            return 'occasional';
        }
        return $this->segmentationService->getUserSegment($user);
    }

    public function getSegmentContent(string $segment): array
    {
        return $this->segmentationService->getSegmentContent($segment);
    }
}
