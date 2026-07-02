<?php

namespace App\Repository;

use App\Entity\Product;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Product>
 */
class ProductRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Product::class);
    }

    //    /**
    //     * @return Product[] Returns an array of Product objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('p')
    //            ->andWhere('p.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('p.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Product
    //    {
    //        return $this->createQueryBuilder('p')
    //            ->andWhere('p.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
    /**
     * Search products by query with filters
     */
    public function searchProducts(?string $query, ?string $category = null, ?string $sort = 'newest'): array
    {
        $qb = $this->createQueryBuilder('p')
            ->leftJoin('p.category', 'c');

        // Search query
        if ($query && !empty(trim($query))) {
            $qb->andWhere('p.name LIKE :query OR p.description LIKE :query')
                ->setParameter('query', '%' . trim($query) . '%');
        }

        // Category filter
        if ($category) {
            $qb->andWhere('c.slug = :category')
                ->setParameter('category', $category);
        }

        // Sorting
        switch ($sort) {
            case 'price_asc':
                $qb->orderBy('p.price', 'ASC');
                break;
            case 'price_desc':
                $qb->orderBy('p.price', 'DESC');
                break;
            case 'popular':
                // You would need a 'sales_count' field for this
                $qb->orderBy('p.id', 'DESC');
                break;
            case 'newest':
            default:
                $qb->orderBy('p.id', 'DESC');
                break;
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Get all categories with product count
     */
    public function getCategoryFilters(): array
    {
        return $this->createQueryBuilder('p')
            ->select('c.id, c.name, c.slug, COUNT(p.id) as product_count')
            ->leftJoin('p.category', 'c')
            ->groupBy('c.id')
            ->getQuery()
            ->getResult();
    }
    public function findRelatedProducts(Product $product, int $limit = 4): array
    {
        return $this->createQueryBuilder('p')
            ->where('p.category = :category')
            ->andWhere('p.id != :productId')
            ->setParameter('category', $product->getCategory())
            ->setParameter('productId', $product->getId())
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
    /**
     * Find products by stock range
     */
    public function findByStockRange(int $min, int $max): array
    {
        return $this->createQueryBuilder('p')
            ->where('p.stock IS NOT NULL')
            ->andWhere('p.stock >= :min')
            ->andWhere('p.stock <= :max')
            ->setParameter('min', $min)
            ->setParameter('max', $max)
            ->orderBy('p.stock', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Get total stock count
     */
    public function getTotalStockCount(): int
    {
        return $this->createQueryBuilder('p')
            ->select('SUM(p.stock)')
            ->where('p.stock IS NOT NULL')
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Get stock value
     */
    public function getTotalStockValue(): float
    {
        $result = $this->createQueryBuilder('p')
            ->select('SUM(p.price * p.stock)')
            ->where('p.stock IS NOT NULL')
            ->getQuery()
            ->getSingleScalarResult();

        return $result ?? 0;
    }

}
