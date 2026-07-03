<?php

namespace App\Repository;

use App\Entity\Message;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class MessageRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Message::class);
    }

    public function markAsRead(User $user, int $conversationId): void
    {
        $this->createQueryBuilder('m')
            ->update()
            ->set('m.isRead', ':read')
            ->where('m.user != :user')
            ->andWhere('m.conversation = :conversationId')
            ->setParameter('read', true)
            ->setParameter('user', $user)
            ->setParameter('conversationId', $conversationId)
            ->getQuery()
            ->execute();
    }
}
