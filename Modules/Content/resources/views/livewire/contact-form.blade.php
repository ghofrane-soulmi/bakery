<div>
    @if ($sent)
        <div class="rounded-2xl bg-flour p-8" role="status">
            <p class="font-serif text-h3 text-roast">Merci, c’est bien reçu.</p>
            <p class="mt-3 text-roast-soft">Nous vous répondons sous 48 heures, souvent bien avant — entre deux fournées.</p>
            <button type="button" wire:click="$set('sent', false)" class="link-notify mt-6 text-sm">Envoyer un autre message</button>
        </div>
    @else
        <form wire:submit="submit" class="space-y-6" novalidate>
            <div class="grid gap-6 sm:grid-cols-2">
                <div>
                    <label for="contact-name" class="text-sm font-medium text-roast">Nom</label>
                    <input id="contact-name" type="text" wire:model.blur="name" autocomplete="name" required
                           class="field" @error('name') aria-invalid="true" aria-describedby="contact-name-error" @enderror>
                    @error('name') <p id="contact-name-error" class="mt-2 text-sm text-ember">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="contact-email" class="text-sm font-medium text-roast">E-mail</label>
                    <input id="contact-email" type="email" wire:model.blur="email" autocomplete="email" required
                           class="field" @error('email') aria-invalid="true" aria-describedby="contact-email-error" @enderror>
                    @error('email') <p id="contact-email-error" class="mt-2 text-sm text-ember">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label for="contact-message" class="text-sm font-medium text-roast">Message</label>
                <textarea id="contact-message" rows="6" wire:model.blur="message" required maxlength="2000"
                          class="field resize-y" @error('message') aria-invalid="true" aria-describedby="contact-message-error" @enderror></textarea>
                @error('message') <p id="contact-message-error" class="mt-2 text-sm text-ember">{{ $message }}</p> @enderror
            </div>

            {{-- Honeypot --}}
            <div class="absolute -left-[9999px]" aria-hidden="true">
                <label for="contact-website">Ne pas remplir</label>
                <input id="contact-website" type="text" wire:model="website" tabindex="-1" autocomplete="off">
            </div>

            <div class="flex flex-wrap items-center gap-6">
                <button type="submit" class="btn-primary" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="submit">Envoyer le message</span>
                    <span wire:loading wire:target="submit">Envoi…</span>
                </button>
                <p class="text-xs text-roast-soft">Vos données servent uniquement à vous répondre. <a href="{{ route('content.pages.legal-notice') }}#confidentialite" class="underline hover:text-caramel-dark">Confidentialité</a></p>
            </div>
        </form>
    @endif
</div>
