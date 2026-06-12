<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;

class RegisterUserType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('email', EmailType::class, [
                'label' => "Votre adresse email",
                'attr' => ['placeholder' => "Indiquer votre adresse email"]
            ])
            ->add('plainPassword', RepeatedType::class, [
                'type' => PasswordType::class,
                'constraints' => [ new Length([
                    'min' => 4,
                    'max' => 8,
                ])],
                'first_options' => [
                    'label' => 'Mot de passe',
                    'attr' => ['placeholder' => 'Indiquer votre mot de passe']
                ],
                'second_options' => [
                    'label' => 'Confirmer votre mot de passe',
                    'attr' => ['placeholder' => 'Confirmer votre mot de passe']
                ],
                'mapped' => false,
                'required' => true,
            ])
            ->add('firstname', TextType::class, [
                'label' => "Votre nom",
                'constraints' => [ new Length([
                    'min' => 2,
                    'max' => 30,
                ])],
                'attr' => ['placeholder' => "Indiquer votre nom"]
            ])
            ->add('lastname', TextType::class, [
                'label' => "Votre prénom",
                'constraints' => [ new Length([
                    'min' => 2,
                    'max' => 30,
                ])],
                'attr' => ['placeholder' => "Indiquer votre prénom"]
            ])
            ->add('submit', SubmitType::class, [
                'label' => "Valider",
                'attr' => ['class' => 'btn btn-success']
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'constraints' => [
                new UniqueEntity([
                    'entityClass' => User::class,
                    'fields' => ['email'],
                ])],
            'data_class' => User::class,
        ]);
    }
}
