<?php
namespace App\Http\Controllers;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Midtrans\{Config, Snap, Transaction};

class PaymentController extends Controller {
    private function setup(): void {
        $serverKey = config('services.midtrans.server_key');
        abort_if(blank($serverKey), 500, 'Midtrans server key belum dikonfigurasi.');

        Config::$serverKey    = $serverKey;
        Config::$clientKey    = config('services.midtrans.client_key');
        Config::$isProduction = (bool) config('services.midtrans.production');
        Config::$isSanitized  = true;
        Config::$is3ds        = true;
    }

    private function applyMidtransStatus(Order $order, ?string $transactionStatus, ?string $fraudStatus = null): void {
        if ($order->payment_status === 'lunas') {
            return;
        }

        if ($transactionStatus === 'settlement' || ($transactionStatus === 'capture' && ($fraudStatus ?? 'accept') === 'accept')) {
            $order->update(['payment_status' => 'lunas']);
        } elseif (in_array($transactionStatus, ['deny', 'cancel', 'expire'], true)) {
            $order->update(['payment_status' => 'gagal']);
        }
    }

    private function hasValidSignature(string $orderId, string $statusCode, string $grossAmount, string $signatureKey): bool {
        if ($orderId === '' || $signatureKey === '') {
            return false;
        }

        $candidateKeys = array_unique(array_filter([
            (string) config('services.midtrans.signature_key'),
            (string) config('services.midtrans.server_key'),
        ]));

        foreach ($candidateKeys as $secretKey) {
            $expected = hash('sha512', $orderId . $statusCode . $grossAmount . $secretKey);
            if (hash_equals($expected, $signatureKey)) {
                return true;
            }
        }

        return false;
    }

    public function pay(Request $r, Order $order) {
        abort_unless($order->user_id === $r->user()->id, 403, 'Ini bukan pesananmu.');
        abort_if($order->payment_status === 'lunas', 422, 'Pesanan sudah dibayar.');
        $this->setup();

        $midtransOrderId = $order->code . '-' . time();
        $token = Snap::getSnapToken([
            'transaction_details' => [
                'order_id'     => $midtransOrderId,
                'gross_amount' => (int) $order->total_price,
            ],
            'customer_details' => [
                'first_name' => $order->customer_name,
                'phone'      => $order->customer_phone,
            ],
        ]);
        $order->update(['snap_token' => $token]);

        return ['snap_token' => $token, 'order_id' => $midtransOrderId];
    }

    // Sinkronisasi status pembayaran langsung ke Midtrans (berguna saat testing lokal tanpa webhook publik).
    public function verify(Request $r, Order $order) {
        abort_unless($order->user_id === $r->user()->id, 403, 'Ini bukan pesananmu.');
        if ($order->payment_status === 'lunas') {
            return ['payment_status' => $order->payment_status];
        }

        $d = $r->validate(['order_id' => 'required|string']);
        abort_unless(Str::beforeLast($d['order_id'], '-') === $order->code, 422, 'Order ID tidak sesuai.');

        $this->setup();
        $status = Transaction::status($d['order_id']);
        abort_unless((int) round((float) ($status->gross_amount ?? 0)) === (int) $order->total_price, 422, 'Nominal pembayaran tidak sesuai.');

        $this->applyMidtransStatus(
            $order,
            $status->transaction_status ?? null,
            $status->fraud_status ?? null
        );

        return ['payment_status' => $order->fresh()->payment_status];
    }

    // Dipanggil oleh Midtrans (bukan frontend). Signature & status diverifikasi ke server Midtrans.
    public function notification(Request $r) {
        $this->setup();

        $payload = $r->json()->all();
        if (empty($payload)) {
            $payload = $r->all();
        }

        $orderId      = (string) ($payload['order_id'] ?? '');
        $statusCode   = (string) ($payload['status_code'] ?? '');
        $grossAmount  = (string) ($payload['gross_amount'] ?? '');
        $signatureKey = (string) ($payload['signature_key'] ?? '');

        abort_unless(
            $this->hasValidSignature($orderId, $statusCode, $grossAmount, $signatureKey),
            403,
            'Signature Midtrans tidak valid.'
        );

        $status = !empty($payload['transaction_id'])
            ? Transaction::status($payload['transaction_id'])
            : (object) $payload;

        $resolvedOrderId = (string) ($status->order_id ?? $orderId);
        $order = Order::where('code', Str::beforeLast($resolvedOrderId, '-'))->firstOrFail();

        $this->applyMidtransStatus(
            $order,
            $status->transaction_status ?? ($payload['transaction_status'] ?? null),
            $status->fraud_status ?? ($payload['fraud_status'] ?? null)
        );

        return response()->json(['ok' => true]);
    }
}
