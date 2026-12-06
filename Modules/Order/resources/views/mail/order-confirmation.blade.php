<x-mail::message>
# Merci {{ $order->customer->name }} !

Votre commande **{{ $order->number }}** est bien enregistrée. Nous la préparons pour votre passage.

**Retrait :** {{ $order->pickupLabel() }}
**Adresse :** {{ $contact['address'] ?? '' }}, {{ $contact['postcode'] ?? '' }} {{ $contact['city'] ?? '' }}

<x-mail::table>
| Produit | Qté | Total |
|:--------|:---:|------:|
@foreach ($order->items as $item)
| {{ $item->product->name }} | {{ $item->quantity }} | {{ \Illuminate\Support\Number::currency($item->lineTotal(), 'EUR', 'fr') }} |
@endforeach
| **Total** | | **{{ \Illuminate\Support\Number::currency($order->total, 'EUR', 'fr') }}** |
</x-mail::table>

Le paiement se fait en boutique, au retrait.

<x-mail::button :url="$url" color="success">
Voir ma commande
</x-mail::button>

Un empêchement ? Appelez-nous au {{ $contact['phone'] ?? '' }} au moins deux heures avant votre créneau.

À très vite,<br>
L’équipe d’Atelier Dorée
</x-mail::message>
