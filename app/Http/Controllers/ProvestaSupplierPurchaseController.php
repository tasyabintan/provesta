<?php
namespace App\Http\Controllers;
use App\Models\Supplier;
use App\Models\Material;
use App\Models\MaterialPurchase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
class ProvestaSupplierPurchaseController extends Controller {
    private function viewAllowed(Request $request): void { abort_unless($request->user()?->hasAnyRole(['Owner','Departemen Accounting']),403); }
    private function writeAllowed(Request $request): void { abort_unless($request->user()?->hasRole('Departemen Accounting'),403); }
    public function suppliers(Request $request) {
        $this->viewAllowed($request);
        return view('provesta.rev7.suppliers',['suppliers'=>Supplier::orderBy('id','desc')->paginate(15)]);
    }
    public function storeSupplier(Request $request) {
        $this->writeAllowed($request);
        $data=$request->validate(['name'=>['required','string','max:255'],'address'=>['required','string','max:2000'],'phone'=>['required','string','max:30']]);
        Supplier::create($data);
        return back()->with('success','Supplier berhasil ditambahkan.');
    }
    public function purchases(Request $request) {
        $this->viewAllowed($request);
        return view('provesta.rev7.purchases',[
            'purchases'=>MaterialPurchase::with(['supplier','details.material'])->latest('id')->paginate(15),
            'suppliers'=>Supplier::orderBy('name')->get(), 'materials'=>Material::orderBy('name')->get()
        ]);
    }
    public function storePurchase(Request $request) {
        $this->writeAllowed($request);
        $request->merge(['items'=>collect($request->input('items',[]))->filter(fn($item)=>filled($item['material_id']??null))->values()->all()]);
        $data=$request->validate([
            'supplier_id'=>['required','exists:suppliers,id'],
            'purchase_date'=>['required','date_format:Y-m-d'],
            'payment_method'=>['required',Rule::in(['tunai','transfer','kredit'])],
            'items'=>['required','array','min:1','max:30'],
            'items.*.material_id'=>['required','integer','distinct','exists:materials,id'],
            'items.*.quantity'=>['required','numeric','gt:0','decimal:0,3'],
            'items.*.unit_price'=>['required','numeric','min:0','decimal:0,2'],
        ]);
        $purchase=DB::transaction(function () use ($request,$data) {
            $purchase=MaterialPurchase::create([
                'supplier_id'=>$data['supplier_id'],'recorded_by'=>$request->user()->id,
                'purchase_number'=>'TMP-'.Str::uuid(),'purchase_date'=>$data['purchase_date'],
                'payment_method'=>$data['payment_method'],'total_amount'=>0,
            ]);
            $purchase->update(['purchase_number'=>sprintf('PM-%s-%06d',now()->format('Y'),$purchase->id)]);
            $totalCents=0;
            foreach($data['items'] as $item){
                // Aritmetika uang dalam satuan sen, bukan floating point untuk nilai uang.
                $qtyMilli=(int)round((float)$item['quantity']*1000);
                $priceCents=\App\Support\DecimalAmount::cents((string)$item['unit_price']);
                $lineCents=intdiv($qtyMilli*$priceCents+500,1000);
                $totalCents+=$lineCents;
                $purchase->details()->create(['material_id'=>$item['material_id'],'quantity'=>$item['quantity'],
                    'unit_price'=>$item['unit_price'],'total_amount'=>\App\Support\DecimalAmount::format($lineCents)]);
            }
            $purchase->update(['total_amount'=>\App\Support\DecimalAmount::format($totalCents)]);
            return $purchase;
        });
        // Pencatatan pembelian tidak otomatis menciptakan jurnal sampai aturan kas/utang disepakati.
        return redirect()->route('provesta.rev7.purchases.show',$purchase)->with('success','Pembelian material tercatat.');
    }
    public function purchaseDetail(Request $request,MaterialPurchase $purchase) {
        $this->viewAllowed($request);
        $purchase->load(['supplier','details.material']);
        return view('provesta.rev7.purchase-show',compact('purchase'));
    }
}
