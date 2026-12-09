<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;

class KasirController extends Controller
{
    public function index(): RedirectResponse
    {
        return Route::has('kasir.dashboard')
            ? redirect()->route('kasir.dashboard')
            : redirect('/kasir/dashboard');
    }
}
