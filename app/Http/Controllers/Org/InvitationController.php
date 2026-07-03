<?php

namespace App\Http\Controllers\Org;

use App\Http\Controllers\Controller;
use App\Models\OrgAdmin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Acceptation d'invitation admin : l'admin invité définit son mot de passe et devient actif.
 * (Le mot de passe oublié self-serve pourra s'ajouter via ->passwordReset() du panel plus tard.)
 */
class InvitationController extends Controller
{
    public function show(string $token): View
    {
        $admin = $this->resolve($token);

        return view('org.invite', ['token' => $token, 'email' => $admin->email]);
    }

    public function accept(Request $request, string $token): RedirectResponse
    {
        $admin = $this->resolve($token);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $admin->forceFill([
            'name' => $data['name'],
            'password' => Hash::make($data['password']),
            'status' => 'active',
            'invite_token_hash' => null,
            'invite_expires_at' => null,
        ])->save();

        return redirect('/org/login')->with('status', 'Compte activé — connecte-toi.');
    }

    private function resolve(string $token): OrgAdmin
    {
        return OrgAdmin::where('invite_token_hash', hash('sha256', $token))
            ->where('status', 'invited')
            ->where(fn ($q) => $q->whereNull('invite_expires_at')->orWhere('invite_expires_at', '>', now()))
            ->firstOrFail();
    }
}
