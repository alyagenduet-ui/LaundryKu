<?php
namespace App\Http\Controllers;
use App\Models\{Laundry, Order, User};
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OrderController extends Controller {
    const DELIVERY_FEE = 5000;
    const EXPRESS_MULTIPLIER = 1.5;

    // Pelanggan: pesanan sendiri | Kurir: tugasnya | Pegawai: semua
    public function index(Request $r) {
        $u = $r->user();
        $q = Order::with(['laundry:id,name', 'courier:id,name'])->latest();
        if ($u->role === 'pelanggan') $q->where('user_id', $u->id);
        if ($u->role === 'kurir') $q->where('courier_id', $u->id);
        return $q->get();
    }

    public function store(Request $r) {
        $d = $r->validate([
            'laundry_id'     => 'required|exists:laundries,id',
            'customer_name'  => 'required|string|max:100',
            'customer_phone' => 'required|string|max:20',
            'address'        => 'required|string|max:255',
            'service'        => 'required|in:reguler,express',
            'weight'         => 'required|numeric|min:1|max:50',
            'notes'          => 'nullable|string|max:500',
        ]);

        $laundry  = Laundry::findOrFail($d['laundry_id']);
        $delivery = $r->boolean('delivery');
        $perKg    = $laundry->price_per_kg * ($d['service'] === 'express' ? self::EXPRESS_MULTIPLIER : 1);
        $total    = (int) round($perKg * $d['weight']) + ($delivery ? self::DELIVERY_FEE : 0);

        $order = Order::create($d + [
            'user_id'     => $r->user()->id,
            'code'        => 'LDY-' . strtoupper(Str::random(6)),
            'delivery'    => $delivery,
            'total_price' => $total, // dihitung di server, bukan dari input pelanggan
        ]);

        return response()->json($order, 201);
    }

    public function updateStatus(Request $r, Order $order) {
        $u = $r->user();
        $allowed = $u->role === 'pegawai' ? Order::STATUSES : ['dijemput', 'diantar', 'selesai'];
        $r->validate(['status' => ['required', Rule::in($allowed)]]);

        if ($u->role === 'kurir' && $order->courier_id !== $u->id) {
            abort(403, 'Ini bukan tugasmu.');
        }
        $order->update(['status' => $r->status]);
        return $order;
    }

    public function assignCourier(Request $r, Order $order) {
        $r->validate(['courier_id' => 'required|exists:users,id']);
        abort_unless(User::where('id', $r->courier_id)->where('role', 'kurir')->exists(), 422, 'User bukan kurir.');
        $order->update(['courier_id' => $r->courier_id]);
        return $order;
    }

    public function couriers() {
        return User::where('role', 'kurir')->get(['id', 'name']);
    }

    // Rincian invoice
    public function invoice(Request $r, Order $order) {
        $u = $r->user();
        abort_if($u->role === 'pelanggan' && $order->user_id !== $u->id, 403, 'Ini bukan pesananmu.');
        abort_if($u->role === 'kurir' && $order->courier_id !== $u->id, 403, 'Ini bukan tugasmu.');

        $order->load('laundry:id,name,address,phone,price_per_kg');

        $deliveryFee = $order->delivery ? self::DELIVERY_FEE : 0;
        $subtotal    = $order->total_price - $deliveryFee;
        $perKg       = (int) round($order->laundry->price_per_kg * ($order->service === 'express' ? self::EXPRESS_MULTIPLIER : 1));

        return [
            'invoice_no'     => 'INV-' . $order->code,
            'code'           => $order->code,
            'date'           => $order->created_at->toIso8601String(),
            'customer'       => ['name' => $order->customer_name, 'phone' => $order->customer_phone, 'address' => $order->address],
            'laundry'        => $order->laundry,
            'service'        => $order->service,
            'status'         => $order->status,
            'payment_status' => $order->payment_status,
            'notes'          => $order->notes,
            'items' => array_values(array_filter([
                ['label' => 'Cuci ' . ucfirst($order->service) . " ({$order->weight} kg × Rp " . number_format($perKg, 0, ',', '.') . ')', 'amount' => $subtotal],
                $order->delivery ? ['label' => 'Antar-jemput', 'amount' => $deliveryFee] : null,
            ])),
            'total' => $order->total_price,
        ];
    }
}
