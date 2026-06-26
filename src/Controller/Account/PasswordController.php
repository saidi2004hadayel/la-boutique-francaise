<?php

namespace App\Controller\Account;

use App\Form\PasswordUserType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

class PasswordController extends AbstractController
{


    private $entityManager;

    public function __construct(EntityManagerInterface  $entityManager)
    {
        $this -> entityManager = $entityManager;
    }
    #[Route('/compte/modifier-mot-de-passe', name: 'app_account_modify_pwd')]
    public function index(Request $request,UserPasswordHasherInterface $passwordHasher): Response
    {

        $user = $this->getUser();
        $form = $this->createForm(PasswordUserType::class,$user,[
            'passwordHasher' => $passwordHasher,
        ]);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this ->addFlash(
                'success',
                'votre compte (mot de passe) est correctement mise a jour '
            );
            #for db to save somthing we need persist and flush like in register but beacause this is not a new entry we used just flush and create a new User
            $newPlainPassword = $form->get('plainPassword')->getData();
            $hashedPassword = $passwordHasher->hashPassword($user, $newPlainPassword);
            $user->setPassword($hashedPassword);
            $this->entityManager->flush();
        }
        return $this->render('account/password/index.html.twig',[
            'modifyPwd'=>$form->createView()]);
    }

}

