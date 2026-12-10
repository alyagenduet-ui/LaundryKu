<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Laundry extends Model {
    protected $fillable = ['name', 'address', 'phone', 'latitude', 'longitude', 'price_per_kg'];
}
