<?php

namespace App\Entity;

use App\Repository\OrderRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: OrderRepository::class)]
#[ORM\Table(name: '`order`')]
class Order
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    private ?\DateTimeInterface $createdAt = null;

    #[ORM\ManyToOne]
    private ?User $user = null;

    #[ORM\Column]
    private ?int $state = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $carrierName = null;

    #[ORM\Column(nullable: true)]
    private ?float $carrierPrice = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $delivery = null;

    // ===== TOTALS =====
    #[ORM\Column(nullable: true)]
    private ?float $totalWt = null;

    #[ORM\Column(nullable: true)]
    private ?float $totalTva = null;

    // ===== COUPON FIELDS =====
    #[ORM\Column(nullable: true)]
    private ?string $couponCode = null;

    #[ORM\Column(nullable: true)]
    private ?float $couponDiscount = null;

    // ===== OPTIONAL: Relationship with Coupon entity =====
    // #[ORM\ManyToOne]
    // #[ORM\JoinColumn(nullable: true)]
    // private ?Coupon $coupon = null;

    // ===== STRIPE SESSION ID =====
    #[ORM\Column(nullable: true)]
    private ?string $stripeSessionId = null;

    // ===== TRACKING FIELDS =====
    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $trackingNumber = null;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?\DateTime $shippedAt = null;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?\DateTime $deliveredAt = null;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?\DateTime $processingAt = null;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?\DateTime $paidAt = null;

    // ===== RELATIONSHIP =====
    #[ORM\OneToMany(mappedBy: 'orderRef', targetEntity: OrderDetail::class, cascade: ['persist', 'remove'])]
    private Collection $orderDetails;

    public function __construct()
    {
        $this->orderDetails = new ArrayCollection();
        $this->createdAt = new \DateTime();
    }

    // ===== GETTERS AND SETTERS =====

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCreatedAt(): ?\DateTimeInterface
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeInterface $createdAt): static
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;
        return $this;
    }

    public function getState(): ?int
    {
        return $this->state;
    }

    public function setState(int $state): static
    {
        $this->state = $state;
        return $this;
    }

    public function getCarrierName(): ?string
    {
        return $this->carrierName;
    }

    public function setCarrierName(?string $carrierName): static
    {
        $this->carrierName = $carrierName;
        return $this;
    }

    public function getCarrierPrice(): ?float
    {
        return $this->carrierPrice;
    }

    public function setCarrierPrice(?float $carrierPrice): static
    {
        $this->carrierPrice = $carrierPrice;
        return $this;
    }

    public function getDelivery(): ?string
    {
        return $this->delivery;
    }

    public function setDelivery(?string $delivery): static
    {
        $this->delivery = $delivery;
        return $this;
    }

    // ===== TOTALS =====
    public function getTotalWt(): ?float
    {
        return $this->totalWt;
    }

    public function setTotalWt(?float $totalWt): static
    {
        $this->totalWt = $totalWt;
        return $this;
    }

    public function getTotalTva(): ?float
    {
        return $this->totalTva;
    }

    public function setTotalTva(?float $totalTva): static
    {
        $this->totalTva = $totalTva;
        return $this;
    }

    // ===== COUPON =====
    public function getCouponCode(): ?string
    {
        return $this->couponCode;
    }

    public function setCouponCode(?string $couponCode): static
    {
        $this->couponCode = $couponCode;
        return $this;
    }

    public function getCouponDiscount(): ?float
    {
        return $this->couponDiscount;
    }

    public function setCouponDiscount(?float $couponDiscount): static
    {
        $this->couponDiscount = $couponDiscount;
        return $this;
    }

    // ===== STRIPE =====
    public function getStripeSessionId(): ?string
    {
        return $this->stripeSessionId;
    }

    public function setStripeSessionId(?string $stripeSessionId): static
    {
        $this->stripeSessionId = $stripeSessionId;
        return $this;
    }

    // ===== TRACKING =====
    public function getTrackingNumber(): ?string
    {
        return $this->trackingNumber;
    }

    public function setTrackingNumber(?string $trackingNumber): static
    {
        $this->trackingNumber = $trackingNumber;
        return $this;
    }

    public function getShippedAt(): ?\DateTime
    {
        return $this->shippedAt;
    }

    public function setShippedAt(?\DateTime $shippedAt): static
    {
        $this->shippedAt = $shippedAt;
        return $this;
    }

    public function getDeliveredAt(): ?\DateTime
    {
        return $this->deliveredAt;
    }

    public function setDeliveredAt(?\DateTime $deliveredAt): static
    {
        $this->deliveredAt = $deliveredAt;
        return $this;
    }

    public function getProcessingAt(): ?\DateTime
    {
        return $this->processingAt;
    }

    public function setProcessingAt(?\DateTime $processingAt): static
    {
        $this->processingAt = $processingAt;
        return $this;
    }

    public function getPaidAt(): ?\DateTime
    {
        return $this->paidAt;
    }

    public function setPaidAt(?\DateTime $paidAt): static
    {
        $this->paidAt = $paidAt;
        return $this;
    }

    // ===== ORDER DETAILS =====
    public function getOrderDetails(): Collection
    {
        return $this->orderDetails;
    }

    public function addOrderDetail(OrderDetail $orderDetail): static
    {
        if (!$this->orderDetails->contains($orderDetail)) {
            $this->orderDetails->add($orderDetail);
            $orderDetail->setOrderRef($this);
        }
        return $this;
    }

    public function removeOrderDetail(OrderDetail $orderDetail): static
    {
        if ($this->orderDetails->removeElement($orderDetail)) {
            if ($orderDetail->getOrderRef() === $this) {
                $orderDetail->setOrderRef(null);
            }
        }
        return $this;
    }

    // ===== HELPER METHODS =====

    public function getStatusLabel(): string
    {
        return match($this->state) {
            1 => 'En attente de paiement',
            2 => 'Payée',
            3 => 'En cours de préparation',
            4 => 'Expédiée',
            5 => 'Annulée',
            default => 'Inconnu'
        };
    }

    public function getStatusClass(): string
    {
        return match($this->state) {
            1 => 'pending',
            2 => 'paid',
            3 => 'processing',
            4 => 'shipped',
            5 => 'cancelled',
            default => 'unknown'
        };
    }

    public function getFinalTotal(): float
    {
        $total = $this->totalWt ?? 0;
        $discount = $this->couponDiscount ?? 0;
        return $total - $discount;
    }

    public function hasCoupon(): bool
    {
        return $this->couponCode !== null && $this->couponDiscount !== null && $this->couponDiscount > 0;
    }
}
