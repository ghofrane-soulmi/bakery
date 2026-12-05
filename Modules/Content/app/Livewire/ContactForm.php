<?php

namespace Modules\Content\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Modules\Content\Services\ContactService;

/** Contact form: validated, honeypot-protected and rate limited (3 messages per minute per IP). */
class ContactForm extends Component
{
    public const MAX_ATTEMPTS = 3;

    #[Validate('required|string|min:2|max:100', as: 'nom')]
    public string $name = '';

    #[Validate('required|email:rfc|max:255', as: 'e-mail')]
    public string $email = '';

    #[Validate('required|string|min:10|max:2000', as: 'message')]
    public string $message = '';

    /** Honeypot: hidden from humans, bots fill it in. */
    public string $website = '';

    public bool $sent = false;

    public function submit(ContactService $contact): void
    {
        $this->name = trim($this->name);
        $this->email = trim($this->email);
        $this->message = trim($this->message);

        $data = $this->validate();

        if ($this->website !== '') {
            // Pretend everything went fine so the bot learns nothing.
            $this->finish();

            return;
        }

        $key = 'contact-form:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $this->addError('message', 'Vous avez envoyé plusieurs messages. Merci de réessayer dans '.RateLimiter::availableIn($key).' secondes.');

            return;
        }

        RateLimiter::hit($key, 60);

        $contact->createMessage($data);

        $this->finish();
    }

    private function finish(): void
    {
        $this->reset('name', 'email', 'message', 'website');
        $this->sent = true;
    }

    public function render(): View
    {
        return view('content::livewire.contact-form');
    }
}
