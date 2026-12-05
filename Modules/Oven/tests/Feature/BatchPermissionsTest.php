<?php

use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Modules\Catalog\Models\Product;
use Modules\Oven\Filament\Pages\OvenMode;
use Modules\Oven\Filament\Resources\Batches\Pages\ListBatches;
use Modules\Oven\Models\Batch;
use Modules\User\Models\User;

beforeEach(fn () => Event::fake());

dataset('roles', [
    'admin' => ['admin', true],
    'baker' => ['baker', true],
    'staff' => ['staff', false],
]);

it('lets only admin and baker operate batches', function (string $role, bool $allowed) {
    $user = User::factory()->{$role}()->create();
    $batch = Batch::factory()->create();

    expect($user->can('operate', $batch))->toBe($allowed)
        ->and($user->can('create', Batch::class))->toBe($allowed)
        ->and($user->can('viewAny', Batch::class))->toBeTrue();
})->with('roles');

it('restricts the catalog to admin edits', function (string $role) {
    $user = User::factory()->{$role}()->create();
    $product = Product::factory()->create();

    expect($user->can('view', $product))->toBeTrue()
        ->and($user->can('update', $product))->toBe($role === 'admin');
})->with(['admin', 'baker', 'staff']);

it('restricts user management to admins', function (string $role) {
    $user = User::factory()->{$role}()->create();

    expect($user->can('viewAny', User::class))->toBe($role === 'admin');
})->with(['admin', 'baker', 'staff']);

it('lets a baker start a batch from the back-office table', function () {
    $this->actingAs(User::factory()->baker()->create());
    $batch = Batch::factory()->create();

    Livewire::test(ListBatches::class)
        ->callTableAction('start', $batch);

    expect($batch->refresh()->status->value)->toBe('baking');
});

it('hides the oven actions from staff', function () {
    $this->actingAs(User::factory()->staff()->create());
    $batch = Batch::factory()->create();

    Livewire::test(ListBatches::class)->assertTableActionHidden('start', $batch);
});

it('opens the oven mode page for bakers only', function () {
    $this->actingAs(User::factory()->baker()->create())->get(OvenMode::getUrl())->assertOk();
    $this->actingAs(User::factory()->staff()->create())->get(OvenMode::getUrl())->assertForbidden();
});
