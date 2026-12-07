<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
class ProvestaTransactionHubController extends Controller {
 public function index(Request $request) {
    abort_unless($request->user()?->hasRole('Departemen Accounting'),403);
    return view('provesta.rev7.transactions');
 }
}
