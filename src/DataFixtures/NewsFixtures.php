<?php

namespace App\DataFixtures;

use App\Entity\News;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;
use Symfony\Component\String\Slugger\SluggerInterface;

class NewsFixtures extends Fixture implements FixtureGroupInterface
{
    private array $titles = [
        'Bienvenue sur Pole Learn',
        'Découvrir la pole dance',
        'Une nouvelle formation de pole flow',
        'Rencontre avec notre équipe',
        'Les coulisses du studio',
        'Préparer sa première séance',
        'Progresser à son rythme',
        'La souplesse au quotidien',
        'Trouver son équilibre avec le yoga',
        'Créer sa première chorégraphie',
        'Célébrer les petits progrès',
        'Les prochaines formations du studio',
    ];

    public function __construct(
        private readonly SluggerInterface $slugger
    ) {}

    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('fr_FR');

        foreach ($this->titles as $title) {
            $news = new News();

            $news
                ->setName($title)
                ->setContent($faker->paragraphs(3, true))
                ->setCreatedAt(
                    \DateTimeImmutable::createFromMutable(
                        $faker->dateTimeBetween('-30 days', 'now')
                    )
                )
                ->setUpdatedAt(null)
                ->setImage(null)
                ->setIsPublished(true);

            $news->setSlug(
                $this->slugger
                    ->slug($news->getName())
                    ->lower()
                    ->toString()
            );

            $manager->persist($news);
        }

        $manager->flush();
    }

    public static function getGroups(): array
    {
        return ['news'];
    }
}