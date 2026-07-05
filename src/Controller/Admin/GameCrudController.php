<?php

namespace App\Controller\Admin;

use App\Entity\Game;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class GameCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Game::class;
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->hideOnForm();
        yield AssociationField::new('homeTeam', 'Équipe domicile');
        yield AssociationField::new('awayTeam', 'Équipe extérieure');
        yield AssociationField::new('gym', 'Gymnase');
        yield AssociationField::new('competition', 'Compétition');
        yield DateTimeField::new('playedAt', 'Date du match');
        yield TextField::new('status', 'Statut');
        yield IntegerField::new('homeScore', 'Score domicile')->hideOnIndex();
        yield IntegerField::new('awayScore', 'Score extérieur')->hideOnIndex();
    }
}
