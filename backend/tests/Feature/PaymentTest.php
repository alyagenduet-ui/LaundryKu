<?php

namespace Tests\Feature;

use App\Models\Laundry;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private function createOrder(): Order
    {
        $user = User::create([
            'name'     => 'Budi',
            'email'    => 'budi@example.com',
            'password' => 'secret123',
        ]);

        $laundry = Laundry::create([
            'name'         => 'Laundry Bersih',
            'address'      => 'Jl. Mawar 1',
            'phone'        => '08123456789',
            'latitude'     => -6.2,
            'longitude'    => 106.8,
            'price_per_kg' => 7000,
        ]);

        return Order::create([
            'code'           => 'LDY-ABC123',
            'laundry_id'     => $laundry->id,
            'user_id'        => $user->id,
            'customer_name'  => 'Budi',
            'customer_phone' => '08123456789',
            'address'        => 'Jl. Melati 2',
            'service'        => 'reguler',
            'delivery'       => true,
            'weight'         => 2.0,
            'total_price'    => 19000,
            'status'         => 'menunggu',
            'payment_status' => 'belum_bayar',
        ]);
    }

    public function test_notification_rejects_invalid_signature(): void
    {
        $this->createOrder();

        $res = $this->postJson('/api/midtrans/notification', [
            'order_id'           => 'LDY-ABC123-1700000000',
            'status_code'        => '200',
            'gross_amount'       => '19000.00',
            'transaction_status' => 'settlement',
            'signature_key'      => 'invalid-signature',
        ]);

        $res->assertStatus(403);
    }

    public function test_notification_accepts_valid_signature_secret_key(): void
    {
        $order = $this->createOrder();

        config([
            'services.midtrans.server_key'    => 'SB-Mid-server-test-key',
            'services.midtrans.signature_key' => 'Mid-server-test-signature',
            'services.midtrans.production'    => false,
        ]);

        $orderId     = 'LDY-ABC123-1700000000';
        $statusCode  = '200';
        $grossAmount = '19000.00';
        $signature   = hash('sha512', $orderId . $statusCode . $grossAmount . 'Mid-server-test-signature');

        $res = $this->postJson('/api/midtrans/notification', [
            'order_id'           => $orderId,
            'status_code'        => $statusCode,
            'gross_amount'       => $grossAmount,
            'transaction_status' => 'settlement',
            'signature_key'      => $signature,
        ]);

        $res->assertOk()->assertJson(['ok' => true]);
        $this->assertSame('lunas', $order->fresh()->payment_status);
    }
}
