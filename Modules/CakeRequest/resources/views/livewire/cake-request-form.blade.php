<div>
    @if ($sent)
        <div class="rounded-3xl bg-flour p-10 text-center" role="status">
            <p class="font-serif text-h2 text-roast">Demande envoyée.</p>
            <p class="mx-auto mt-4 max-w-md text-roast-soft">Un e-mail de confirmation est en route. Notre pâtissière revient vers vous sous 48 heures avec un devis.</p>
            <button type="button" wire:click="$set('sent', false)" class="link-notify mt-8 text-sm">Faire une autre demande</button>
        </div>
    @else
        <form wire:submit="submit" class="space-y-14" novalidate>
            <fieldset class="space-y-6">
                <legend class="font-serif text-h3 text-roast"><span class="text-caramel">1.</span> Votre gâteau</legend>

                <div class="grid gap-6 sm:grid-cols-2">
                    <div>
                        <label for="cake-occasion" class="text-sm font-medium text-roast">Occasion</label>
                        <input id="cake-occasion" type="text" list="cake-occasions" wire:model.blur="occasion" maxlength="100" class="field" placeholder="Anniversaire, mariage…" @error('occasion') aria-invalid="true" @enderror>
                        <datalist id="cake-occasions">
                            @foreach (['Anniversaire', 'Mariage', 'Baptême', 'Communion', 'Fiançailles', 'Départ', 'Fête d’entreprise'] as $o)
                                <option value="{{ $o }}">
                            @endforeach
                        </datalist>
                        @error('occasion') <p class="mt-2 text-sm text-ember">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="cake-servings" class="text-sm font-medium text-roast">Nombre de parts <span class="font-normal text-roast-soft">(4 à 60)</span></label>
                        <input id="cake-servings" type="number" min="4" max="60" wire:model.blur="servings" class="field" @error('servings') aria-invalid="true" @enderror>
                        @error('servings') <p class="mt-2 text-sm text-ember">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="cake-date" class="text-sm font-medium text-roast">Pour le</label>
                        <input id="cake-date" type="date" min="{{ $this->minDate() }}" wire:model.blur="desired_date" class="field" @error('desired_date') aria-invalid="true" @enderror>
                        @error('desired_date') <p class="mt-2 text-sm text-ember">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="cake-budget" class="text-sm font-medium text-roast">Budget indicatif <span class="font-normal text-roast-soft">(facultatif)</span></label>
                        <div class="relative">
                            <input id="cake-budget" type="text" inputmode="decimal" wire:model.blur="budget" class="field pe-10" placeholder="80" @error('budget') aria-invalid="true" @enderror>
                            <span class="pointer-events-none absolute right-4 top-1/2 mt-1 -translate-y-1/2 text-roast-soft">€</span>
                        </div>
                        @error('budget') <p class="mt-2 text-sm text-ember">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label for="cake-flavors" class="text-sm font-medium text-roast">Saveurs & envies <span class="font-normal text-roast-soft">(facultatif)</span></label>
                    <input id="cake-flavors" type="text" wire:model.blur="flavors" maxlength="255" class="field" placeholder="Chocolat noir et framboise, sans fruits à coque…">
                    @error('flavors') <p class="mt-2 text-sm text-ember">{{ $message }}</p> @enderror
                </div>

                {{-- Photo de référence --}}
                <div x-data="{ dragging: false }">
                    <p class="text-sm font-medium text-roast">Une photo d’inspiration ? <span class="font-normal text-roast-soft">(JPG, PNG ou WebP, 5 Mo max.)</span></p>
                    <label for="cake-image"
                           @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false" @drop.prevent="dragging = false"
                           :class="dragging ? 'border-caramel bg-caramel/5' : 'border-roast/20'"
                           class="mt-2 flex cursor-pointer items-center gap-5 rounded-2xl border border-dashed p-5 transition-colors hover:border-caramel">
                        @if ($image && ! $errors->has('image'))
                            <img src="{{ $image->temporaryUrl() }}" alt="Aperçu de votre photo" class="size-20 rounded-xl object-cover">
                            <span class="text-sm text-roast">{{ $image->getClientOriginalName() }} <span class="block text-roast-soft">Cliquer pour changer</span></span>
                        @else
                            <span class="grid size-20 place-items-center rounded-xl bg-flour text-caramel" aria-hidden="true">
                                <svg class="size-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909M3.75 21h16.5A2.25 2.25 0 0 0 22.5 18.75V5.25A2.25 2.25 0 0 0 20.25 3H3.75A2.25 2.25 0 0 0 1.5 5.25v13.5A2.25 2.25 0 0 0 3.75 21Z"/></svg>
                            </span>
                            <span class="text-sm text-roast-soft">Glissez une image ici ou <span class="text-caramel-dark underline">parcourez</span></span>
                        @endif
                        <span wire:loading wire:target="image" class="ms-auto text-sm text-roast-soft">Envoi…</span>
                        <input id="cake-image" type="file" wire:model="image" accept="image/jpeg,image/png,image/webp" class="sr-only">
                    </label>
                    @error('image') <p class="mt-2 text-sm text-ember">{{ $message }}</p> @enderror
                </div>
            </fieldset>

            <fieldset class="space-y-6">
                <legend class="font-serif text-h3 text-roast"><span class="text-caramel">2.</span> Pour vous recontacter</legend>
                <div class="grid gap-6 sm:grid-cols-3">
                    <div>
                        <label for="cake-name" class="text-sm font-medium text-roast">Nom</label>
                        <input id="cake-name" type="text" wire:model.blur="name" autocomplete="name" class="field" @error('name') aria-invalid="true" @enderror>
                        @error('name') <p class="mt-2 text-sm text-ember">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="cake-email" class="text-sm font-medium text-roast">E-mail</label>
                        <input id="cake-email" type="email" wire:model.blur="email" autocomplete="email" class="field" @error('email') aria-invalid="true" @enderror>
                        @error('email') <p class="mt-2 text-sm text-ember">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="cake-phone" class="text-sm font-medium text-roast">Téléphone</label>
                        <input id="cake-phone" type="tel" wire:model.blur="phone" autocomplete="tel" class="field" @error('phone') aria-invalid="true" @enderror>
                        @error('phone') <p class="mt-2 text-sm text-ember">{{ $message }}</p> @enderror
                    </div>
                </div>
            </fieldset>

            <div class="absolute -left-[9999px]" aria-hidden="true">
                <label for="cake-website">Ne pas remplir</label>
                <input id="cake-website" type="text" wire:model="website" tabindex="-1" autocomplete="off">
            </div>

            @error('form') <p class="rounded-xl bg-ember/10 p-4 text-sm text-ember" role="alert">{{ $message }}</p> @enderror

            <div class="flex flex-wrap items-center gap-6">
                <button type="submit" class="btn-primary" wire:loading.attr="disabled" wire:target="submit,image">
                    <span wire:loading.remove wire:target="submit">Envoyer ma demande</span>
                    <span wire:loading wire:target="submit">Envoi…</span>
                </button>
                <p class="text-xs text-roast-soft">Réponse sous 48 h. Aucun engagement avant validation du devis.</p>
            </div>
        </form>
    @endif
</div>
