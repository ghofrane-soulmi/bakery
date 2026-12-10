<?php

use Modules\Catalog\Models\Product;

it('falls back to the photo shipped with the code when none was uploaded', function () {
    $product = Product::factory()->create(['slug' => 'croissant-pur-beurre']);

    expect($product->coverUrl())->toBe(asset('images/products/croissant-pur-beurre.webp'))
        ->and($product->coverUrl('thumb'))->toBe($product->defaultPhotoUrl());
});

it('keeps the placeholder when there is no photo at all', function () {
    $product = Product::factory()->create(['slug' => 'produit-sans-photo']);

    expect($product->coverUrl())->toBeNull();
});

it('credits every shipped photo on the legal page', function () {
    $credits = json_decode(file_get_contents(public_path('images/products/credits.json')), true);
    $photos = glob(public_path('images/products/*.webp'));

    expect($credits)->toHaveCount(count($photos));

    $this->get(route('content.pages.legal-notice'))
        ->assertOk()
        ->assertSee('Crédits photos')
        ->assertSee($credits[0]['license']);
});
