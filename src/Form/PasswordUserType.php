<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;

class PasswordUserType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('actualPassword', PasswordType::class, [
                'label' => 'Mot de passe actuel',
                'attr' => ['placeholder' => 'Mot de passe actuel'],
                'mapped' => false,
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

        ->add('submit', SubmitType::class, [
            'label' => "Mettre a jour mon mot de passe ",
            'attr' => ['class' => 'btn btn-success']
        ])

            ->addEventListener(FormEvents::SUBMIT, function (FormEvent $event) use ($options) {
                #recuperer mot de passe par user et par bd et les comparer
                $form = $event->getForm();
                $user = $form->getConfig()->getOption('data');
                $passwordHasher = $options['passwordHasher'];
                $isValid= $passwordHasher->isPasswordValid($user, $form->get('actualPassword')->getData());
                if(!$isValid){
                    $form->get('actualPassword')->addError(new FormError('Mot de passe incorrect'));
                }

            })
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
            'passwordHasher' => null,
        ]);
    }
}
