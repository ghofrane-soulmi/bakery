<?php

use Modules\Catalog\Models\Product;
use Modules\Content\Services\SettingService;
use Modules\Order\Mail\OrderConfirmationMail;
use Modules\Order\Models\Order;

it('renders the confirmation e-mail with the order, the shop address and a signed link', function () {
    app(SettingService::class)->set('contact', ['address' => '14 rue des Fournils', 'postcode' => '69002', 'city' => 'Lyon', 'phone' => '04 78 00 12 34']);
    $order = Order::factory()->create(['total' => 2.80]);
    $order->items()->create(['product_id' => Product::factory()->create(['name' => 'Croissant'])->id, 'quantity' => 2, 'unit_price' => 1.40]);

    $mail = new OrderConfirmationMail($order);

    $mail->assertHasSubject("Votre commande {$order->number} est enregistrée");
    $mail->assertSeeInHtml('Croissant');
    $mail->assertSeeInHtml('14 rue des Fournils, 69002 Lyon');
    $mail->assertSeeInHtml('04 78 00 12 34');
    $mail->assertSeeInHtml('signature=');
});
