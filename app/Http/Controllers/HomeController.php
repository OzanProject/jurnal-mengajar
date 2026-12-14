<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'active']);
    }

    public function index(Request $request): RedirectResponse
    {
        $user = $request->user();

        return redirect()->route($user->role->dashboardRoute());
    }
}
