<?php

namespace Modules\CakeRequest\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;
use Livewire\WithFileUploads;
use Modules\CakeRequest\Services\CakeRequestService;

/** US-09 — spec 4.6: occasion required, 4–60 servings, date ≥ D+3, numeric budget, jpg/png/webp ≤ 5 MB. */
class CakeRequestForm extends Component
{
    use WithFileUploads;

    public const MIN_DAYS_AHEAD = 3;

    public const MAX_ATTEMPTS = 3;

    public string $occasion = '';

    public int|string $servings = 12;

    public string $flavors = '';

    public string $desired_date = '';

    public string $budget = '';

    /** @var UploadedFile|null */
    public $image = null;

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    /** Honeypot. */
    public string $website = '';

    public bool $sent = false;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'occasion' => ['required', 'string', 'max:100'],
            'servings' => ['required', 'integer', 'between:4,60'],
            'flavors' => ['nullable', 'string', 'max:255'],
            'desired_date' => ['required', 'date', 'after_or_equal:'.$this->minDate()],
            'budget' => ['nullable', 'numeric', 'min:0', 'max:5000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^[0-9+().\s-]{8,20}$/'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'desired_date.after_or_equal' => 'Nous avons besoin d’au moins '.self::MIN_DAYS_AHEAD.' jours : choisissez une date à partir du '.now()->addDays(self::MIN_DAYS_AHEAD)->translatedFormat('j F').'.',
            'servings.between' => 'Nous réalisons des gâteaux de 4 à 60 parts.',
            'image.max' => 'La photo ne doit pas dépasser 5 Mo.',
            'image.mimes' => 'Formats acceptés : JPG, PNG ou WebP.',
            'phone.regex' => 'Le numéro de téléphone n’est pas valide.',
        ];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return ['occasion' => 'occasion', 'servings' => 'nombre de parts', 'desired_date' => 'date souhaitée', 'image' => 'photo', 'phone' => 'téléphone', 'flavors' => 'saveurs'];
    }

    public function minDate(): string
    {
        return today()->addDays(self::MIN_DAYS_AHEAD)->toDateString();
    }

    public function updatedImage(): void
    {
        $this->validateOnly('image');
    }

    public function submit(CakeRequestService $service): void
    {
        foreach (['occasion', 'flavors', 'name', 'email', 'phone', 'budget'] as $field) {
            $this->{$field} = trim($this->{$field});
        }
        $this->budget = str_replace(',', '.', $this->budget);

        $data = $this->validate();

        if ($this->website !== '') {
            $this->finish();

            return;
        }

        $key = 'cake-request:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $this->addError('form', 'Vous avez déjà envoyé plusieurs demandes. Merci de réessayer dans une minute.');

            return;
        }
        RateLimiter::hit($key, 60);

        $service->createRequest($data, $this->image);

        $this->finish();
    }

    private function finish(): void
    {
        $this->reset();
        $this->sent = true;
    }

    public function render(): View
    {
        return view('cake-request::livewire.cake-request-form');
    }
}
