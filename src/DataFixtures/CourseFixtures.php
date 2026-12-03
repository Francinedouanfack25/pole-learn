<?php

namespace App\DataFixtures;

use App\Entity\Category;
use App\Entity\Level;
use App\Entity\Course;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Faker\Factory;
use Override;
use Symfony\Component\String\Slugger\SluggerInterface;

class CourseFixtures extends Fixture implements DependentFixtureInterface
{
    private array $images = [
        'Pole dance' => 'pole dance.jpg',
        'Pole flow' => 'pole flow.jpg',
        'Souplesse' => 'souplesse.jpg',
        'Chorégraphie' => 'choregraphie.jpg',
        'Yoga' => 'yoga.jpg',
    ];
    public function __construct(
        private readonly SluggerInterface $slugger
    ) {}
    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('fr_FR');
        $categories = $manager->getRepository(Category::class)->findAll();
        $levels = $manager->getRepository(Level::class)->findAll();
        for ($i = 1; $i <= 15; $i++) {
            $category = $faker->randomElement($categories);
            $level = $faker->randomElement($levels);
            $course = new Course();
            $course
                ->setName($category->getName() . ' - parcours ' . $i)
                ->setSmallDescription('Une formation de ' . $category->getName() .  ' pour progresser à ton rythme.')
                ->setFullDescription($faker->paragraphs(3, true))
                ->setDuration($faker->randomElement(['45 min', '1h30', '2 h']))
                ->setPrice(
                    number_format($faker->randomFloat(2, 25, 95), 2, '.', '')
                )
                ->setCreatedAt(
                    \DateTimeImmutable::createFromMutable(
                        $faker->dateTimeBetween('-30 days', 'now')
                    )
                )
                ->setUpdatedAt(new \DateTimeImmutable())
                ->setIsPublished($faker->boolean(90))
                ->setCategory($category)
                ->setLevel($level)
                ->setImage($this->images[$category->getName()]);
            $course->setSlug(
                $this->slugger
                    ->slug($course->getName())
                    ->lower()
                    ->toString()
            );
            $manager->persist($course);
        }

        $manager->flush();
    }
    #[Override]
    public function getDependencies(): array
    {
        return [
            CategoryFixtures::class,
            LevelFixtures::class,
        ];
    }
}
