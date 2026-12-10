<?php

namespace App\DataFixtures;

use App\Entity\Region;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        // Начальные острова для выбора в форме находки.
        foreach (['Стартовый остров', 'Забытый остров', 'Ледяной остров', 'Огненный остров', 'Черепашьи острова'] as $name) {
            $region = new Region();
            $region->setName($name);
            $manager->persist($region);
        }

        $manager->flush();
    }
}
