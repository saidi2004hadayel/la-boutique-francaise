<?php

namespace App\Controller\Admin;

use App\Entity\Header;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextEditorField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;


class HeaderCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Header::class;
    }


    public function configureFields(string $pageName): iterable
    {
        $required =true;
        if($pageName == 'edit'){

            $required=false;
        }
        return [

            TextField::new('Title','Titre'),
            TextareaField::new('content','Contenu'),
            TextField::new('buttonTitle','Titre du bouton'),
            TextField::new('buttonLink','url du bouton'),
            ImageField::new('illustration')->setLabel('Image de fond de header jpg')->setHelp('Image de fond ')->setUploadedFileNamePattern('[year]-[month]-[day]-[contenthash].[extension]')->setBasePath('/uploads')->setUploadDir('public/uploads')->setRequired($required),
        ];
    }

}
