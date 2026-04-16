<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Submit Parts Quotation') }} - {{ $workorder->no }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        [x-cloak] { display: none !important; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; }
        input[type="text"], input[type="number"], select, textarea {
            border: 1px solid #d1d5db;
            border-radius: 0.375rem;
            padding: 0.4rem 0.65rem;
            font-size: 0.8125rem;
            width: 100%;
            outline: none;
            transition: border-color 0.15s, box-shadow 0.15s;
            background: #fff;
        }
        input:focus, select:focus, textarea:focus {
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99,102,241,0.12);
        }
        input[type="number"] { -moz-appearance: textfield; }
        input[type="number"]::-webkit-outer-spin-button,
        input[type="number"]::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
        .rtl-flip { direction: ltr; }
        [dir="rtl"] .rtl-flip { direction: rtl; }
    </style>
</head>
<body class="bg-gray-100 min-h-screen" x-cloak>

    {{-- Header --}}
    <header class="bg-[#1e293b] shadow-lg sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-14">
                <div class="flex items-center gap-3">
                    <a href="/resources/corrective-workorders"
                       class="flex items-center gap-1.5 text-gray-300 hover:text-white transition text-sm">
                        <svg class="w-4 h-4 {{ app()->getLocale() === 'ar' ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                        </svg>
                        {{ __('Corrective WO') }}
                    </a>
                    <span class="text-gray-600 text-xs">|</span>
                    <h1 class="text-white text-sm font-semibold">{{ __('Submit Parts Quotation') }}</h1>
                </div>
                <div class="text-xs text-gray-400">
                    {{ auth()->user()->name }}
                </div>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6" x-data="partsForm()">

        {{-- Error Messages --}}
        @if ($errors->any())
            <div class="mb-5 bg-red-50 border border-red-200 rounded-lg p-3">
                <ul class="text-red-700 text-sm space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- WO Info Card --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5 mb-5">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div>
                    <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wider mb-0.5">{{ __('Workorder') }}</p>
                    <p class="text-base font-bold text-gray-900">{{ $workorder->no }}</p>
                </div>
                <div>
                    <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wider mb-0.5">{{ __('Equipment') }}</p>
                    <p class="text-sm text-gray-800">{{ $workorder->equipment?->code ?? '-' }}</p>
                    <p class="text-xs text-gray-500">{{ $workorder->equipment?->equipname?->name_en ?? '' }}</p>
                </div>
                <div>
                    <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wider mb-0.5">{{ __('Status') }}</p>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-800">
                        {{ __($workorder->wo_status) }}
                    </span>
                </div>
                <div>
                    <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wider mb-0.5">{{ __('Site') }}</p>
                    <p class="text-sm text-gray-800">{{ $workorder->equipment?->site?->name_en ?? '-' }}</p>
                </div>
            </div>
        </div>

        <form id="quotation-form" action="{{ route('parts-quotation.store', $workorder->id) }}" method="POST">
            @csrf

            {{-- Parts Table --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 mb-5">
                <div class="px-5 py-3 border-b border-gray-200 flex justify-between items-center">
                    <h2 class="text-sm font-bold text-gray-800">{{ __('Parts List') }}</h2>
                    <button type="button"
                            @click="addPart()"
                            class="inline-flex items-center gap-1 px-3 py-1.5 bg-indigo-50 text-indigo-700 border border-indigo-200 rounded-lg text-xs font-semibold hover:bg-indigo-100 transition">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                        </svg>
                        {{ __('Add Part') }}
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-gray-50 border-b border-gray-200">
                                <th class="px-3 py-2.5 text-[10px] font-bold text-gray-500 uppercase tracking-wider text-center w-10">#</th>
                                <th class="px-3 py-2.5 text-[10px] font-bold text-gray-500 uppercase tracking-wider text-start" style="min-width:220px">{{ __('Spare Part') }}</th>
                                <th class="px-3 py-2.5 text-[10px] font-bold text-gray-500 uppercase tracking-wider text-start" style="min-width:110px">{{ __('Unit Price') }} (SAR)</th>
                                <th class="px-3 py-2.5 text-[10px] font-bold text-gray-500 uppercase tracking-wider text-center w-20">{{ __('Qty') }}</th>
                                <th class="px-3 py-2.5 text-[10px] font-bold text-gray-500 uppercase tracking-wider text-end" style="min-width:100px">{{ __('Total') }} (SAR)</th>
                                <th class="px-3 py-2.5 text-[10px] font-bold text-gray-500 uppercase tracking-wider text-start" style="min-width:140px">{{ __('Note') }}</th>
                                <th class="px-3 py-2.5 w-10"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="(part, index) in parts" :key="part._id">
                                <tr class="border-b border-gray-100 hover:bg-gray-50/60 transition-colors">
                                    {{-- Row Number --}}
                                    <td class="px-3 py-2 text-center text-xs font-medium text-gray-400" x-text="index + 1"></td>

                                    {{-- Spare Part --}}
                                    <td class="px-3 py-2">
                                        <select x-model="part.sparepart_id"
                                                @change="sparepartChanged(index)"
                                                class="!py-1.5">
                                            <option value="">-- {{ __('Select Spare Part') }} --</option>
                                            <option value="new">+ {{ __('New Part') }}</option>
                                            <template x-for="sp in spareparts" :key="sp.id">
                                                <option :value="sp.id" x-text="sp.name_en"></option>
                                            </template>
                                        </select>
                                        <div x-show="part.sparepart_id === 'new'" x-transition class="mt-1">
                                            <input type="text"
                                                   x-model="part.name_en"
                                                   :placeholder="'{{ __('Enter part name...') }}'"
                                                   class="!py-1.5 !border-amber-300 !bg-amber-50 focus:!border-amber-500">
                                        </div>
                                        {{-- Hidden form inputs --}}
                                        <input type="hidden" :name="'parts['+index+'][sparepart_id]'" :value="part.sparepart_id === 'new' ? '' : part.sparepart_id">
                                        <input type="hidden" :name="'parts['+index+'][name_en]'" :value="part.name_en">
                                    </td>

                                    {{-- Unit Price --}}
                                    <td class="px-3 py-2">
                                        <input type="number"
                                               x-model.number="part.part_price"
                                               :name="'parts['+index+'][part_price]'"
                                               step="0.01" min="0"
                                               placeholder="0.00"
                                               class="!py-1.5 rtl-flip">
                                    </td>

                                    {{-- Quantity --}}
                                    <td class="px-3 py-2">
                                        <input type="number"
                                               x-model.number="part.need_qty"
                                               :name="'parts['+index+'][need_qty]'"
                                               min="1"
                                               class="!py-1.5 text-center rtl-flip">
                                    </td>

                                    {{-- Total --}}
                                    <td class="px-3 py-2 text-end">
                                        <span class="text-sm font-semibold"
                                              :class="rowTotal(index) > 0 ? 'text-gray-800' : 'text-gray-300'"
                                              x-text="formatCurrency(rowTotal(index))"></span>
                                    </td>

                                    {{-- Note --}}
                                    <td class="px-3 py-2">
                                        <input type="text"
                                               x-model="part.note"
                                               :name="'parts['+index+'][note]'"
                                               :placeholder="'{{ __('Optional') }}'"
                                               class="!py-1.5">
                                    </td>

                                    {{-- Remove --}}
                                    <td class="px-3 py-2 text-center">
                                        <button type="button"
                                                @click="removePart(index)"
                                                x-show="parts.length > 1"
                                                class="p-1 text-gray-300 hover:text-red-500 transition rounded hover:bg-red-50">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                            </svg>
                                        </button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                        <tfoot>
                            <tr class="bg-gray-50 border-t-2 border-gray-200">
                                <td colspan="4" class="px-3 py-3 text-end">
                                    <span class="text-xs font-bold text-gray-500 uppercase tracking-wider">{{ __('Grand Total') }}</span>
                                </td>
                                <td class="px-3 py-3 text-end">
                                    <span class="text-lg font-bold text-indigo-600" x-text="formatCurrency(grandTotal) + ' SAR'"></span>
                                </td>
                                <td colspan="2" class="px-3 py-3 text-center">
                                    <span class="text-xs text-gray-400" x-text="parts.length + ' {{ __('items') }}'"></span>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            {{-- Notes --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5 mb-5">
                <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">{{ __('Additional Notes') }}</label>
                <textarea name="notes"
                          x-model="notes"
                          rows="2"
                          placeholder="{{ __('Optional notes about the parts quotation...') }}"
                          class="!text-sm"></textarea>
            </div>

            {{-- Actions --}}
            <div class="flex justify-between items-center pb-8">
                <a href="/resources/corrective-workorders"
                   class="px-4 py-2 text-gray-600 bg-white border border-gray-300 rounded-lg text-sm font-medium hover:bg-gray-50 transition shadow-sm">
                    {{ __('Cancel') }}
                </a>
                <button type="button"
                        @click="submitForm()"
                        :disabled="submitting"
                        class="px-6 py-2.5 bg-indigo-600 text-white rounded-lg text-sm font-bold hover:bg-indigo-700 transition shadow-sm disabled:opacity-50 disabled:cursor-not-allowed flex items-center gap-2">
                    <svg x-show="submitting" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    <span x-text="submitting ? '{{ __('Submitting...') }}' : '{{ __('Submit Quotation') }}'"></span>
                </button>
            </div>
        </form>
    </main>

    @php
        $partsData = $existingParts->count() > 0
            ? $existingParts->map(function ($p) {
                return [
                    'sparepart_id' => $p->sparepart_id ? (string)$p->sparepart_id : '',
                    'name_en' => $p->name_en ?? '',
                    'part_price' => $p->part_price ?? '',
                    'need_qty' => $p->need_qty ?? 1,
                    'note' => $p->note ?? '',
                ];
            })->values()
            : [];
    @endphp

    <script>
        let _nextId = 1;

        function partsForm() {
            const existingParts = @json($partsData);

            const initialParts = existingParts.length > 0
                ? existingParts.map(p => ({ ...p, _id: _nextId++ }))
                : [{ sparepart_id: '', name_en: '', part_price: '', need_qty: 1, note: '', _id: _nextId++ }];

            return {
                spareparts: @json($spareparts),
                parts: initialParts,
                notes: @json($workorder->parts_quotation ?? ''),
                submitting: false,

                addPart() {
                    this.parts.push({
                        sparepart_id: '',
                        name_en: '',
                        part_price: '',
                        need_qty: 1,
                        note: '',
                        _id: _nextId++,
                    });
                },

                removePart(index) {
                    if (this.parts.length > 1) {
                        this.parts.splice(index, 1);
                    }
                },

                sparepartChanged(index) {
                    const part = this.parts[index];
                    if (part.sparepart_id && part.sparepart_id !== 'new') {
                        const sp = this.spareparts.find(s => s.id == part.sparepart_id);
                        if (sp) {
                            part.name_en = sp.name_en;
                            part.part_price = sp.price || '';
                        }
                    } else if (part.sparepart_id === 'new') {
                        part.name_en = '';
                        part.part_price = '';
                    } else {
                        part.name_en = '';
                        part.part_price = '';
                    }
                },

                rowTotal(index) {
                    const p = this.parts[index];
                    return (parseFloat(p.part_price) || 0) * (parseInt(p.need_qty) || 0);
                },

                get grandTotal() {
                    let total = 0;
                    for (let i = 0; i < this.parts.length; i++) {
                        total += this.rowTotal(i);
                    }
                    return total;
                },

                formatCurrency(num) {
                    return new Intl.NumberFormat('en-US', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2,
                    }).format(num);
                },

                submitForm() {
                    const validParts = this.parts.filter(p => p.sparepart_id || p.name_en);
                    if (validParts.length === 0) {
                        alert(@json(__('Please add at least one part with a name or selection.')));
                        return;
                    }

                    for (let i = 0; i < this.parts.length; i++) {
                        const p = this.parts[i];
                        if (!p.sparepart_id && !p.name_en) continue;

                        if (p.sparepart_id === 'new' && !p.name_en.trim()) {
                            alert(@json(__('Please enter a name for part')) + ' #' + (i + 1));
                            return;
                        }
                        if (!p.part_price || parseFloat(p.part_price) <= 0) {
                            alert(@json(__('Please enter a valid price for part')) + ' #' + (i + 1));
                            return;
                        }
                    }

                    this.submitting = true;
                    document.getElementById('quotation-form').submit();
                },
            };
        }
    </script>
</body>
</html>
