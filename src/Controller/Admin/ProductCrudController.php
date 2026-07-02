<?php

namespace App\Controller\Admin;

use App\Entity\Product;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\NumberField;
use EasyCorp\Bundle\EasyAdminBundle\Field\SlugField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextEditorField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class ProductCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Product::class;
    }
    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Product')
            ->setEntityLabelInPlural('Products');
    }




    public function configureFields(string $pageName): iterable
    {
        $required =true;
        if($pageName == 'edit'){

            $required=false;
        }
        return [
            TextField::new('name')->setLabel('Nom de produit '),
            BooleanField::new('isHomePage')->setLabel('Produit a la une')->setHelp("vous permet d'afficher un produit sur la home page " ),
            SlugField::new('slug')->setLabel('URL slug')->setTargetFieldName('name')->setHelp('URL slug genere automatiquement'),
            TextEditorField::new('description')->setLabel('Description')->setHelp('Description'),
            ImageField::new('illustration')->setLabel('Image')->setHelp('Image de produit ')->setUploadedFileNamePattern('[year]-[month]-[day]-[contenthash].[extension]')->setBasePath('/uploads')->setUploadDir('public/uploads')->setRequired($required),
            NumberField::new('price')->setLabel('Prix')->setHelp('Prix du produit sans euro'),
            ChoiceField::new('tva')->setLabel('TVA')->setChoices([
                '5.5%' => '5.5',
                '10%' => '10',
                '20%' => '20',
                ]),
            AssociationField::new('category','categories associes'),
            NumberField::new('stock')->setLabel('Stock'),
            TextField::new('stockStatus')->setLabel('Statut')->onlyOnIndex(),




            ];
    }

}
