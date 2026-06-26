<?php

namespace App\Controller;

use App\Classe\Mail;
use App\Entity\User;
use App\Form\RegisterUserType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

final class RegisterController extends AbstractController
{
    #[Route('/inscription', name: 'app_register')]
    public function index(
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher
    ): Response {
        $user = new User();
        $form = $this->createForm(RegisterUserType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {


            // hna fi blast ma n7at brk hash_proprty_path fi registeruserType win repeated type msl7tch aya htjt n specefier hash fi controller hna b fct w mlzmch ykon null
            $plainPassword = $form->get('plainPassword')->getData();
            $hashedPassword = $passwordHasher->hashPassword($user, $plainPassword);
            $user->setPassword($hashedPassword);

            $entityManager->persist($user);
            $entityManager->flush();


            $this->addFlash('success', 'Inscription réussie !');

            $mail=new Mail();
            $vars =[
                'firstname' => $user->getFirstname(),
            ];

            $mail->send($user->getEmail(),$user->getFirstname().''.$user->getLastname(),'Bienvenue dans notre boutique','welcome.html',$vars);
            return $this->redirectToRoute('app_login');
        }

        return $this->render('register/index.html.twig', [
            'registerform' => $form->createView()
        ]);
    }
}
