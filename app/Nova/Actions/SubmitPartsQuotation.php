<?php

namespace App\Nova\Actions;

use App\Models\Needpart;
use App\Models\Sparepart;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\Heading;
use Laravel\Nova\Fields\Hidden;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;

class SubmitPartsQuotation extends Action
{
    use InteractsWithQueue, Queueable;

    public $confirmButtonText;

    public function __construct()
    {
        $this->confirmButtonText = __('Submit Quotation');
    }

    public function name()
    {
        return __('Submit Parts Quotation');
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        $workorder = $models->first();

        $partsJson = $fields->parts_json ?? request()->input('parts_json', '[]');
        $partsData = json_decode($partsJson, true);

        if (!is_array($partsData) || empty($partsData)) {
            return Action::danger(__('Please add at least one part.'));
        }

        try {
            $result = DB::transaction(function () use ($workorder, $partsData) {
                Needpart::where('workorder_id', $workorder->id)->delete();
                $subtotal = 0;
                $totalTax = 0;

                foreach ($partsData as $part) {
                    $sparepartId = !empty($part['sparepart_id']) ? $part['sparepart_id'] : null;
                    $price = floatval($part['part_price'] ?? 0);
                    $qty = max(1, intval($part['need_qty'] ?? 1));
                    $hasTax = !empty($part['has_tax']);

                    if ($price <= 0 && empty($part['name_en']) && empty($sparepartId)) {
                        continue;
                    }

                    $lineTotal = $price * $qty;
                    $lineTax = $hasTax ? $lineTotal * 0.15 : 0;

                    $name = trim((string) ($part['name_en'] ?? ''));

                    // A part typed in as «New Part» is added to the spare-parts
                    // catalogue (or matched to the one already there by name),
                    // so next time it is simply picked from the list instead of
                    // being typed again.
                    if (! $sparepartId && $name !== '') {
                        $sparepart = Sparepart::whereRaw('LOWER(name_en) = ?', [mb_strtolower($name)])->first()
                            ?: Sparepart::create([
                                'name_en' => $name,
                                'name_ar' => $name,
                                'price'   => $price,
                                'qty'     => 0,
                                'min_qty' => 0,
                                'unit'    => 'Each',
                            ]);
                        $sparepartId = $sparepart->id;
                    }

                    if ($name === '' && $sparepartId) {
                        $name = (string) Sparepart::whereKey($sparepartId)->value('name_en');
                    }

                    Needpart::create([
                        'workorder_id' => $workorder->id,
                        'sparepart_id' => $sparepartId,
                        'name_en' => $name,
                        'part_price' => $price,
                        'need_qty' => $qty,
                        'note' => $part['note'] ?? null,
                        'has_tax' => $hasTax,
                    ]);

                    $subtotal += $lineTotal;
                    $totalTax += $lineTax;
                }

                return ['subtotal' => $subtotal, 'tax' => $totalTax, 'total' => $subtotal + $totalTax];
            });
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('SubmitPartsQuotation handle error: ' . $e->getMessage());
            return Action::danger(__('Error saving parts. Please try again.'));
        }

        if ($result['subtotal'] <= 0) {
            return Action::danger(__('Please add at least one part with a valid price.'));
        }

        $updateData = [
            'wo_status' => 'Parts Under Review',
            'parts_quotation' => $fields->notes ?? null,
        ];
        // An admin stepping in does not become the order's engineer manager.
        if (!$workorder->engineer_manager_id && auth()->user()->hasRole('engineer_manager')) {
            $updateData['engineer_manager_id'] = auth()->user()->id;
        }
        $workorder->update($updateData);

        // Inventory: whatever the warehouse cannot cover becomes a stock request.
        try {
            \App\Support\Inventory::requestShortages($workorder->fresh());
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Stock request for WO ' . $workorder->id . ' failed: ' . $e->getMessage());
        }

        return Action::message(__('Parts quotation submitted! Subtotal: ') . number_format($result['subtotal'], 2) . ' SAR | Tax: ' . number_format($result['tax'], 2) . ' SAR | Total: ' . number_format($result['total'], 2) . ' SAR');
    }

    public function fields(NovaRequest $request)
    {
        try {
            $spareparts = Sparepart::select('id', 'name_en', 'price', 'qty')->orderBy('name_en')->get();

            // What a NEW request can count on: on hand less what approved
            // orders are already holding.
            if (\App\Support\Inventory::ready()) {
                $held = \App\Support\Inventory::reserved();
                $rows = \App\Models\Supply::where('category', 'sparepart')->get(['id', 'item_key', 'qty'])->keyBy('item_key');
                $spareparts->each(function ($part) use ($held, $rows) {
                    $row = $rows['sp:' . $part->id] ?? null;
                    $part->stock = $row ? max(0, (int) $row->qty - (int) ($held[$row->id] ?? 0)) : (int) $part->qty;
                });
            }

            $workorderId = $request->resourceId;
            if (!$workorderId && $request->query('resources')) {
                $res = $request->query('resources');
                if (is_string($res) && $res !== 'all' && is_numeric($res)) {
                    $workorderId = explode(',', $res)[0];
                } elseif (is_array($res)) {
                    $workorderId = $res[0] ?? null;
                }
            }

            $existingParts = collect();
            if ($workorderId && is_numeric($workorderId)) {
                $existingParts = Needpart::where('workorder_id', $workorderId)->get()->map(function ($p) {
                    return [
                        'sparepart_id' => $p->sparepart_id ? (string) $p->sparepart_id : '',
                        'name_en' => $p->name_en ?? '',
                        'part_price' => $p->part_price ?? '',
                        'need_qty' => $p->need_qty ?? 1,
                        'note' => $p->note ?? '',
                        'has_tax' => $p->has_tax ?? false,
                    ];
                })->values();
            }

            return [
                Heading::make($this->buildTableHtml($spareparts, $existingParts))->asHtml(),

                Hidden::make('parts_json'),

                Textarea::make(__('Additional Notes'), 'notes')
                    ->nullable()
                    ->help(__('Optional notes about the quotation.')),
            ];
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('SubmitPartsQuotation fields error: ' . $e->getMessage());

            return [
                Hidden::make('parts_json'),
                Textarea::make(__('Additional Notes'), 'notes')
                    ->nullable(),
            ];
        }
    }

    private function buildTableHtml($spareparts, $existingParts)
    {
        $spB64 = base64_encode($spareparts->toJson());
        $exB64 = base64_encode($existingParts->toJson());

        $labels = [
            'list' => __('Parts List'),
            'add' => __('Add Part'),
            'sp' => __('Spare Part'),
            'price' => __('Unit Price'),
            'qty' => __('Qty'),
            'total' => __('Total'),
            'tax' => __('Tax 15%'),
            'note' => __('Note'),
            'gt' => __('Grand Total'),
            'subtotal' => __('Subtotal'),
            'items' => __('items'),
            'sel' => __('Select Spare Part'),
            'new' => __('New Part'),
            'name' => __('Enter part name...'),
            'opt' => __('Optional'),
            'withVat' => __('With VAT'),
        ];
        $labelsAttr = htmlspecialchars(json_encode($labels, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');

        $js = $this->getScript();

        ob_start();
        ?>
<style>
.pq-wrap{font-family:system-ui,-apple-system,sans-serif;margin:-12px -4px 16px}
.pq-hd{display:flex;justify-content:space-between;align-items:center;padding:12px 16px;background:linear-gradient(135deg,#18181b,#27272a);border-radius:10px 10px 0 0}
.pq-tl{font-weight:700;font-size:14px;color:#fff;display:flex;align-items:center;gap:8px}
.pq-tl svg{width:18px;height:18px;opacity:.85}
.pq-ab{display:inline-flex;align-items:center;gap:5px;padding:6px 14px;background:rgba(255,255,255,.15);color:#fff;border:1px solid rgba(255,255,255,.25);border-radius:6px;font-size:11px;font-weight:700;cursor:pointer;transition:all .15s;backdrop-filter:blur(4px)}
.pq-ab:hover{background:rgba(255,255,255,.25)}
.pq-bx{border:1px solid #27272a;border-top:none;border-radius:0 0 10px 10px;overflow:hidden;background:#18181b}
.pq-t{width:100%;border-collapse:collapse}
.pq-t th{background:#27272a;padding:9px 10px;text-align:left;font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:.6px;color:#a1a1aa;border-bottom:2px solid #3f3f46;white-space:nowrap}
.pq-t td{padding:6px 6px;border-bottom:1px solid #27272a;vertical-align:top}
.pq-t tbody tr{transition:background .1s}
.pq-t tbody tr:hover td{background:#27272a}
.pq-t input,.pq-t select{width:100%;padding:7px 9px;border:1px solid #27272a;border-radius:6px;font-size:12px;outline:transition:all .2s;box-sizing:border-box;background:#111113;color:#f4f4f5}
.pq-t input:focus,.pq-t select:focus{border-color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,.15)}
.pq-t select{padding-right:28px;appearance:auto}
.pq-t input[type=number]{-moz-appearance:textfield;font-variant-numeric:tabular-nums}
.pq-t input[type=number]::-webkit-inner-spin-button{-webkit-appearance:none}
.pq-ni{margin-top:5px;border-color:#f59e0b !important;background:#111113 !important}
.pq-ni:focus{border-color:#f59e0b !important;box-shadow:0 0 0 3px rgba(245,158,11,.15) !important}
.pq-ft{display:flex;justify-content:space-between;align-items:stretch;padding:12px 14px;background:#27272a;border-top:2px solid #3f3f46;gap:12px;flex-wrap:wrap}
.pq-sum{text-align:right}
.pq-sum-row{display:flex;justify-content:flex-end;align-items:center;gap:8px;padding:4px 0}
.pq-sum-label{font-size:11px;color:#a1a1aa;font-weight:600;text-transform:uppercase}
.pq-sum-val{font-size:14px;font-weight:700;color:#f1f5f9;font-variant-numeric:tabular-nums;min-width:100px;text-align:right}
.pq-sum-val.tax{color:#fbbf24}
.pq-sum-val.total{color:#34d399;font-size:16px}
.pq-ct{font-size:11px;color:#a1a1aa;font-weight:500}
.pq-rm{background:none;border:none;color:#71717a;cursor:pointer;padding:4px 6px;font-size:20px;line-height:1;border-radius:5px;transition:all .15s;display:flex;align-items:center;justify-content:center}
.pq-rm:hover{color:#f87171;background:#7f1d1d}
.pq-rv{font-weight:700;font-size:13px;font-variant-numeric:tabular-nums;padding:8px 4px !important;text-align:right;color:#f1f5f9}
.pq-rn{text-align:center;font-size:11px;color:#71717a;font-weight:600;padding-top:12px !important;width:30px}
.pq-tax-sw{display:flex;align-items:center;justify-content:center}
.pq-tax-sw input[type=checkbox]{width:18px;height:18px;cursor:pointer;accent-color:#6366f1}
.pq-tax-label{font-size:9px;color:#a1a1aa;margin-top:2px;text-transform:uppercase}
</style>
<div class="pq-wrap">
<div class="pq-hd">
<span class="pq-tl"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg><?php echo $labels['list']; ?></span>
<button type="button" class="pq-ab" onclick="window._pqAdd()"><svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M12 4v16m8-8H4"/></svg><?php echo $labels['add']; ?></button>
</div>
<div class="pq-bx">
<div style="overflow-x:auto">
<table class="pq-t">
<thead><tr>
<th style="width:30px;text-align:center">#</th>
<th style="min-width:180px"><?php echo $labels['sp']; ?></th>
<th style="min-width:95px"><?php echo $labels['price']; ?> (SAR)</th>
<th style="width:55px;text-align:center"><?php echo $labels['qty']; ?></th>
<th style="width:50px;text-align:center"><?php echo $labels['tax']; ?></th>
<th style="width:90px;text-align:right"><?php echo $labels['total']; ?> (SAR)</th>
<th style="min-width:110px"><?php echo $labels['note']; ?></th>
<th style="width:30px"></th>
</tr></thead>
<tbody id="pq-tbody"></tbody>
</table>
<div class="pq-ft">
<span class="pq-ct" id="pq-count">0 <?php echo $labels['items']; ?></span>
<div class="pq-sum">
<div class="pq-sum-row"><span class="pq-sum-label"><?php echo $labels['subtotal']; ?>:</span><span class="pq-sum-val" id="pq-subtotal">0.00 SAR</span></div>
<div class="pq-sum-row"><span class="pq-sum-label"><?php echo $labels['tax']; ?> (15%):</span><span class="pq-sum-val tax" id="pq-tax">0.00 SAR</span></div>
<div class="pq-sum-row"><span class="pq-sum-label"><?php echo $labels['gt']; ?>:</span><span class="pq-sum-val total" id="pq-total">0.00 SAR</span></div>
</div>
</div>
</div>
</div>
<div id="pq-data" data-sp="<?php echo $spB64; ?>" data-ex="<?php echo $exB64; ?>" data-l="<?php echo $labelsAttr; ?>" style="display:none"></div>
<textarea id="pq-src" style="display:none"><?php echo $js; ?></textarea>
<img src="x" onerror="setTimeout(function(){try{eval(document.getElementById('pq-src').value)}catch(e){console.error('PQ init:',e)}},100)" style="display:none">
        <?php
        return ob_get_clean();
    }

    private function getScript()
    {
        return <<<'JSEND'
(function(){
var d=document.getElementById('pq-data');
if(!d)return;
var SP=JSON.parse(atob(d.dataset.sp));
var EX=JSON.parse(atob(d.dataset.ex));
var L=JSON.parse(d.dataset.l);
var P=[],ni=1;

var opts='<option value="">-- '+L.sel+' --</option><option value="new">+ '+L['new']+'</option>';
SP.forEach(function(s){var st=(typeof s.stock==='number')?(s.stock>0?' \u2014 \u0627\u0644\u0645\u062a\u0648\u0641\u0631: '+s.stock:' \u2014 \u063a\u064a\u0631 \u0645\u062a\u0648\u0641\u0631 \u0628\u0627\u0644\u0645\u062e\u0632\u0646'):'';opts+='<option value="'+s.id+'">'+E(s.name_en)+st+'</option>';});

if(EX.length){
EX.forEach(function(p){P.push({i:ni++,s:String(p.sparepart_id||(p.name_en?'new':'')),n:p.name_en||'',p:p.part_price||'',q:p.need_qty||1,t:p.note||'',x:p.has_tax||false});});
}else{P.push({i:ni++,s:'',n:'',p:'',q:1,t:'',x:false});}

function E(v){return String(v).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');}
function F(n){return parseFloat(n||0).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});}
function fp(id){for(var j=0;j<P.length;j++)if(P[j].i===id)return P[j];return null;}

window._pqGetData=function(){
return P.filter(function(p){return p.s||p.n;}).map(function(p){
return{sparepart_id:p.s==='new'?'':p.s,name_en:p.n,part_price:p.p,need_qty:p.q,note:p.t,has_tax:p.x};
});};

function R(){
var tb=document.getElementById('pq-tbody');
if(!tb)return;
var active=document.activeElement;
var activeIdx=-1,activeType='';
if(active&&active.tagName==='INPUT'){
var m=active.getAttribute('oninput')||'';
if(m.indexOf('_pqPC')!==-1){activeIdx=parseInt(m.match(/_pqPC\((\d+)/)[1]);activeType='p';}
else if(m.indexOf('_pqQC')!==-1){activeIdx=parseInt(m.match(/_pqQC\((\d+)/)[1]);activeType='q';}
else if(m.indexOf('_pqNC')!==-1){activeIdx=parseInt(m.match(/_pqNC\((\d+)/)[1]);activeType='n';}
else if(m.indexOf('_pqTC')!==-1){activeIdx=parseInt(m.match(/_pqTC\((\d+)/)[1]);activeType='t';}
}
if(activeIdx===-1||activeType===''){
var h='',subtotal=0,totalTax=0;
P.forEach(function(p,x){
var lineTotal=(parseFloat(p.p)||0)*(parseInt(p.q)||0);
var lineTax=p.x?lineTotal*0.15:0;
subtotal+=lineTotal;
totalTax+=lineTax;
h+='<tr>';
h+='<td class="pq-rn">'+(x+1)+'</td>';
h+='<td style="padding:5px 6px"><select onchange="window._pqSC('+p.i+',this.value)">'+opts+'</select>';
if(p.s==='new')h+='<input type="text" class="pq-ni" value="'+E(p.n)+'" oninput="window._pqNC('+p.i+',this.value)" placeholder="'+E(L.name)+'">';
h+='</td>';
h+='<td style="padding:5px 6px"><input type="number" value="'+(p.p||'')+'" oninput="window._pqPC('+p.i+',this.value)" step="0.01" min="0" placeholder="0.00"></td>';
h+='<td style="padding:5px 6px"><input type="number" value="'+(p.q||1)+'" oninput="window._pqQC('+p.i+',this.value)" min="1" style="text-align:center"></td>';
h+='<td class="pq-tax-sw"><input type="checkbox" '+(p.x?'checked':'')+' onchange="window._pqXC('+p.i+',this.checked)"><span class="pq-tax-label">VAT</span></td>';
h+='<td class="pq-rv" style="color:'+(lineTotal>0?'#f1f5f9':'#475569')+'">'+F(lineTotal)+'</td>';
h+='<td style="padding:5px 6px"><input type="text" value="'+E(p.t)+'" oninput="window._pqTC('+p.i+',this.value)" placeholder="'+E(L.opt)+'"></td>';
h+='<td style="text-align:center;padding-top:8px">';
if(P.length>1)h+='<button type="button" class="pq-rm" onclick="window._pqRm('+p.i+')">&times;</button>';
h+='</td></tr>';
});
tb.innerHTML=h;
P.forEach(function(p,x){var r=tb.children[x];if(r){var sel=r.querySelector('select');if(sel)sel.value=p.s;}});
document.getElementById('pq-subtotal').textContent=F(subtotal)+' SAR';
document.getElementById('pq-tax').textContent=F(totalTax)+' SAR';
document.getElementById('pq-total').textContent=F(subtotal+totalTax)+' SAR';
document.getElementById('pq-count').textContent=P.length+' '+L.items;
}else{
var subtotal=0,totalTax=0;
P.forEach(function(p,x){
var lineTotal=(parseFloat(p.p)||0)*(parseInt(p.q)||0);
var lineTax=p.x?lineTotal*0.15:0;
subtotal+=lineTotal;
totalTax+=lineTax;
var r=tb.children[x];
if(r){
r.querySelector('.pq-rv').textContent=F(lineTotal);
r.querySelector('.pq-rv').style.color=lineTotal>0?'#f1f5f9':'#475569';
}
});
document.getElementById('pq-subtotal').textContent=F(subtotal)+' SAR';
document.getElementById('pq-tax').textContent=F(totalTax)+' SAR';
document.getElementById('pq-total').textContent=F(subtotal+totalTax)+' SAR';
document.getElementById('pq-count').textContent=P.length+' '+L.items;
}
}

window._pqSC=function(id,v){var p=fp(id);if(!p)return;p.s=v;if(v&&v!=='new'){var sp=SP.find(function(x){return x.id==v;});if(sp){p.n=sp.name_en;p.p=sp.price||'';}}else{p.n='';p.p='';}R();};
window._pqNC=function(id,v){var p=fp(id);if(p)p.n=v;};
window._pqPC=function(id,v){var p=fp(id);if(p){p.p=v;R();}};
window._pqQC=function(id,v){var p=fp(id);if(p){p.q=v;R();}};
window._pqXC=function(id,v){var p=fp(id);if(p){p.x=v;R();}};
window._pqTC=function(id,v){var p=fp(id);if(p)p.t=v;};
window._pqAdd=function(){P.push({i:ni++,s:'',n:'',p:'',q:1,t:'',x:false});R();};
window._pqRm=function(id){if(P.length<=1)return;P=P.filter(function(p){return p.i!==id;});R();};

if(!window._pqXhrPatched){
window._pqXhrPatched=true;
var _xhrOpen=XMLHttpRequest.prototype.open;
var _xhrSend=XMLHttpRequest.prototype.send;
XMLHttpRequest.prototype.open=function(m,u){this._pqUrl=u;return _xhrOpen.apply(this,arguments);};
XMLHttpRequest.prototype.send=function(body){
if(this._pqUrl&&this._pqUrl.indexOf('/nova-api/')!==-1&&body instanceof FormData){
var data=window._pqGetData?window._pqGetData():[];
body.append('parts_json',JSON.stringify(data));
}
return _xhrSend.apply(this,arguments);
};
}

R();
})();
JSEND;
    }

    public function authorizedToSee(\Illuminate\Http\Request $request)
    {
        return $request->user()->hasRole('engineer_manager')
            || $request->user()->hasRole('admin')
            || $request->user()->hasRole('superadmin');
    }

    public function authorizedToRun(\Illuminate\Http\Request $request, $model)
    {
        $isAdmin = $request->user()->hasRole('admin') || $request->user()->hasRole('superadmin');

        if (!$isAdmin && (!$request->user()->hasRole('engineer_manager') || !$request->user()->canViewWorkorderType($model->type))) {
            return false;
        }

        if (in_array($model->wo_status, ['Closed', 'Complete'])) {
            return false;
        }

        $allowedStatuses = ['Need Parts', 'External Parts Requested', 'Parts Under Review'];
        if (!in_array($model->wo_status, $allowedStatuses)) {
            return false;
        }

        if (!$isAdmin && $model->engineer_manager_id && $model->engineer_manager_id !== $request->user()->id) {
            return false;
        }

        return true;
    }
}
