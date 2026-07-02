<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\SearchType as SearchInputType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class SearchType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('query', SearchInputType::class, [
                'label' => false,
                'attr' => [
                    'placeholder' => 'Rechercher un produit...',
                    'class' => 'form-control rounded-pill',
                ],
                'required' => false,
            ])
            ->add('submit', SubmitType::class, [
                'label' => '🔍',
                'attr' => [
                    'class' => 'btn btn-outline-primary rounded-pill',
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'method' => 'GET',
            'csrf_protection' => false,
        ]);
    }
}
