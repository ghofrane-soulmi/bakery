<?php

namespace Modules\Content\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Modules\Catalog\Services\CategoryService;
use Modules\Catalog\Services\ProductService;
use Modules\Content\Services\SettingService;
use Modules\Content\Services\TestimonialService;
use Modules\Order\Services\OpeningHoursService;

class PageController extends Controller
{
    public function __construct(
        private readonly ProductService $products,
        private readonly CategoryService $categories,
        private readonly TestimonialService $testimonials,
        private readonly SettingService $settings,
        private readonly OpeningHoursService $hours,
    ) {}

    public function handleShowHome(): View
    {
        $featured = $this->products->getFeaturedProducts(6);

        return view('content::pages.home', [
            'featured' => $featured,
            'marquee' => $this->products->getFeaturedProducts(12)->pluck('name')->merge(['Pain de campagne', 'Paris-Brest', 'Mille-feuille', 'Fougasse'])->unique()->values(),
            'categories' => $this->categories->listCategories(),
            'testimonials' => $this->testimonials->listPublished(),
            'story' => $this->settings->get('story', []),
            'contact' => $this->settings->get('contact', []),
            'week' => $this->hours->getWeek(),
        ]);
    }

    public function handleShowAbout(): View
    {
        return view('content::pages.about', [
            'story' => $this->settings->get('story', []),
            'testimonials' => $this->testimonials->listPublished(),
        ]);
    }

    public function handleShowFaq(): View
    {
        return view('content::pages.faq', ['faq' => $this->faq()]);
    }

    public function handleShowLegalNotice(): View
    {
        return view('content::pages.legal-notice', ['contact' => $this->settings->get('contact', [])]);
    }

    public function handleShowContact(): View
    {
        return view('content::pages.contact', [
            'contact' => $this->settings->get('contact', []),
            'socials' => $this->settings->get('socials', []),
            'week' => $this->hours->getWeek(),
        ]);
    }

    /** @return array<int, array{q: string, a: string}> */
    private function faq(): array
    {
        return [
            ['q' => 'Comment fonctionne le click and collect ?', 'a' => 'Ajoutez vos produits au panier, choisissez un créneau de retrait de 30 minutes pendant nos horaires d’ouverture, puis laissez vos coordonnées. Vous recevez un e-mail de confirmation avec votre numéro de commande. Le paiement se fait en boutique.'],
            ['q' => 'Faut-il créer un compte ?', 'a' => 'Non. Un nom, une adresse e-mail et un numéro de téléphone suffisent pour réserver.'],
            ['q' => 'Que signifie « En direct du four » ?', 'a' => 'Notre boulanger indique chaque fournée lancée et sortie depuis le fournil. Le site affiche en temps réel ce qui cuit, ce qui vient de sortir et les quantités restantes.'],
            ['q' => 'Comment être prévenu·e quand un produit sort du four ?', 'a' => 'Cliquez sur « Me prévenir » à côté d’un produit et autorisez les notifications : votre navigateur vous alerte dès que la prochaine fournée est prête, tant que l’onglet reste ouvert.'],
            ['q' => 'Puis-je commander un gâteau sur mesure ?', 'a' => 'Oui, via la page « Gâteau sur mesure », au moins trois jours à l’avance. Nous revenons vers vous avec un devis sous 48 heures.'],
            ['q' => 'Où trouver la liste des allergènes ?', 'a' => 'Chaque fiche produit détaille les ingrédients et les 14 allergènes réglementaires. En cas de doute, demandez-nous en boutique.'],
            ['q' => 'Puis-je annuler une commande ?', 'a' => 'Oui, appelez-nous au moins deux heures avant votre créneau : la commande est annulée et les produits remis en vente.'],
        ];
    }
}
