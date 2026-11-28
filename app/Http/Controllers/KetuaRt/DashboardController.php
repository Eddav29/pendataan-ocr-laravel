<?php

declare(strict_types=1);

namespace App\Http\Controllers\KetuaRt;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        abort_unless($user instanceof User, 401);

        return view('ketua-rt.dashboard', ['user' => $user]);
    }
}
