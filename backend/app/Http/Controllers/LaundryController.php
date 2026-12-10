<?php
namespace App\Http\Controllers;
use App\Models\Laundry;
use Illuminate\Http\Request;

class LaundryController extends Controller {
    public function index() {
        return Laundry::all();
    }

    // Laundry terdekat (rumus Haversine, jarak dalam km)
    public function nearby(Request $r) {
        $r->validate(['lat' => 'required|numeric|between:-90,90', 'lng' => 'required|numeric|between:-180,180']);
        $lat = (float) $r->lat; $lng = (float) $r->lng;

        return Laundry::select('*')
            ->selectRaw('(6371 * acos(least(1, cos(radians(?)) * cos(radians(latitude)) * cos(radians(longitude) - radians(?))
                + sin(radians(?)) * sin(radians(latitude))))) AS distance', [$lat, $lng, $lat])
            ->orderBy('distance')
            ->limit(10)
            ->get();
    }
}
