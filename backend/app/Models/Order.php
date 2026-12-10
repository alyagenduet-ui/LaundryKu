<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Order extends Model {
    public const STATUSES = ['menunggu', 'dijemput', 'dicuci', 'diantar', 'selesai'];

    protected $fillable = ['code', 'laundry_id', 'user_id', 'courier_id', 'customer_name', 'customer_phone',
        'address', 'service', 'delivery', 'weight', 'total_price', 'status', 'payment_status', 'snap_token', 'notes'];

    protected $casts = ['delivery' => 'boolean'];
    protected $hidden = ['snap_token'];

    public function laundry() { return $this->belongsTo(Laundry::class); }
    public function courier() { return $this->belongsTo(User::class, 'courier_id'); }
}
