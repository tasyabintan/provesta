<?php

namespace App\Http\Controllers;

use App\Models\Material;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class ProvestaMaterialUiController extends Controller
{
    private function authorizeView(Request $request): void
    {
        abort_unless($request->user()?->hasAnyRole(['Owner', 'Departemen Accounting']), 403);
    }

    private function authorizeWrite(Request $request): void
    {
        abort_unless($request->user()?->hasRole('Departemen Accounting'), 403);
    }

    public function index(Request $request): View
    {
        $this->authorizeView($request);
        $search = trim((string) $request->query('q', ''));
        $materials = Material::query()
            ->when($search !== '', fn ($q) => $q->where('name', 'like', '%'.$search.'%'))
            ->orderBy('name')->paginate(15)->withQueryString();
        return view('provesta.materials.index', compact('materials', 'search'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeWrite($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'unit_name' => ['required', 'string', 'min:1', 'max:30'],
            'reference_price' => ['required', 'numeric', 'gt:0', 'max:99999999999999.99', 'decimal:0,2'],
        ], [
            'name.min' => 'Nama material minimal 3 karakter.',
            'reference_price.gt' => 'Harga acuan harus lebih dari Rp0.',
        ]);
        Material::query()->create($data);
        return back()->with('success', 'Master data material berhasil ditambahkan.');
    }

    public function edit(Request $request, Material $material): View
    {
        $this->authorizeWrite($request);
        return view('provesta.materials.edit', compact('material'));
    }

    public function update(Request $request, Material $material): RedirectResponse
    {
        $this->authorizeWrite($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'unit_name' => ['required', 'string', 'min:1', 'max:30'],
            'reference_price' => ['required', 'numeric', 'gt:0', 'max:99999999999999.99', 'decimal:0,2'],
        ], [
            'name.min' => 'Nama material minimal 3 karakter.',
            'reference_price.gt' => 'Harga acuan harus lebih dari Rp0.',
        ]);
        $material->update($data);
        return back()->with('success', 'Master data material berhasil diperbarui.');
    }
}
