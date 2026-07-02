<?php

namespace App\Controller;

use App\Classe\Mail;
use App\Form\ForgotPasswordType;
use App\Form\ResetPasswordFormType;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class ForgotPasswordController extends AbstractController
{
    private $em;

    public function __construct(EntityManagerInterface $em)
    {
        $this->em = $em;
    }

    #[Route('/mot-de-passe-oublie', name: 'app_password')]
    public function index(Request $request, UserRepository $userRepository): Response
    {
        // Create form (ONLY ONCE)
        $form = $this->createForm(ForgotPasswordType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $email = $form->get('email')->getData();
            $user = $userRepository->findOneBy(['email' => $email]);

            if ($user) {
                // Create user token
                $tokens = bin2hex(random_bytes(15));
                $user->setToken($tokens);

                $date = new \DateTime();
                $date->modify('+10 minutes');
                $user->setTokenExpireAt($date);
                $this->em->flush();

                // Send email
                $mail = new Mail();
                $vars = [
                    'link' => $this->generateUrl('app_password_update', ['token' => $tokens], UrlGeneratorInterface::ABSOLUTE_URL),
                    'firstname' => $user->getFirstname(),
                ];

                $mail->send(
                    $user->getEmail(),
                    $user->getFirstname() . ' ' . $user->getLastname(),
                    'Réinitialisation de votre mot de passe',
                    'forgotpassword.html',
                    $vars
                );
            }

            // Always show this message (security: don't reveal if email exists)
            $this->addFlash('success', 'Si votre email existe, vous recevrez un email de réinitialisation.');
            return $this->redirectToRoute('app_login');
        }

        return $this->render('password/index.html.twig', [
            'forgotPasswordForm' => $form->createView(),
        ]);
    }

    #[Route('/mot-de-passe/reset/{token}', name: 'app_password_update')]
    public function update(
        Request $request,
        UserRepository $userRepository,
        $token,
        UserPasswordHasherInterface $passwordHasher
    ): Response {
        // Check if token exists
        if (!$token) {
            return $this->redirectToRoute('app_password');
        }

        // Find user by token
        $user = $userRepository->findOneBy(['token' => $token]);

        // If no user found, redirect
        if (!$user) {
            $this->addFlash('error', 'Le lien de réinitialisation est invalide.');
            return $this->redirectToRoute('app_password');
        }

        // Check if token is expired
        $now = new \DateTime();
        $tokenExpireAt = $user->getTokenExpireAt();

        if (!$tokenExpireAt || $tokenExpireAt < $now) {
            $this->addFlash('error', 'Le lien de réinitialisation a expiré. Veuillez recommencer.');
            return $this->redirectToRoute('app_password');
        }

        // Create form (pass the user)
        $form = $this->createForm(ResetPasswordFormType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Get the plain password
            $plainPassword = $form->get('plainPassword')->getData();

            // Hash the password
            $hashedPassword = $passwordHasher->hashPassword($user, $plainPassword);

            // Set the new password
            $user->setPassword($hashedPassword);

            // Clear the token
            $user->setToken(null);
            $user->setTokenExpireAt(null);

            $this->em->flush();

            $this->addFlash('success', 'Votre mot de passe a été réinitialisé avec succès.');
            return $this->redirectToRoute('app_login');
        }

        return $this->render('password/reset.html.twig', [
            'form' => $form->createView(),
        ]);
    }
}
