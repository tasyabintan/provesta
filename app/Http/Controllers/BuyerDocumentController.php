<?php
namespace App\Http\Controllers;
use App\Models\Buyer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
class BuyerDocumentController extends Controller {
    public function download(Request $request, Buyer $buyer, string $kind) {
        abort_unless(in_array($kind,['ktp','slip-gaji'],true),404);
        $user=$request->user();
        abort_unless($user && ($buyer->user_id===$user->id || $user->hasAnyRole(['Departemen Accounting','Owner'])),404);
        $path=$kind==='ktp' ? $buyer->ktp_path : $buyer->salary_slip_path;
        abort_unless($path && Storage::disk('local')->exists($path),404);
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = match ($ext) { 'jpg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'pdf' => 'application/pdf', default => abort(404) };
        return response()->file(Storage::disk('local')->path($path), [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="dokumen-pembeli-'.$buyer->id.'.'.$ext.'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; img-src 'self' data:; sandbox",
        ]);
    }
}
