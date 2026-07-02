<?php

namespace App\Form;

use App\Entity\Address;
use App\Entity\Carrier;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class OrderType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('adresses', EntityType::class, [
                'label' => 'choisissez votre Adresses',
                'required' => true,
                'class' => Address::class,
                'expanded' => true,
                'choices' =>$options['addresses'],
                'label_html' => true,
            ])
        ;
        $builder
            ->add('carriers', EntityType::class, [
                'label' => 'choisissez votre transporteur',
                'required' => true,
                'class' => Carrier::class,
                'expanded' => true,
                'label_html' => true,
            ])
            ->add('couponCode', TextType::class, [
                'label' => 'Code promo',
                'required' => false,
                'mapped' => false,
                'attr' => [
                    'placeholder' => 'Entrez votre code promo',
                    'class' => 'form-control',
                ],
            ])

            ->add ('submit', SubmitType::class, [
                'label' => 'Valider',
                'attr' => [
                    'class' => ' w-100 btn btn-success',
                ]
            ])

        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {#sma hka ki y(rojlo addresses my5rjoloch li kayn f db kaml mais t3o hwa brk f session t3O aliha zedna fi createForm fi controller tab li fih addreses y recuperi addresses t3 user
       #hkyet null w tring re7t b fct tostring psk hna @ rhom des objets pas de string

        $resolver->setDefaults([
            'addresses' => null,
            // Configure your form options here
        ]);
    }
}
