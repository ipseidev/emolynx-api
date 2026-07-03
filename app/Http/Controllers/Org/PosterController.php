<?php

namespace App\Http\Controllers\Org;

use App\Http\Controllers\Controller;
use App\Models\JoinCode;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PosterController extends Controller
{
    /** Poster QR imprimable pour un code — scopé à l'org de l'admin connecté. */
    public function show(JoinCode $joinCode): View
    {
        abort_unless($joinCode->org_id === Auth::guard('org_admin')->user()->org_id, 403);

        return view('org.poster', [
            'code' => $joinCode->code,
            'deepLink' => 'https://get.emolynx.app/j/'.$joinCode->code,
        ]);
    }
}
