<?php

namespace App\Form;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use App\Entity\Address;
use App\Entity\User;

use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CountryType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class AddressUserType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('firstname',TextType::class,[
                'label' => 'Votre prenom ',
                'attr' => [
                    'placeholder' => 'Indiquez votre prenom',

                ]
            ])
            ->add('lastname',TextType::class,[
                'label' => 'Votre nom ',
                'attr' => [
                    'placeholder' => 'Indiquez votre nom',
                ]
            ])
            ->add('address',TextType::class,[
                'label' => 'Votre adresse ',
                'attr' => [
                    'placeholder' => 'Indiquez votre adresse',
                ]
            ])
            ->add('postal',TextType::class,[
                'label' => 'Votre Code postal ',
                'attr' => [
                    'placeholder' => 'Indiquez votre Code postal',
                ]
            ])
            ->add('city',TextType::class,[

                'label' => 'Votre Ville ',
                'attr' => [
                    'placeholder' => 'Indiquez votre Ville',
                ]
            ])
            ->add('country',CountryType::class,[
                'label' => 'Votre pays',

                'attr' => [
                    'placeholder' => 'Indiquez votre pays',
                ]
            ])
            ->add('phone',TextType::class,[
                    'label'=>'Votre Phone ',
                'attr' => [
                    'placeholder' => 'Indiquez votre Numero de telephone',
                ]
            ])
            ->add('submit', SubmitType::class, [
                'label' => "Sauvgarder ",
                'attr' => ['class' => 'btn btn-success']
            ])

        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Address::class,
        ]);
    }
}
