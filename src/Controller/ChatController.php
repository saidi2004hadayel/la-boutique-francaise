<?php

namespace App\Controller;

use App\Entity\Conversation;
use App\Entity\Message;
use App\Repository\ConversationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/chat')]
class ChatController extends AbstractController
{
    #[Route('/', name: 'chat_index')]
    #[IsGranted('ROLE_USER')]
    public function index(ConversationRepository $conversationRepository): Response
    {
        $conversations = $conversationRepository->findByUser($this->getUser());

        return $this->render('chat/index.html.twig', [
            'conversations' => $conversations,
        ]);
    }

    #[Route('/new', name: 'chat_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        if ($request->isMethod('POST')) {
            $subject = $request->request->get('subject');
            $content = $request->request->get('content');

            if (!$subject || !$content) {
                $this->addFlash('error', 'Please fill all fields');
                return $this->redirectToRoute('chat_new');
            }

            $conversation = new Conversation();
            $conversation->setUser($this->getUser());
            $conversation->setSubject($subject);
            $conversation->setStatus('active');

            $message = new Message();
            $message->setUser($this->getUser());
            $message->setContent($content);
            $message->setConversation($conversation);

            $entityManager->persist($conversation);
            $entityManager->persist($message);
            $entityManager->flush();

            $this->addFlash('success', 'Your message has been sent. We will respond shortly.');
            return $this->redirectToRoute('chat_show', ['id' => $conversation->getId()]);
        }

        return $this->render('chat/new.html.twig');
    }

    #[Route('/{id}', name: 'chat_show')]
    #[IsGranted('ROLE_USER')]
    public function show(Conversation $conversation): Response
    {
        $user = $this->getUser();

        if ($conversation->getUser() !== $user && !$this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException('You don\'t have access to this conversation');
        }

        return $this->render('chat/show.html.twig', [
            'conversation' => $conversation,
        ]);
    }

    #[Route('/{id}/message', name: 'chat_message', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function sendMessage(Request $request, Conversation $conversation, EntityManagerInterface $entityManager): JsonResponse
    {
        $user = $this->getUser();

        if ($conversation->getUser() !== $user && !$this->isGranted('ROLE_ADMIN')) {
            return $this->json(['error' => 'Access denied'], 403);
        }

        if ($conversation->getStatus() === 'closed') {
            return $this->json(['error' => 'This conversation is closed'], 400);
        }

        $content = $request->request->get('content');
        if (!$content) {
            return $this->json(['error' => 'Message content is required'], 400);
        }

        $message = new Message();
        $message->setUser($user);
        $message->setContent($content);
        $message->setConversation($conversation);

        foreach ($conversation->getMessages() as $msg) {
            if ($msg->getUser() !== $user) {
                $msg->setRead(true);
            }
        }

        $conversation->setUpdatedAt(new \DateTimeImmutable());

        $entityManager->persist($message);
        $entityManager->flush();

        return $this->json([
            'success' => true,
            'message' => [
                'id' => $message->getId(),
                'content' => $message->getContent(),
                'createdAt' => $message->getCreatedAt()->format('Y-m-d H:i:s'),
                'user' => [
                    'id' => $user->getId(),
                    'email' => $user->getEmail(),
                    'firstName' => $user->getFirstName(),
                ],
            ]
        ]);
    }

    #[Route('/{id}/messages', name: 'chat_messages', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function getMessages(Conversation $conversation): JsonResponse
    {
        $user = $this->getUser();

        if ($conversation->getUser() !== $user && !$this->isGranted('ROLE_ADMIN')) {
            return $this->json(['error' => 'Access denied'], 403);
        }

        $messages = [];
        foreach ($conversation->getMessages() as $message) {
            $messages[] = [
                'id' => $message->getId(),
                'content' => $message->getContent(),
                'createdAt' => $message->getCreatedAt()->format('Y-m-d H:i:s'),
                'isOwn' => $message->getUser() === $user,
                'user' => [
                    'id' => $message->getUser()->getId(),
                    'email' => $message->getUser()->getEmail(),
                    'firstName' => $message->getUser()->getFirstName(),
                ],
                'isRead' => $message->isRead(),
            ];
        }

        return $this->json($messages);
    }
}
