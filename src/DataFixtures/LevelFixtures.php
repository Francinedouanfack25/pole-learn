<?php

namespace App\DataFixtures;

use App\Entity\Level;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class LevelFixtures extends Fixture
{
    private array $levels = [
        'Débutant' => 'Aucune expérience en pole dance nécessaire.',
        'Intermédiaire' => 'Connaître les mouvements fondamentaux de pole dance.',
        'Tous niveaux' => 'Les exercices proposent plusieurs niveaux de difficulté.',
    ];
    public function load(ObjectManager $manager): void
    {
        foreach ($this->levels as $name => $prerequis) {
            $level = new Level();
            $level
                ->setName($name)
                ->setPrerequis($prerequis);

            $manager->persist($level);
        }
        $manager->flush();
    }
}
