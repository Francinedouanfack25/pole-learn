<?php

namespace App\DataFixtures;

use App\Entity\Category;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class CategoryFixtures extends Fixture
{
    private array $categories = [
        'Pole dance' => 'Les mouvements et techniques autour de la barre.',
        'Pole flow' => 'La fluidité et les transitions entre les mouvements.',
        'Souplesse' => 'La mobilité et la souplesse pour enrichir sa pratique.',
        'Chorégraphie' => 'La création et l’apprentissage d’enchaînements.',
        'Yoga' => 'La pratique du yoga pour développer mobilité et équilibre.',
    ];

    public function load(ObjectManager $manager): void
    {
        // Chaque nom de catégorie est associé à sa description.
        foreach ($this->categories as $name => $description) {
            $category = new Category();

            $category
                ->setName($name)
                ->setDescription($description);

            // Prépare l’insertion de cette catégorie.
            $manager->persist($category);
        }

        // Enregistre toutes les catégories préparées.
        $manager->flush();
    }
}
