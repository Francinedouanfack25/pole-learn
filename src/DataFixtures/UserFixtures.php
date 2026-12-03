<?php

namespace App\DataFixtures;

use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserFixtures extends Fixture
{
    public function __construct(
        private readonly UserPasswordHasherInterface $hasher
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('fr_FR');

        // Crée quinze membres pour tester les fonctionnalités du site.
        for ($i = 1; $i <= 15; $i++) {
            $user = new User();

            $user
                ->setFirstName($faker->firstName())
                ->setLastName($faker->lastName())
                ->setEmail('membre' . $i . '@pole-learn.com')
                ->setImageName(null)
                ->setCreatedAt(new \DateTimeImmutable())
                ->setUpdatedAt(new \DateTimeImmutable())
                ->setLastLogAt(null)
                ->setIsDisabled(false)
                ->setRoles(['ROLE_USER']);

            // Le mot de passe enregistré en base est haché.
            $user->setPassword(
                $this->hasher->hashPassword($user, 'password')
            );

            $manager->persist($user);
        }

        $manager->flush();

        // Crée un compte administrateur de démonstration.
        $admin = new User();

        $admin
            ->setFirstName('Francine')
            ->setLastName('Admin')
            ->setEmail('admin@pole-learn.com')
            ->setImageName(null)
            ->setCreatedAt(new \DateTimeImmutable())
            ->setUpdatedAt(new \DateTimeImmutable())
            ->setLastLogAt(null)
            ->setIsDisabled(false)
            ->setRoles(['ROLE_ADMIN']);

        $admin->setPassword(
            $this->hasher->hashPassword($admin, 'Password')
        );

        $manager->persist($admin);
        $manager->flush();
    }
}