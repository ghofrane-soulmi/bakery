@props(['product'])

{{-- Live availability badge: initial value from the server, then kept fresh by StockUpdated events (oven.js). --}}
<span x-data="availability(@js($product->hashid), {{ (int) $product->available_quantity }})"
      {{ $attributes->class('badge') }}
      :class="quantity === 0 ? 'badge-soldout' : (quantity < 5 ? 'bg-ember/10 text-ember' : 'bg-sage/15 text-sage')"
      aria-live="polite">
    <span x-text="quantity === 0 ? 'Épuisé' : (quantity < 5 ? `Plus que ${quantity}` : `${quantity} disponibles`)">
        @if ($product->available_quantity === 0)
            Épuisé
        @elseif ($product->isLowStock())
            Plus que {{ $product->available_quantity }}
        @else
            {{ $product->available_quantity }} disponibles
        @endif
    </span>
</span>
