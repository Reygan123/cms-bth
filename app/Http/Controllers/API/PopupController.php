<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Popup;
use Illuminate\Support\Facades\Schema;

class PopupController extends Controller
{
    public function index()
    {
        if (!Schema::hasTable('popups')) {
            return response()->json([], 200);
        }

        $popups = Popup::where('is_active', true)
            ->orderBy('order', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        return response()->json($popups, 200);
    }
}
