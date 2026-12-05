<?php

use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Modules\Content\Livewire\ContactForm;
use Modules\Content\Models\ContactMessage;

beforeEach(fn () => RateLimiter::clear('contact-form:127.0.0.1'));

it('serves the information pages', function (string $route, string $text) {
    $this->get(route($route))->assertOk()->assertSee($text);
})->with([
    ['content.pages.about', 'Trois engagements'],
    ['content.pages.faq', 'Comment fonctionne le click and collect ?'],
    ['content.pages.legal-notice', 'Données personnelles'],
    ['content.pages.contact', 'Un mot pour le fournil'],
]);

it('stores a valid contact message', function () {
    Livewire::test(ContactForm::class)
        ->set('name', 'Camille Martin')
        ->set('email', 'Camille@Example.com ')
        ->set('message', 'Bonjour, faites-vous des pains sans gluten ?')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('sent', true)
        ->assertSet('message', '');

    expect(ContactMessage::query()->sole())
        ->name->toBe('Camille Martin')
        ->email->toBe('camille@example.com')
        ->read_at->toBeNull();
});

it('validates the contact form', function () {
    Livewire::test(ContactForm::class)
        ->set('name', 'A')
        ->set('email', 'not-an-email')
        ->set('message', 'Court')
        ->call('submit')
        ->assertHasErrors(['name' => 'min', 'email' => 'email', 'message' => 'min']);

    expect(ContactMessage::query()->count())->toBe(0);
});

it('silently drops messages that fill the honeypot', function () {
    Livewire::test(ContactForm::class)
        ->set('name', 'Bot')
        ->set('email', 'bot@example.com')
        ->set('message', 'Buy cheap things at my website now')
        ->set('website', 'https://spam.example')
        ->call('submit')
        ->assertSet('sent', true);

    expect(ContactMessage::query()->count())->toBe(0);
});

it('rate limits the contact form to three messages per minute', function () {
    $send = fn () => Livewire::test(ContactForm::class)
        ->set('name', 'Camille')
        ->set('email', 'camille@example.com')
        ->set('message', 'Un message assez long pour passer.')
        ->call('submit');

    $send()->assertSet('sent', true);
    $send()->assertSet('sent', true);
    $send()->assertSet('sent', true);
    $send()->assertHasErrors('message')->assertSet('sent', false);

    expect(ContactMessage::query()->count())->toBe(3);
});
