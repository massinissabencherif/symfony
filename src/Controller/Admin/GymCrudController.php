<?php

namespace App\Controller\Admin;

use App\Entity\Gym;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\NumberField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class GymCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Gym::class;
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->hideOnForm();
        yield TextField::new('name', 'Nom');
        yield TextField::new('address', 'Adresse');
        yield TextField::new('city', 'Ville');
        yield IntegerField::new('capacity', 'Capacité');
        yield NumberField::new('lat', 'Latitude')->hideOnIndex();
        yield NumberField::new('lon', 'Longitude')->hideOnIndex();
    }
}
