<?php

namespace App\Warehouse\Infrastructure\Persistence\Doctrine\Model;

use App\Warehouse\Infrastructure\Persistence\Doctrine\Repository\OrderSupplierRelatedProductsRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: OrderSupplierRelatedProductsRepository::class)]
#[ORM\Table(name: 'warehouse_orders_supplier_product')]
#[ORM\HasLifecycleCallbacks]
class OrderSupplierProduct
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(name: 'id_order')]
    private ?int $orderId = null;

    #[ORM\Column(name: 'id_product')]
    private ?int $productId = null;

    #[ORM\Column(name: 'id_product_attribute')]
    private ?int $productAttributeId = null;

    #[ORM\Column(length: 10)]
    private ?string $orderSupplier = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $orderSupplierDate = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getOrderId(): ?int
    {
        return $this->orderId;
    }

    public function setOrderId(int $orderId): static
    {
        $this->orderId = $orderId;

        return $this;
    }

    public function getProductId(): ?int
    {
        return $this->productId;
    }

    public function setProductId(int $productId): static
    {
        $this->productId = $productId;

        return $this;
    }

    public function getProductAttributeId(): ?int
    {
        return $this->productAttributeId;
    }

    public function setProductAttributeId(int $productAttributeId): static
    {
        $this->productAttributeId = $productAttributeId;

        return $this;
    }

    public function getOrderSupplier(): ?string
    {
        return $this->orderSupplier;
    }

    public function setOrderSupplier(string $orderSupplier): static
    {
        $this->orderSupplier = $orderSupplier;

        return $this;
    }

    public function getOrderSupplierDate(): ?\DateTimeImmutable
    {
        return $this->orderSupplierDate;
    }

    #[ORM\PrePersist]
    public function setOrderSupplierDate(): OrderSupplierProduct
    {
        $this->orderSupplierDate = new \DateTimeImmutable();
        return $this;
    }
}
