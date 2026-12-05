<?php

namespace Modules\Catalog\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Modules\Catalog\Models\Category;
use Modules\Catalog\Models\Product;

/** 4 categories and 24 realistic products with French bakery prices. */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->catalog() as $position => $category) {
            $model = Category::query()->updateOrCreate(
                ['slug' => Str::slug($category['name'])],
                ['name' => $category['name'], 'description' => $category['description'], 'position' => $position, 'is_active' => true],
            );

            foreach ($category['products'] as [$name, $price, $minutes, $short, $ingredients, $allergens, $featured]) {
                Product::query()->updateOrCreate(
                    ['slug' => Str::slug($name)],
                    [
                        'category_id' => $model->id,
                        'name' => $name,
                        'price' => $price,
                        'baking_minutes' => $minutes,
                        'short_description' => $short,
                        'description' => $short.' Façonné chaque matin dans notre fournil, sans conservateur ni additif.',
                        'ingredients' => $ingredients,
                        'allergens' => $allergens,
                        'is_featured' => $featured,
                        'is_active' => true,
                    ],
                );
            }
        }
    }

    /** @return array<int, array{name: string, description: string, products: array<int, array{0: string, 1: float, 2: int, 3: string, 4: string, 5: array<int, string>, 6: bool}>}> */
    private function catalog(): array
    {
        return [
            [
                'name' => 'Pains',
                'description' => 'Levain naturel, fermentation lente et farines de meuniers locaux.',
                'products' => [
                    ['Baguette tradition', 1.30, 22, 'Croûte craquante, mie alvéolée et parfum de noisette.', 'Farine de blé T65 Label Rouge, eau, levain, sel de Guérande, levure.', ['gluten'], true],
                    ['Pain de campagne', 3.90, 45, 'Grosse miche au levain, mie dense et légèrement acidulée.', 'Farine de blé T80, farine de seigle, eau, levain, sel.', ['gluten'], false],
                    ['Pain complet', 3.40, 40, 'Riche en fibres, au goût franc de blé entier.', 'Farine de blé complète T150, eau, levain, sel.', ['gluten'], false],
                    ['Pain aux céréales', 4.20, 40, 'Graines de lin, tournesol et sésame torréfiées.', 'Farine de blé T80, graines de lin, tournesol, sésame, eau, levain, sel.', ['gluten', 'sesame'], false],
                    ['Ficelle au seigle', 1.60, 20, 'Fine et croustillante, parfaite avec les huîtres.', 'Farine de seigle, farine de blé, eau, levain, sel.', ['gluten'], false],
                    ['Fougasse aux olives', 3.20, 25, 'Huile d’olive, olives de Nyons et romarin.', 'Farine de blé, olives noires, huile d’olive, romarin, eau, sel, levure.', ['gluten'], false],
                ],
            ],
            [
                'name' => 'Viennoiseries',
                'description' => 'Pur beurre AOP Charentes-Poitou, feuilletage tourné à la main.',
                'products' => [
                    ['Croissant pur beurre', 1.40, 18, 'Feuilletage aérien et doré, beurre AOP.', 'Farine de blé, beurre AOP, lait, sucre, œufs, levure, sel.', ['gluten', 'milk', 'eggs'], true],
                    ['Pain au chocolat', 1.60, 18, 'Deux barres de chocolat noir 64 % dans un feuilletage croustillant.', 'Farine de blé, beurre AOP, chocolat noir 64 %, lait, sucre, œufs, levure, sel.', ['gluten', 'milk', 'eggs', 'soy'], true],
                    ['Pain aux raisins', 1.90, 20, 'Crème pâtissière vanillée et raisins macérés au rhum.', 'Farine de blé, beurre, crème pâtissière, raisins secs, rhum, œufs, lait, sucre.', ['gluten', 'milk', 'eggs'], false],
                    ['Chausson aux pommes', 2.10, 25, 'Compote maison de pommes du Limousin.', 'Pâte feuilletée pur beurre, pommes, sucre, citron, vanille.', ['gluten', 'milk', 'eggs'], false],
                    ['Brioche feuilletée', 2.40, 25, 'Le moelleux de la brioche, le croustillant du feuilletage.', 'Farine de blé, beurre, œufs, lait, sucre, levure, sel.', ['gluten', 'milk', 'eggs'], false],
                    ['Croissant aux amandes', 2.30, 15, 'Croissant de la veille garni de crème d’amande.', 'Croissant, crème d’amande, amandes effilées, sucre glace.', ['gluten', 'milk', 'eggs', 'nuts'], false],
                ],
            ],
            [
                'name' => 'Gâteaux',
                'description' => 'Grands entremets à partager, sur commande ou en vitrine.',
                'products' => [
                    ['Fraisier entier', 32.00, 30, 'Génoise, crème mousseline vanille et fraises Gariguette.', 'Fraises, génoise, crème mousseline, beurre, œufs, sucre, vanille, pâte d’amande.', ['gluten', 'milk', 'eggs', 'nuts'], true],
                    ['Paris-Brest', 28.00, 35, 'Pâte à choux et praliné noisette maison.', 'Pâte à choux, crème mousseline praliné, noisettes, amandes, beurre, œufs, lait.', ['gluten', 'milk', 'eggs', 'nuts'], false],
                    ['Forêt-noire', 30.00, 35, 'Biscuit chocolat, chantilly et griottes à la liqueur de kirsch.', 'Chocolat, crème, griottes, kirsch, farine, œufs, sucre, beurre.', ['gluten', 'milk', 'eggs', 'soy'], false],
                    ['Tarte Tatin', 24.00, 45, 'Pommes caramélisées au beurre salé, pâte brisée maison.', 'Pommes, caramel au beurre salé, pâte brisée, sucre.', ['gluten', 'milk'], false],
                    ['Flan pâtissier', 18.00, 50, 'Généreux et tremblotant, vanille de Madagascar.', 'Lait, œufs, sucre, vanille, crème, pâte brisée.', ['gluten', 'milk', 'eggs'], false],
                    ['Gâteau basque', 22.00, 45, 'Crème pâtissière parfumée au rhum, pâte sablée épaisse.', 'Farine, beurre, œufs, sucre, poudre d’amande, crème pâtissière, rhum.', ['gluten', 'milk', 'eggs', 'nuts'], false],
                ],
            ],
            [
                'name' => 'Pâtisseries',
                'description' => 'Pâtisseries individuelles de saison.',
                'products' => [
                    ['Tarte aux fraises', 4.90, 25, 'Sablé breton, crème vanille et fraises fraîches.', 'Fraises, sablé breton, crème pâtissière vanille, beurre, œufs, sucre.', ['gluten', 'milk', 'eggs'], true],
                    ['Éclair au chocolat', 3.80, 30, 'Choux croustillant et crème onctueuse au chocolat noir.', 'Pâte à choux, crème pâtissière chocolat, glaçage chocolat, œufs, lait, beurre.', ['gluten', 'milk', 'eggs', 'soy'], true],
                    ['Mille-feuille', 4.50, 30, 'Feuilletage caramélisé et crème diplomate vanille.', 'Pâte feuilletée, crème pâtissière, crème fouettée, vanille, sucre.', ['gluten', 'milk', 'eggs'], false],
                    ['Tartelette citron meringuée', 4.20, 20, 'Crème citron acidulée, meringue italienne flambée.', 'Citrons, sucre, œufs, beurre, pâte sucrée, meringue.', ['gluten', 'milk', 'eggs'], false],
                    ['Religieuse café', 4.30, 30, 'Deux choux garnis d’une crème au café d’Éthiopie.', 'Pâte à choux, crème pâtissière café, fondant, beurre, œufs, lait.', ['gluten', 'milk', 'eggs'], false],
                    ['Macaron framboise', 2.20, 15, 'Coque croquante, cœur de ganache framboise.', 'Poudre d’amande, sucre, blancs d’œufs, framboises, chocolat blanc, crème.', ['milk', 'eggs', 'nuts'], false],
                ],
            ],
        ];
    }
}
