<x-mail::message>
# Merci {{ $request->customer->name }} !

Votre demande de gâteau sur mesure est bien arrivée au fournil. Nous l’étudions et revenons vers vous **sous 48 heures** avec un devis.

<x-mail::panel>
**Occasion :** {{ $request->occasion }}
**Nombre de parts :** {{ $request->servings }}
**Date souhaitée :** {{ ucfirst($request->desired_date->translatedFormat('l j F Y')) }}
@if ($request->flavors)
**Saveurs :** {{ $request->flavors }}
@endif
@if ($request->budget)
**Budget :** {{ \Illuminate\Support\Number::currency($request->budget, 'EUR', 'fr') }}
@endif
</x-mail::panel>

Une idée à ajouter ? Répondez simplement à cet e-mail.

À très vite,<br>
L’équipe d’Atelier Dorée
</x-mail::message>
