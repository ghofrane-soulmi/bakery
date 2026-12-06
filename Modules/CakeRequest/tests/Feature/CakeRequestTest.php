<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\CakeRequest\Enums\CakeRequestStatus;
use Modules\CakeRequest\Filament\Resources\CakeRequests\Pages\ListCakeRequests;
use Modules\CakeRequest\Filament\Resources\CakeRequests\Pages\ViewCakeRequest;
use Modules\CakeRequest\Livewire\CakeRequestForm;
use Modules\CakeRequest\Mail\CakeRequestReceivedMail;
use Modules\CakeRequest\Models\CakeRequest;
use Modules\CakeRequest\Services\CakeRequestService;
use Modules\User\Models\User;

beforeEach(function () {
    Storage::fake('local');
    Mail::fake();
    RateLimiter::clear('cake-request:127.0.0.1');

    $this->fill = fn ($component) => $component
        ->set('occasion', 'Anniversaire')
        ->set('servings', 20)
        ->set('flavors', 'Chocolat noir, framboise')
        ->set('desired_date', today()->addDays(3)->toDateString())
        ->set('budget', '80,50')
        ->set('name', 'Camille Martin')
        ->set('email', 'camille@example.com')
        ->set('phone', '06 12 34 56 78');
});



it('serves the custom cake page', function () {
    $this->get(route('cake-request.requests.create'))->assertOk()->assertSee('Racontez-nous votre gâteau');
});

it('stores a request with a private photo, e-mails the customer and rings the bell', function () {
    $admin = User::factory()->admin()->create();
    $baker = User::factory()->baker()->create();

    ($this->fill)(Livewire::test(CakeRequestForm::class))
        ->set('image', UploadedFile::fake()->image('inspiration.jpg', 800, 600))
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('sent', true);

    $request = CakeRequest::query()->sole();
    expect($request->status)->toBe(CakeRequestStatus::New)
        ->and((float) $request->budget)->toBe(80.5)
        ->and($request->desired_date->toDateString())->toBe(today()->addDays(3)->toDateString())
        ->and($request->customer->email)->toBe('camille@example.com');

    Storage::disk('local')->assertExists($request->reference_image);
    expect($request->reference_image)->toStartWith('cake-requests/');

    Mail::assertQueued(CakeRequestReceivedMail::class, fn ($m) => $m->hasTo('camille@example.com'));
    expect($admin->notifications()->count())->toBe(1)
        ->and($baker->notifications()->count())->toBe(0);
});

it('applies the spec validation rules', function (string $field, mixed $value, string $rule) {
    ($this->fill)(Livewire::test(CakeRequestForm::class))
        ->set($field, $value)
        ->call('submit')
        ->assertHasErrors([$field => $rule]);

    expect(CakeRequest::query()->count())->toBe(0);
})->with([
    'occasion required' => ['occasion', '', 'required'],
    'at least 4 servings' => ['servings', 3, 'between'],
    'at most 60 servings' => ['servings', 61, 'between'],
    'date at least D+3' => ['desired_date', date('Y-m-d', strtotime('+2 days')), 'after_or_equal'],
    'numeric budget' => ['budget', 'beaucoup', 'numeric'],
]);

it('refuses a photo over 5 MB', function () {
    // Checked on the rules directly: Livewire's test uploads pad fake files, which breaks image detection.
    $form = new CakeRequestForm;
    $rules = ['image' => $form->rules()['image']];

    expect(validator(['image' => UploadedFile::fake()->image('ok.jpg')->size(4000)], $rules)->passes())->toBeTrue()
        ->and(validator(['image' => UploadedFile::fake()->image('big.jpg')->size(6000)], $rules, $form->messages())->errors()->first('image'))
        ->toBe('La photo ne doit pas dépasser 5 Mo.');
});

it('refuses a file that is not an image', function () {
    Livewire::test(CakeRequestForm::class)
        ->set('image', UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'))
        ->assertHasErrors('image');
});

it('accepts a request without photo nor budget', function () {
    ($this->fill)(Livewire::test(CakeRequestForm::class))
        ->set('budget', '')
        ->call('submit')
        ->assertHasNoErrors();

    expect(CakeRequest::query()->sole())->budget->toBeNull()->reference_image->toBeNull();
});

it('drops honeypot submissions silently', function () {
    ($this->fill)(Livewire::test(CakeRequestForm::class))
        ->set('website', 'spam')
        ->call('submit')
        ->assertSet('sent', true);

    expect(CakeRequest::query()->count())->toBe(0);
});

it('follows the status flow and deletes the photo with the request', function () {
    $service = app(CakeRequestService::class);
    $request = $service->createRequest([
        'name' => 'Camille', 'email' => 'c@example.com', 'phone' => '0612345678',
        'occasion' => 'Mariage', 'servings' => 40, 'desired_date' => today()->addDays(10)->toDateString(),
    ], UploadedFile::fake()->image('ref.png'));

    $service->changeStatus($request, CakeRequestStatus::Quoted, 'Devis 180 € envoyé');
    expect($request->fresh())->status->toBe(CakeRequestStatus::Quoted)->admin_notes->toBe('Devis 180 € envoyé');

    expect(fn () => $service->changeStatus($request, CakeRequestStatus::Done))->toThrow(DomainException::class);

    $path = $request->reference_image;
    $service->deleteRequest($request->id);
    Storage::disk('local')->assertMissing($path);
});

it('lets staff move a request forward from the back-office, not bakers', function () {
    $request = CakeRequest::factory()->create();

    $this->actingAs(User::factory()->baker()->create());
    Livewire::test(ListCakeRequests::class)
        ->assertCanSeeTableRecords([$request])
        ->assertTableActionHidden('status', $request);

    $this->actingAs(User::factory()->staff()->create());
    Livewire::test(ListCakeRequests::class)
        ->callTableAction('status', $request, ['status' => 'quoted', 'admin_notes' => 'Rappelée'])
        ->assertHasNoTableActionErrors();

    expect($request->fresh()->status)->toBe(CakeRequestStatus::Quoted);

    Livewire::test(ViewCakeRequest::class, ['record' => $request->id])->assertSee('Rappelée');
});
