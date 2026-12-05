<?php

namespace Modules\Content\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Content\Models\Testimonial;
use Modules\Content\Services\SettingService;

class ContentSeeder extends Seeder
{
    public function run(SettingService $settings): void
    {
        $settings->set('contact', [
            'address' => '14 rue des Fournils',
            'postcode' => '69002',
            'city' => 'Lyon',
            'phone' => '04 78 00 12 34',
            'email' => 'bonjour@atelier-doree.test',
            'lat' => 45.7578,
            'lng' => 4.8320,
        ]);

        $settings->set('socials', [
            'instagram' => 'https://instagram.com/',
            'facebook' => 'https://facebook.com/',
        ]);

        $settings->set('story', [
            'title' => 'Une boulangerie qui se regarde travailler',
            'quote' => 'Chaque matin à quatre heures, le levain se réveille avant nous. Nous pétrissons lentement, laissons la pâte reposer toute la nuit et cuisons au feu de bois de chêne, parce que le bon pain ne se presse pas.',
            'body' => 'Atelier Dorée est né d’une envie simple : rendre visible le travail du fournil. Ici, pas de vitrine figée : vous voyez ce qui cuit, ce qui sort et ce qu’il reste, en direct. Nos farines viennent de moulins à moins de cent kilomètres, notre beurre est AOP Charentes-Poitou et nos fruits suivent les saisons.',
            'founded' => 2019,
        ]);

        $reviews = [
            ['Claire M.', 'La baguette tradition est la meilleure du quartier, et j’adore voir sur le site quand une fournée sort : j’arrive toujours au bon moment.', 5],
            ['Thomas R.', 'Le fraisier commandé pour l’anniversaire de ma fille était sublime. Équipe adorable et de très bon conseil.', 5],
            ['Sophie L.', 'Croissants feuilletés comme il faut, beurre qu’on sent vraiment. La réservation en ligne m’évite la queue du dimanche.', 5],
            ['Mehdi A.', 'Pain de campagne au levain incroyable, il se garde trois jours sans problème. Une vraie boulangerie artisanale.', 5],
            ['Julie P.', 'Le Paris-Brest est une tuerie, praliné maison et pas trop sucré. Je recommande les yeux fermés.', 4],
        ];

        foreach ($reviews as $position => [$author, $text, $rating]) {
            Testimonial::query()->updateOrCreate(
                ['author' => $author],
                ['text' => $text, 'rating' => $rating, 'is_published' => true, 'position' => $position],
            );
        }
    }
}
