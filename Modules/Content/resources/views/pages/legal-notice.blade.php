<x-layouts.app title="Mentions légales & confidentialité" description="Mentions légales et politique de confidentialité d’Atelier Dorée.">
    <div class="mx-auto max-w-7xl px-4 pb-30 pt-16 md:px-8 md:pt-24">
        <header class="max-w-2xl">
            <p class="text-sm font-medium uppercase tracking-[0.2em] text-caramel-dark">Informations légales</p>
            <h1 class="mt-3 font-serif text-h1 text-roast">Mentions légales & confidentialité</h1>
            <p class="mt-5 text-sm text-roast-soft">Projet de démonstration (portfolio) : l’entreprise et les coordonnées ci-dessous sont fictives.</p>
        </header>

        <div class="prose-bakery mt-14">
            <h2>Éditeur du site</h2>
            <p>
                Atelier Dorée — boulangerie-pâtisserie artisanale (entreprise fictive).<br>
                {{ $contact['address'] ?? '' }}, {{ $contact['postcode'] ?? '' }} {{ $contact['city'] ?? '' }}<br>
                Téléphone : {{ $contact['phone'] ?? '' }} · E-mail : {{ $contact['email'] ?? '' }}
            </p>

            <h2>Hébergement</h2>
            <p>Le site est hébergé par Render (centre de données de Francfort, Union européenne) ; la base de données par Aiven (Amsterdam, Union européenne).</p>

            <h2>Propriété intellectuelle</h2>
            <p>Les textes et éléments graphiques de ce site sont protégés. Toute reproduction sans autorisation est interdite. Les photographies de produits sont publiées sous licence libre par leurs auteurs (voir ci-dessous).</p>

            @php($credits = is_file(public_path('images/products/credits.json')) ? json_decode(file_get_contents(public_path('images/products/credits.json')), true) : [])
            @if ($credits)
                <h2 id="credits-photos">Crédits photos</h2>
                <p>Photographies issues de Wikimedia Commons, recadrées et compressées pour le site.</p>
                <ul>
                    @foreach ($credits as $credit)
                        <li>
                            {{ $credit['product'] }} :
                            <a href="{{ $credit['page'] }}" rel="noopener">{{ $credit['artist'] }}</a>,
                            @if ($credit['licenseUrl'])
                                <a href="{{ $credit['licenseUrl'] }}" rel="noopener license">{{ $credit['license'] }}</a>
                            @else
                                {{ $credit['license'] }}
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif

            <h2 id="confidentialite">Données personnelles</h2>
            <p>
                Nous collectons uniquement les informations nécessaires pour traiter vos commandes en click and collect,
                vos demandes de gâteaux sur mesure et vos messages : nom, adresse e-mail et numéro de téléphone.
                Ces données ne sont ni vendues ni cédées à des tiers.
            </p>
            <p>
                Les messages de contact sont conservés 12 mois, les commandes 3 ans (obligations comptables).
                Conformément au RGPD, vous pouvez demander l’accès, la rectification ou la suppression de vos données
                en écrivant à {{ $contact['email'] ?? '' }}.
            </p>

            <h2>Cookies et stockage local</h2>
            <p>
                Le site n’utilise aucun cookie publicitaire ni outil de suivi. Un cookie de session technique est nécessaire au panier
                et à la sécurité des formulaires. Les produits pour lesquels vous demandez « Me prévenir » sont gardés dans le stockage
                local de votre navigateur, sans jamais nous être transmis.
            </p>

            <h2>Carte</h2>
            <p>La carte de la page d’accueil est fournie par OpenStreetMap (© contributeurs OpenStreetMap).</p>
        </div>
    </div>
</x-layouts.app>
