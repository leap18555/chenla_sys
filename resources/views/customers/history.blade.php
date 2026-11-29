@extends('layouts.master')

@section('title', 'ប្រវត្តិប្រតិបត្តិការអតិថិជន | ធនាគារ ចេនឡា (Customer History)')

@section('content')
@php
    $provinceMap = [
        'Phnom Penh'       => 'ភ្នំពេញ',
        'Banteay Meanchey' => 'បន្ទាយមានជ័យ',
        'Battambang'       => 'បាត់ដំបង',
        'Kampong Cham'     => 'កំពង់ចាម',
        'Kampong Chhnang'  => 'កំពង់ឆ្នាំង',
        'Kampong Speu'     => 'កំពង់ស្ពឺ',
        'Kampong Thom'     => 'កំពង់ធំ',
        'Kampot'           => 'កំពត',
        'Kandal'           => 'កណ្តាល',
        'Kep'              => 'កែប',
        'Koh Kong'         => 'កោះកុង',
        'Kratie'           => 'ក្រចេះ',
        'Mondulkiri'       => 'មណ្ឌលគិរី',
        'Preah Vihear'     => 'ព្រះវិហារ',
        'Prey Veng'        => 'ព្រៃវែង',
        'Pursat'           => 'ពោធិ៍សាត់',
        'Ratanakiri'       => 'រតនគិរី',
        'Siem Reap'        => 'សៀមរាប',
        'Preah Sihanouk'   => 'ព្រះសីហនុ',
        'Stung Treng'      => 'ស្ទឹងត្រែង',
        'Svay Rieng'       => 'ស្វាយរៀង',
        'Takeo'            => 'តាកែវ',
        'Oddar Meanchey'   => 'ឧត្តរមានជ័យ',
        'Pailin'           => 'ប៉ៃលិន',
        'Tboung Khmum'     => 'ត្បូងឃ្មុំ'
    ];

    $cust = $selectedCustomer;
    $loans = $cust ? $cust->loans()->with('repayments')->latest()->get() : collect();
    $collaterals = $cust ? $cust->collaterals()->latest()->get() : collect();

    // Collect all repayments across all loans of this customer
    $repayments = collect();
    if ($cust && $loans->isNotEmpty()) {
        foreach ($loans as $loan) {
            if ($loan->repayments) {
                foreach ($loan->repayments as $rep) {
                    $rep->loan_number = $loan->loan_number ?? ('LN-' . str_pad($loan->id, 4, '0', STR_PAD_LEFT));
                    $repayments->push($rep);
                }
            }
        }
        $repayments = $repayments->sortByDesc('payment_date');
    }

    // Financial totals
    $totalBorrowed = (float) $loans->sum('amount');
    $totalPayable = (float) $loans->sum('total_payable');
    $totalRepaid = (float) $repayments->sum('amount_paid');
    $remainingBalance = max(0, $totalPayable - $totalRepaid);
    if ($remainingBalance === 0 && $totalPayable === 0 && $totalBorrowed > 0) {
        $remainingBalance = max(0, $totalBorrowed - $totalRepaid);
    }

    $activeLoansCount = $loans->filter(fn($l) => strcasecmp((string) $l->status, 'Active') === 0)->count();
    $closedLoansCount = $loans->filter(fn($l) => in_array(strtolower((string) $l->status), ['paid', 'closed', 'completed'], true))->count();
    $vaultedCollaterals = $collaterals->filter(fn($col) => in_array((string) $col->status, ['កំពុងរក្សាទុក', 'in_storage'], true));

    // Build timeline events
    $timelineEvents = collect();
    if ($cust) {
        // Event 1: Registration
        $timelineEvents->push([
            'date' => $cust->created_at ? $cust->created_at->format('Y-m-d H:i') : null,
            'title' => 'ចុះឈ្មោះអតិថិជនក្នុងប្រព័ន្ធ (Registered Customer)',
            'desc' => 'អតិថិជនបានចុះឈ្មោះគណនីផ្លូវការជាមួយ ធនាគារ ចេនឡា',
            'icon' => 'bi-person-check-fill',
            'color' => 'bg-[#193b52] text-white',
        ]);

        // Event: Loans created
        foreach ($loans as $l) {
            $timelineEvents->push([
                'date' => $l->start_date ? \Carbon\Carbon::parse($l->start_date)->format('Y-m-d') : ($l->created_at ? $l->created_at->format('Y-m-d') : null),
                'title' => 'កិច្ចសន្យាកម្ចីត្រូវបានអនុម័ត: ' . ($l->loan_number ?? ('LN-' . str_pad($l->id, 4, '0', STR_PAD_LEFT))),
                'desc' => 'ទំហំកម្ចី $' . number_format($l->amount, 2) . ' • រយៈពេល ' . $l->duration . ' ខែ (' . ($l->status ?? 'Active') . ')',
                'icon' => 'bi-file-earmark-check-fill',
                'color' => 'bg-emerald-600 text-white',
            ]);
        }

        // Event: Repayments made
        foreach ($repayments as $r) {
            $timelineEvents->push([
                'date' => $r->payment_date ? \Carbon\Carbon::parse($r->payment_date)->format('Y-m-d') : null,
                'title' => 'ការបង់ប្រាក់សងត្រឡប់: $' . number_format($r->amount_paid, 2),
                'desc' => 'បង្កាន់ដៃ #' . ($r->receipt_code ?? 'RC-' . $r->id) . ' សម្រាប់កិច្ចសន្យា ' . ($r->loan_number ?? '') . ' (' . ($r->payment_method ?? 'សាច់ប្រាក់') . ')',
                'icon' => 'bi-cash-coin',
                'color' => 'bg-teal-600 text-white',
            ]);
        }

        // Event: Collaterals deposited
        foreach ($collaterals as $col) {
            $timelineEvents->push([
                'date' => $col->received_date ? \Carbon\Carbon::parse($col->received_date)->format('Y-m-d') : null,
                'title' => 'ដាក់តម្កល់ទ្រព្យបញ្ចាំ: ' . $col->type,
                'desc' => 'តម្លៃប៉ាន់ស្មាន $' . number_format($col->value, 2) . ' • លេខប័ណ្ណ: ' . ($col->document_number ?? 'គ្មាន') . ' (' . $col->status . ')',
                'icon' => 'bi-shield-lock-fill',
                'color' => 'bg-amber-600 text-white',
            ]);
        }

        $timelineEvents = $timelineEvents->sortByDesc('date');
    }
@endphp

<div x-data="{
        activeTab: 'loans',
        printStatement() {
            window.print();
        }
     }"
     class="relative min-h-screen bg-[#f4f7f9] font-khmer p-4 sm:p-6 lg:p-8 overflow-hidden">

    <!-- Subtle Khmer Diamond Pattern Background -->
    <div class="pointer-events-none fixed inset-0 opacity-[0.45] print:hidden"
         style="background-image: url(&quot;data:image/svg+xml,%3Csvg width='64' height='64' viewBox='0 0 64 64' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' stroke='%23cbd5e1' stroke-width='0.75'%3E%3Cpath d='M32 4 L60 32 L32 60 L4 32 Z'/%3E%3Cpath d='M32 16 L48 32 L32 48 L16 32 Z'/%3E%3Ccircle cx='32' cy='32' r='2.5'/%3E%3C/g%3E%3C/svg%3E&quot;);">
    </div>

    <div class="relative z-10 max-w-7xl mx-auto space-y-6">

        <!-- Top Card Header (Screen Only) -->
        <div class="rounded-2xl bg-white border border-slate-200/80 shadow-[0_8px_30px_rgb(15,41,66,0.04)] overflow-hidden print:hidden">
            <div class="h-1.5 w-full bg-gradient-to-r from-[#142d42] via-[#1e5158] to-[#4caf7c]"></div>

            <div class="p-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="flex items-start sm:items-center gap-4">
                    <!-- Brand Emblem -->
                    <div class="w-12 h-12 rounded-2xl bg-[#193b52] text-white font-extrabold text-base flex items-center justify-center shrink-0 shadow-sm tracking-wider">
                        CH
                    </div>
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h1 class="text-xl sm:text-2xl font-bold text-[#142d42] tracking-tight">
                                ប្រវត្តិប្រតិបត្តិការអតិថិជន
                            </h1>
                            <span class="text-xs font-semibold px-2.5 py-0.5 rounded-md bg-[#193b52]/10 text-[#142d42] border border-[#193b52]/20">
                                របាយការណ៍ហិរញ្ញវត្ថុអតិថិជន
                            </span>
                            <span class="hidden sm:inline-block text-xs font-semibold text-slate-400 border-l border-slate-200 pl-2">
                                Chhenla Bank PLC.
                            </span>
                        </div>
                        <p class="text-xs sm:text-sm text-slate-500 mt-1">
                            ពិនិត្យមើលប្រវត្តិកិច្ចសន្យាកម្ចី កំណត់ត្រាសងប្រាក់ ទ្រព្យបញ្ចាំ និងបន្ទាត់ពេលវេលាប្រតិបត្តិការក្នុងប្រព័ន្ធ <span class="text-[#4caf7c] font-semibold">ធនាគារ ចេនឡា</span>។
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <!-- Print Statement Button -->
                    <button type="button" @click="printStatement()"
                            class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-semibold text-white bg-[#142d42] hover:bg-[#1e5158] active:scale-[0.98] transition-all shadow-sm">
                        <i class="bi bi-printer-fill"></i>
                        <span>បោះពុម្ពរបាយការណ៍ (Print)</span>
                    </button>

                    <!-- Link to Old Customers -->
                    <a href="{{ route('customers.old') }}"
                       class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-semibold text-[#142d42] bg-slate-100 hover:bg-slate-200 border border-slate-200 transition-all shadow-xs">
                        <i class="bi bi-person-check-fill text-[#1e5158]"></i>
                        <span>អតិថិជនចាស់</span>
                    </a>

                    <!-- Link to All Customers -->
                    <a href="{{ route('customers.index') }}"
                       class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-semibold text-slate-700 bg-white hover:bg-slate-50 border border-slate-300 transition-all shadow-xs">
                        <i class="bi bi-arrow-left"></i>
                        <span>ត្រឡប់ទៅបញ្ជី</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- Printable Document Header (Print Only) -->
        <div class="hidden print:block bg-white p-6 border-b-2 border-slate-800">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-2xl font-black text-slate-900">ធនាគារ ចេនឡា ភីអិលស៊ី (CHHENLA BANK PLC.)</h2>
                    <p class="text-xs text-slate-600 mt-1">ប្រព័ន្ធគ្រប់គ្រងឥណទាន និងប្រតិបត្តិការអតិថិជន • របាយការណ៍ប្រវត្តិហិរញ្ញវត្ថុអតិថិជន</p>
                </div>
                <div class="text-right text-xs text-slate-600">
                    <p>កាលបរិច្ឆេទបោះពុម្ព: {{ date('d/m/Y H:i') }}</p>
                    <p class="font-bold text-slate-800">របាយការណ៍សម្ងាត់ផ្លូវការ</p>
                </div>
            </div>
        </div>

        <!-- Customer Selector Bar (Screen Only) -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-[0_4px_20px_rgb(15,41,66,0.03)] flex flex-col sm:flex-row sm:items-center justify-between gap-4 print:hidden">
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-lg bg-[#4caf7c]/15 text-[#3f996a] flex items-center justify-center font-bold">
                    <i class="bi bi-search text-sm"></i>
                </div>
                <label for="customerSelector" class="text-xs sm:text-sm font-bold text-[#142d42]">
                    ជ្រើសរើសអតិថិជនដើម្បីមើលប្រវត្តិ (Select Customer):
                </label>
            </div>

            <div class="relative w-full sm:w-80">
                <select id="customerSelector"
                        onchange="if (this.value) window.location.href = '{{ url('customers') }}/' + this.value + '/history';"
                        class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm font-semibold text-slate-800 focus:bg-white focus:border-[#4caf7c] focus:ring-2 focus:ring-[#4caf7c]/20 focus:outline-none transition-all cursor-pointer">
                    <option value="" disabled {{ !$cust ? 'selected' : '' }}>-- ជ្រើសរើសអតិថិជន --</option>
                    @foreach($customers as $c)
                        <option value="{{ $c->id }}" {{ $cust && $cust->id == $c->id ? 'selected' : '' }}>
                            {{ $c->name }} ({{ $c->phone ?? 'គ្មានលេខ' }} • #CUS-{{ str_pad($c->id, 4, '0', STR_PAD_LEFT) }})
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        @if($cust)
        <!-- Selected Customer Profile Hero Card -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_8px_30px_rgb(15,41,66,0.04)] overflow-hidden">
            <div class="h-1 w-full bg-gradient-to-r from-[#142d42] via-[#1e5158] to-[#4caf7c]"></div>

            <div class="p-6 sm:p-7 flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
                <div class="flex items-start sm:items-center gap-4">
                    <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-[#142d42] to-[#1e5158] text-white font-extrabold text-xl flex items-center justify-center shrink-0 shadow-md border-2 border-white">
                        {{ strtoupper(mb_substr($cust->name, 0, 2)) }}
                    </div>
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h2 class="text-xl sm:text-2xl font-extrabold text-[#142d42]">
                                {{ $cust->name }}
                            </h2>
                            <span class="font-mono text-xs font-bold px-2 py-0.5 rounded-md bg-slate-100 text-slate-700">
                                #CUS-{{ str_pad($cust->id, 4, '0', STR_PAD_LEFT) }}
                            </span>
                            <span class="text-xs font-bold px-2.5 py-0.5 rounded-md bg-[#4caf7c]/15 text-[#2e7d56]">
                                គណនីសកម្ម
                            </span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-x-6 gap-y-1.5 mt-2.5 text-xs text-slate-600">
                            <div><i class="bi bi-telephone text-[#3f996a] mr-1.5"></i> {{ $cust->phone }}</div>
                            <div><i class="bi bi-envelope text-[#1e5158] mr-1.5"></i> {{ $cust->email ?? 'មិនមានអ៊ីមែល' }}</div>
                            <div><i class="bi bi-person-vcard text-amber-600 mr-1.5"></i> អត្តសញ្ញាណប័ណ្ណ: <span class="font-semibold text-slate-800">{{ $cust->id_number ?? 'គ្មាន' }}</span></div>
                            <div><i class="bi bi-briefcase text-slate-400 mr-1.5"></i> {{ $cust->job ?? 'ពាណិជ្ជករ' }}</div>
                            <div><i class="bi bi-gender-ambiguous text-slate-400 mr-1.5"></i> ភេទ: {{ $cust->gender ?? 'មិនបានបញ្ជាក់' }}</div>
                            <div class="truncate max-w-xs"><i class="bi bi-geo-alt text-rose-500 mr-1.5"></i> {{ $cust->pob ?? ($cust->district ?? 'កម្ពុជា') }}</div>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-2 self-stretch md:self-auto justify-end print:hidden">
                    <a href="{{ route('loans.create', ['customer_id' => $cust->id]) }}"
                       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold text-white bg-[#4caf7c] hover:bg-[#3f996a] transition shadow-sm">
                        <i class="bi bi-plus-circle"></i>
                        <span>ស្នើសុំកម្ចីថ្មី (New Loan)</span>
                    </a>
                    <a href="{{ route('customers.show', $cust->id) }}"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 border border-slate-200 transition">
                        <i class="bi bi-eye"></i>
                        <span>ប្រវត្តិរូប</span>
                    </a>
                </div>
            </div>

            <!-- Lifetime Financial Metrics for this customer -->
            <div class="grid grid-cols-2 lg:grid-cols-4 border-t border-slate-100 divide-x divide-y lg:divide-y-0 divide-slate-100 bg-slate-50/50">
                <div class="p-4 sm:p-5">
                    <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">ទំហំកម្ចីសរុប (Total Borrowed)</span>
                    <div class="text-xl sm:text-2xl font-black text-[#142d42] mt-1">
                        ${{ number_format($totalBorrowed, 2) }}
                    </div>
                    <div class="text-[11px] text-slate-400 mt-0.5">{{ $loans->count() }} កិច្ចសន្យា</div>
                </div>

                <div class="p-4 sm:p-5">
                    <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">ទឹកប្រាក់បានសងសរុប (Total Repaid)</span>
                    <div class="text-xl sm:text-2xl font-black text-[#3f996a] mt-1">
                        ${{ number_format($totalRepaid, 2) }}
                    </div>
                    <div class="text-[11px] text-slate-400 mt-0.5">{{ $repayments->count() }} លើកនៃការទូទាត់</div>
                </div>

                <div class="p-4 sm:p-5">
                    <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">សមតុល្យនៅសល់ (Remaining)</span>
                    <div class="text-xl sm:text-2xl font-black text-rose-600 mt-1">
                        ${{ number_format($remainingBalance, 2) }}
                    </div>
                    <div class="text-[11px] text-slate-400 mt-0.5">{{ $activeLoansCount }} កម្ចីកំពុងដំណើរការ</div>
                </div>

                <div class="p-4 sm:p-5">
                    <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">ទ្រព្យបញ្ចាំក្នុងឃ្លាំង (Vaulted)</span>
                    <div class="text-xl sm:text-2xl font-black text-amber-600 mt-1">
                        {{ $vaultedCollaterals->count() }} <span class="text-xs font-normal text-slate-500">មុខ</span>
                    </div>
                    <div class="text-[11px] text-slate-400 mt-0.5">តម្លៃប៉ាន់ស្មាន: ${{ number_format($vaultedCollaterals->sum('value'), 2) }}</div>
                </div>
            </div>
        </div>

        <!-- History Navigation Tabs (Screen Only) -->
        <div class="flex items-center gap-2 border-b border-slate-200 pb-2 print:hidden overflow-x-auto">
            <button type="button" @click="activeTab = 'loans'"
                    :class="activeTab === 'loans' ? 'bg-[#142d42] text-white shadow-sm' : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-200'"
                    class="px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold transition-all inline-flex items-center gap-2 shrink-0">
                <i class="bi bi-file-earmark-check"></i>
                <span>ប្រវត្តិកិច្ចសន្យាកម្ចី ({{ $loans->count() }})</span>
            </button>

            <button type="button" @click="activeTab = 'repayments'"
                    :class="activeTab === 'repayments' ? 'bg-[#142d42] text-white shadow-sm' : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-200'"
                    class="px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold transition-all inline-flex items-center gap-2 shrink-0">
                <i class="bi bi-cash-coin"></i>
                <span>កំណត់ត្រាសងប្រាក់ ({{ $repayments->count() }})</span>
            </button>

            <button type="button" @click="activeTab = 'collaterals'"
                    :class="activeTab === 'collaterals' ? 'bg-[#142d42] text-white shadow-sm' : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-200'"
                    class="px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold transition-all inline-flex items-center gap-2 shrink-0">
                <i class="bi bi-shield-lock"></i>
                <span>ប្រវត្តិទ្រព្យបញ្ចាំ ({{ $collaterals->count() }})</span>
            </button>

            <button type="button" @click="activeTab = 'timeline'"
                    :class="activeTab === 'timeline' ? 'bg-[#142d42] text-white shadow-sm' : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-200'"
                    class="px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold transition-all inline-flex items-center gap-2 shrink-0">
                <i class="bi bi-clock-history"></i>
                <span>បន្ទាត់ពេលវេលាប្រតិបត្តិការ</span>
            </button>
        </div>

        <!-- ============================================== -->
        <!-- TAB 1: LOAN HISTORY                            -->
        <!-- ============================================== -->
        <div x-show="activeTab === 'loans' || window.matchMedia('print').matches" class="space-y-4">
            <div class="rounded-2xl border border-slate-200/80 bg-white shadow-[0_8px_30px_rgb(15,41,66,0.04)] overflow-hidden">
                <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h3 class="font-bold text-base text-[#142d42]">កិច្ចសន្យាកម្ចីទាំងអស់ (All Loan Contracts)</h3>
                        <p class="text-xs text-slate-400">ប្រវត្តិនៃការខ្ចីប្រាក់ សមតុល្យ និងលក្ខខណ្ឌកិច្ចសន្យា</p>
                    </div>
                    <span class="text-xs font-bold px-2.5 py-1 rounded-md bg-slate-100 text-slate-700">
                        {{ $loans->count() }} កិច្ចសន្យា
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead class="bg-slate-50/80 border-b border-slate-100 text-slate-500 font-bold uppercase tracking-wider text-[11px]">
                            <tr>
                                <th class="py-3.5 px-5">លេខកូដកម្ចី</th>
                                <th class="py-3.5 px-5">គោលបំណង & ប្រភេទ</th>
                                <th class="py-3.5 px-5">ទំហំកម្ចី ($)</th>
                                <th class="py-3.5 px-5">អត្រាការប្រាក់</th>
                                <th class="py-3.5 px-5">រយៈពេល</th>
                                <th class="py-3.5 px-5">បង់ប្រចាំខែ</th>
                                <th class="py-3.5 px-5">ស្ថានភាព</th>
                                <th class="py-3.5 px-5 text-right print:hidden">សកម្មភាព</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            @forelse($loans as $loan)
                            <tr class="hover:bg-slate-50/60 transition">
                                <td class="py-3.5 px-5 font-mono font-bold text-[#142d42]">
                                    {{ $loan->loan_number ?? ('LN-' . str_pad($loan->id, 4, '0', STR_PAD_LEFT)) }}
                                </td>
                                <td class="py-3.5 px-5">
                                    <div class="font-semibold text-slate-800">{{ $loan->purpose ?? 'កម្ចីអាជីវកម្ម' }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $loan->type ?? 'ស្តង់ដារ' }} • {{ $loan->method ?? 'Declining' }}</div>
                                </td>
                                <td class="py-3.5 px-5 font-extrabold text-[#142d42] text-sm">
                                    ${{ number_format($loan->amount, 2) }}
                                </td>
                                <td class="py-3.5 px-5 font-semibold text-emerald-700">
                                    {{ $loan->interest_rate }}%
                                </td>
                                <td class="py-3.5 px-5">
                                    {{ $loan->duration }} ខែ
                                </td>
                                <td class="py-3.5 px-5 font-semibold text-slate-800">
                                    ${{ number_format($loan->monthly_payment ?? 0, 2) }}
                                </td>
                                <td class="py-3.5 px-5">
                                    @if(strcasecmp((string) $loan->status, 'Active') === 0)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-[#4caf7c]/15 text-[#2e7d56]">
                                            <span class="w-1.5 h-1.5 rounded-full bg-[#4caf7c]"></span> កំពុងដំណើរការ
                                        </span>
                                    @elseif(in_array(strtolower((string) $loan->status), ['paid', 'closed', 'completed'], true))
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-blue-50 text-blue-700">
                                            <i class="bi bi-check-circle-fill text-[10px]"></i> បង់ផ្តាច់រួច
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-600">
                                            {{ $loan->status ?? 'មិនទាន់អនុម័ត' }}
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-5 text-right print:hidden">
                                    <a href="{{ route('loans.show', $loan->id) }}"
                                       class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold inline-flex items-center gap-1 transition">
                                        <i class="bi bi-eye"></i>
                                        <span>ពិនិត្យ</span>
                                    </a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="py-12 text-center text-slate-400">
                                    អតិថិជននេះមិនទាន់មានកិច្ចសន្យាកម្ចីនៅឡើយទេ
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ============================================== -->
        <!-- TAB 2: REPAYMENT LOGS                          -->
        <!-- ============================================== -->
        <div x-show="activeTab === 'repayments' || window.matchMedia('print').matches" class="space-y-4">
            <div class="rounded-2xl border border-slate-200/80 bg-white shadow-[0_8px_30px_rgb(15,41,66,0.04)] overflow-hidden">
                <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h3 class="font-bold text-base text-[#142d42]">ប្រវត្តិការបង់ប្រាក់សង (Repayment Ledger)</h3>
                        <p class="text-xs text-slate-400">កំណត់ត្រាវិក្កយបត្របង់ប្រាក់សងដើម និងការប្រាក់ទាំងអស់</p>
                    </div>
                    <span class="text-xs font-bold px-2.5 py-1 rounded-md bg-[#4caf7c]/15 text-[#2e7d56]">
                        សរុប: ${{ number_format($totalRepaid, 2) }}
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead class="bg-slate-50/80 border-b border-slate-100 text-slate-500 font-bold uppercase tracking-wider text-[11px]">
                            <tr>
                                <th class="py-3.5 px-5">លេខបង្កាន់ដៃ</th>
                                <th class="py-3.5 px-5">កិច្ចសន្យាកម្ចី</th>
                                <th class="py-3.5 px-5">កាលបរិច្ឆេទសង</th>
                                <th class="py-3.5 px-5">ទឹកប្រាក់បានបង់ ($)</th>
                                <th class="py-3.5 px-5">ប្រាក់ពិន័យ ($)</th>
                                <th class="py-3.5 px-5">វិធីសាស្រ្តទូទាត់</th>
                                <th class="py-3.5 px-5">សម្គាល់</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            @forelse($repayments as $rep)
                            <tr class="hover:bg-slate-50/60 transition">
                                <td class="py-3.5 px-5 font-mono font-bold text-teal-700">
                                    {{ $rep->receipt_code ?? ('RC-' . str_pad($rep->id, 5, '0', STR_PAD_LEFT)) }}
                                </td>
                                <td class="py-3.5 px-5 font-mono font-semibold text-slate-800">
                                    {{ $rep->loan_number }}
                                </td>
                                <td class="py-3.5 px-5 font-medium text-slate-600">
                                    {{ $rep->payment_date ? \Carbon\Carbon::parse($rep->payment_date)->format('d/m/Y') : '-' }}
                                </td>
                                <td class="py-3.5 px-5 font-extrabold text-[#3f996a] text-sm">
                                    ${{ number_format($rep->amount_paid, 2) }}
                                </td>
                                <td class="py-3.5 px-5 text-slate-500">
                                    ${{ number_format($rep->penalty_amount ?? 0, 2) }}
                                </td>
                                <td class="py-3.5 px-5">
                                    <span class="px-2 py-0.5 rounded text-[11px] font-semibold bg-slate-100 text-slate-700">
                                        {{ $rep->payment_method ?? 'សាច់ប្រាក់' }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-5 text-slate-400 truncate max-w-xs">
                                    {{ $rep->notes ?? '-' }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="py-12 text-center text-slate-400">
                                    មិនទាន់មានកំណត់ត្រាការបង់ប្រាក់សងនៅឡើយទេ
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ============================================== -->
        <!-- TAB 3: COLLATERAL HISTORY                      -->
        <!-- ============================================== -->
        <div x-show="activeTab === 'collaterals' || window.matchMedia('print').matches" class="space-y-4">
            <div class="rounded-2xl border border-slate-200/80 bg-white shadow-[0_8px_30px_rgb(15,41,66,0.04)] overflow-hidden">
                <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h3 class="font-bold text-base text-[#142d42]">ប្រវត្តិទ្រព្យបញ្ចាំ (Collateral Vault)</h3>
                        <p class="text-xs text-slate-400">ឯកសារកម្មសិទ្ធិដីធ្លី យានយន្ត និងទ្រព្យធានាក្នុងឃ្លាំងសុវត្ថិភាព</p>
                    </div>
                    <span class="text-xs font-bold px-2.5 py-1 rounded-md bg-amber-50 text-amber-700">
                        {{ $collaterals->count() }} មុខ
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead class="bg-slate-50/80 border-b border-slate-100 text-slate-500 font-bold uppercase tracking-wider text-[11px]">
                            <tr>
                                <th class="py-3.5 px-5">លេខកូដ</th>
                                <th class="py-3.5 px-5">ប្រភេទទ្រព្យ</th>
                                <th class="py-3.5 px-5">លេខប័ណ្ណ/ឯកសារ</th>
                                <th class="py-3.5 px-5">តម្លៃប៉ាន់ស្មាន ($)</th>
                                <th class="py-3.5 px-5">កាលបរិច្ឆេទទទួល</th>
                                <th class="py-3.5 px-5">ស្ថានភាពឃ្លាំង</th>
                                <th class="py-3.5 px-5 text-right print:hidden">ឯកសារភ្ជាប់</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            @forelse($collaterals as $col)
                            <tr class="hover:bg-slate-50/60 transition">
                                <td class="py-3.5 px-5 font-mono font-bold text-slate-500">
                                    #COL-{{ str_pad($col->id, 4, '0', STR_PAD_LEFT) }}
                                </td>
                                <td class="py-3.5 px-5">
                                    <div class="font-bold text-slate-800">{{ $col->type }}</div>
                                    <div class="text-[11px] text-slate-400 truncate max-w-xs">{{ $col->description ?? 'គ្មានការពិពណ៌នា' }}</div>
                                </td>
                                <td class="py-3.5 px-5 font-mono text-slate-800">
                                    {{ $col->document_number ?? 'គ្មានលេខប័ណ្ណ' }}
                                </td>
                                <td class="py-3.5 px-5 font-extrabold text-[#142d42] text-sm">
                                    ${{ number_format($col->value, 2) }}
                                </td>
                                <td class="py-3.5 px-5 text-slate-600">
                                    {{ $col->received_date ? \Carbon\Carbon::parse($col->received_date)->format('d/m/Y') : '-' }}
                                </td>
                                <td class="py-3.5 px-5">
                                    @if(in_array((string) $col->status, ['កំពុងរក្សាទុក', 'in_storage'], true))
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-[#4caf7c]/15 text-[#2e7d56]">
                                            <span class="w-1.5 h-1.5 rounded-full bg-[#4caf7c] animate-pulse"></span> កំពុងរក្សាទុក
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-600">
                                            បានដកវិញ
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-5 text-right print:hidden">
                                    @if($col->reference_document)
                                        <a href="{{ asset('storage/' . $col->reference_document) }}" target="_blank"
                                           class="px-2.5 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-semibold inline-flex items-center gap-1 transition">
                                            <i class="bi bi-paperclip"></i>
                                            <span>មើលឯកសារ</span>
                                        </a>
                                    @else
                                        <span class="text-slate-300">-</span>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="py-12 text-center text-slate-400">
                                    មិនទាន់មានទ្រព្យបញ្ចាំដែលបានកត់ត្រានៅឡើយទេ
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ============================================== -->
        <!-- TAB 4: TIMELINE AUDIT TRAIL                    -->
        <!-- ============================================== -->
        <div x-show="activeTab === 'timeline' || window.matchMedia('print').matches" class="space-y-4">
            <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-[0_8px_30px_rgb(15,41,66,0.04)]">
                <div class="pb-4 mb-6 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h3 class="font-bold text-base text-[#142d42]">បន្ទាត់ពេលវេលាប្រតិបត្តិការ (Customer Activity Timeline)</h3>
                        <p class="text-xs text-slate-400">លំដាប់ព្រឹត្តិការណ៍តាមកាលបរិច្ឆេទ នៃការចុះឈ្មោះ កម្ចី ការទូទាត់ និងទ្រព្យ</p>
                    </div>
                    <span class="text-xs font-bold px-2.5 py-1 rounded-md bg-slate-100 text-slate-700">
                        {{ $timelineEvents->count() }} ព្រឹត្តិការណ៍
                    </span>
                </div>

                <div class="relative pl-6 space-y-6 before:absolute before:left-3 before:top-2 before:bottom-2 before:w-0.5 before:bg-slate-200">
                    @forelse($timelineEvents as $ev)
                    <div class="relative flex items-start gap-4">
                        <div class="absolute -left-6 mt-1 w-6 h-6 rounded-full {{ $ev['color'] }} flex items-center justify-center text-xs shadow-xs ring-4 ring-white">
                            <i class="bi {{ $ev['icon'] }}"></i>
                        </div>
                        <div class="flex-1 bg-slate-50/80 rounded-xl p-4 border border-slate-100">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                                <h4 class="font-bold text-sm text-[#142d42]">{{ $ev['title'] }}</h4>
                                <span class="text-[11px] font-semibold text-slate-400">{{ $ev['date'] ?? 'កាលបរិច្ឆេទប្រព័ន្ធ' }}</span>
                            </div>
                            <p class="text-xs text-slate-600 mt-1 leading-relaxed">{{ $ev['desc'] }}</p>
                        </div>
                    </div>
                    @empty
                    <div class="py-8 text-center text-slate-400 text-xs">
                        មិនទាន់មានប្រវត្តិប្រតិបត្តិការត្រូវបានកត់ត្រាទេ
                    </div>
                    @endforelse
                </div>
            </div>
        </div>

        @else
        <!-- No Customer Selected State -->
        <div class="rounded-2xl border border-slate-200/80 bg-white p-12 text-center shadow-[0_8px_30px_rgb(15,41,66,0.04)]">
            <div class="w-16 h-16 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-4">
                <i class="bi bi-person-x text-2xl"></i>
            </div>
            <h3 class="text-base font-bold text-[#142d42]">សូមជ្រើសរើសអតិថិជនដើម្បីពិនិត្យប្រវត្តិ</h3>
            <p class="text-xs text-slate-400 mt-1">អ្នកអាចជ្រើសរើសអតិថិជនពីបញ្ជីខាងលើ ឬស្វែងរកតាមរយៈទំព័រអតិថិជនចាស់។</p>
            <div class="mt-5">
                <a href="{{ route('customers.old') }}" class="px-5 py-2.5 rounded-xl bg-[#142d42] text-white text-xs font-bold transition hover:bg-[#1e5158] inline-flex items-center gap-2">
                    <i class="bi bi-person-check"></i>
                    <span>ទៅកាន់បញ្ជីអតិថិជនចាស់</span>
                </a>
            </div>
        </div>
        @endif

        <!-- Chhenla Bank Security Footer -->
        <div class="pt-4 pb-2 flex items-center justify-center gap-2 text-xs text-slate-400 print:hidden">
            <i class="bi bi-shield-check text-[#4caf7c] text-sm"></i>
            <span>© {{ date('Y') }} ធនាគារ ចេនឡា • ប្រព័ន្ធធនាគារមានសុវត្ថិភាព</span>
        </div>

    </div>

</div>
@endsection
