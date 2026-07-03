<?php

namespace App\Controller\Admin;

use App\Entity\Conversation;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/chat')]
#[IsGranted('ROLE_ADMIN')]
class ChatActionController extends AbstractController
{
    #[Route('/close/{id}', name: 'admin_chat_close')]
    public function closeConversation(Conversation $conversation, EntityManagerInterface $em): Response
    {
        $conversation->setStatus('closed');
        $conversation->setUpdatedAt(new \DateTimeImmutable());
        $em->flush();

        $this->addFlash('success', '✅ Conversation closed successfully.');
        return $this->redirectToRoute('admin_conversation_detail', ['entityId' => $conversation->getId()]);
    }

    #[Route('/reopen/{id}', name: 'admin_chat_reopen')]
    public function reopenConversation(Conversation $conversation, EntityManagerInterface $em): Response
    {
        $conversation->setStatus('active');
        $conversation->setUpdatedAt(new \DateTimeImmutable());
        $em->flush();

        $this->addFlash('success', '✅ Conversation reopened successfully.');
        return $this->redirectToRoute('admin_conversation_detail', ['entityId' => $conversation->getId()]);
    }
}
