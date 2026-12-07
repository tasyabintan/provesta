<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class ProvestaAccountProfileController extends Controller
{
    private function authorizeRole(Request $request): void
    {
        abort_unless($request->user() && (
            $request->user()->hasRole('Owner') ||
            $request->user()->hasRole('Departemen Accounting')
        ), 403);
    }

    public function show(Request $request): View
    {
        $this->authorizeRole($request);
        return view('provesta.account.profile');
    }

    public function update(Request $request): RedirectResponse
    {
        $this->authorizeRole($request);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);
        $user = $request->user();
        $user->name = trim($validated['name']);
        $user->save();

        return redirect()->route('provesta.account.profile')
            ->with('success', 'Nama akun berhasil diperbarui.');
    }
}
