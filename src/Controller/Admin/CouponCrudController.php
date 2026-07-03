<?php

namespace App\Controller\Admin;

use App\Entity\Coupon;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\NumberField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class CouponCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Coupon::class;
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')->onlyOnIndex(),
            TextField::new('code')
                ->setLabel('Code promo')
                ->setHelp('Le code que l\'utilisateur doit saisir'),
            ChoiceField::new('type')  // Changed from 'discountType'
            ->setLabel('Type de réduction')
                ->setChoices([
                    'Pourcentage (%)' => 'percentage',
                    'Montant fixe (€)' => 'fixed',
                ]),
            NumberField::new('value')  // Changed from 'discountValue'
            ->setLabel('Valeur de la réduction')
                ->setHelp('Pourcentage ou montant fixe selon le type'),
            NumberField::new('minPurchase')
                ->setLabel('Achat minimum (€)')
                ->setHelp('Montant minimum pour utiliser ce code')
                ->setRequired(false),
            IntegerField::new('maxUses')
                ->setLabel('Utilisations max')
                ->setHelp('Nombre maximum d\'utilisations')
                ->setRequired(false),
            IntegerField::new('usedCount')
                ->setLabel('Utilisations')
                ->onlyOnIndex(),
            DateTimeField::new('expirationDate')  // Changed from 'expiresAt'
            ->setLabel('Date d\'expiration')
                ->setRequired(false),
            BooleanField::new('isActive')
                ->setLabel('Actif'),
            TextareaField::new('description')  // Added description field
            ->setLabel('Description')
                ->setRequired(false)
                ->hideOnIndex(),
        ];
    }
}
