<?php

namespace App\Http\Controllers;

use App\Models\Account;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class ProvestaCoaController extends Controller
{
    private const TYPES = ['asset', 'liability', 'equity', 'revenue', 'expense'];

    private function authorizeRole(Request $request): void
    {
        abort_unless($request->user()?->hasAnyRole(['Owner', 'Departemen Accounting']), 403);
    }

    public function index(Request $request): View
    {
        $this->authorizeRole($request);
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', Rule::in(self::TYPES)],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);
        $search = trim($data['q'] ?? '');
        $accounts = Account::query()->withCount('journalDetails')
            ->when($search !== '', fn ($q) => $q->where(fn ($nested) => $nested
                ->where('code', 'like', '%'.$search.'%')
                ->orWhere('name', 'like', '%'.$search.'%')))
            ->when(!empty($data['type']), fn ($q) => $q->where('type', $data['type']))
            ->when(($data['status'] ?? '') === 'active', fn ($q) => $q->where('is_active', true))
            ->when(($data['status'] ?? '') === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderBy('code')->paginate(15)->withQueryString();

        return view('provesta.coa.index', compact('accounts', 'search'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeRole($request);
        $values=$request->validate(['name'=>['required','string','max:255'], 'type'=>['required',Rule::in(self::TYPES)]]);
        $prefix=['asset'=>'11','liability'=>'21','equity'=>'31','revenue'=>'41','expense'=>'51'][$values['type']];
        \Illuminate\Support\Facades\DB::transaction(function () use ($values,$prefix) {
            $codes=Account::withTrashed()->where('code','like',$prefix.'%')->lockForUpdate()->pluck('code');
            $max=0;
            foreach($codes as $code) if(preg_match('/^'.preg_quote($prefix,'/').'([0-9]+)$/',(string)$code,$m)) $max=max($max,(int)$m[1]);
            // 1101, 1102 ... / 2101, 2102 ...; jangan memakai ulang akun soft-deleted.
            $code=$prefix.str_pad((string)($max+1),2,'0',STR_PAD_LEFT);
            Account::create(['code'=>$code,'name'=>$values['name'],'type'=>$values['type'],'is_active'=>true]);
        },3);
        return redirect()->route('provesta.coa.index')->with('success','Akun COA berhasil ditambahkan. Kode dibuat otomatis.');
    }

    public function edit(Request $request, Account $account): View
    {
        $this->authorizeRole($request);
        $account->loadCount('journalDetails');

        return view('provesta.coa.edit', compact('account'));
    }

    public function update(Request $request, Account $account): RedirectResponse
    {
        $this->authorizeRole($request);
        $values = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(self::TYPES)],
            'is_active' => ['required', Rule::in(['0', '1'])],
        ]);
        $used = $account->journalDetails()->exists();
        if ($used && $values['type'] !== $account->type) {
            throw ValidationException::withMessages(['type' => 'Jenis akun yang sudah dipakai jurnal tidak boleh diubah.']);
        }
        if (!$values['is_active'] && (in_array($account->code, ['1101', '2101'], true) || $used)) {
            throw ValidationException::withMessages(['is_active' => 'Akun utama pembayaran atau yang telah digunakan jurnal tidak boleh dinonaktifkan.']);
        }
        $account->update([
            'name' => $values['name'],
            'type' => $values['type'],
            'is_active' => (bool) $values['is_active'],
        ]);
        return redirect()->route('provesta.coa.index')->with('success', 'Master akun berhasil diperbarui.');
    }
}
