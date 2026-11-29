@extends('layouts.master')

@section('title', 'អតិថិជនចាស់ | ធនាគារ ចេនឡា (Existing Customers)')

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

    // Prepare JSON dataset for Alpine.js reactive filtering & modal
    $customersJson = $customers->map(function($c) use ($provinceMap) {
        $totalLoansCount = $c->loans->count();
        $activeLoansCount = $c->loans->filter(fn($l) => strcasecmp((string) $l->status, 'Active') === 0)->count();
        $closedLoansCount = $c->loans->filter(fn($l) => in_array(strtolower((string) $l->status), ['paid', 'closed', 'completed'], true))->count();
        $totalBorrowed = (float) $c->loans->sum('amount');
        $totalRepaid = (float) $c->loans->sum(function($l) {
            return $l->repayments ? $l->repayments->sum('amount_paid') : 0;
        });

        // Credit rating heuristic based on repayment history
        $rating = 'N/A';
        $ratingClass = 'bg-slate-100 text-slate-500';
        if ($totalLoansCount > 0) {
            if ($totalRepaid >= $totalBorrowed && $totalBorrowed > 0) {
                $rating = 'A+ (ល្អឥតខ្ចោះ)';
                $ratingClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
            } elseif ($activeLoansCount > 0 && $totalRepaid > 0) {
                $rating = 'A (ល្អ)';
                $ratingClass = 'bg-teal-50 text-teal-700 border-teal-200';
            } else {
                $rating = 'B (មធ្យម)';
                $ratingClass = 'bg-amber-50 text-amber-700 border-amber-200';
            }
        }

        $address = '-';
        if ($c->house_no || $c->street || $c->district || $c->pob) {
            $address = 'ផ្ទះ ' . ($c->house_no ?? '-') . ', ផ្លូវ ' . ($c->street ?? '-') . ', ' . ($c->district ?? '-');
            if ($c->pob) {
                $address .= ' • ' . ($provinceMap[$c->pob] ?? $c->pob);
            }
        }

        return [
            'id' => $c->id,
            'name' => $c->name,
            'phone' => $c->phone ?? 'គ្មានលេខទូរស័ព្ទ',
            'email' => $c->email ?? '',
            'id_number' => $c->id_number ?? '',
            'gender' => $c->gender ?? '-',
            'job' => $c->job ?? 'ពាណិជ្ជករ',
            'address' => $address,
            'total_loans' => $totalLoansCount,
            'active_loans' => $activeLoansCount,
            'closed_loans' => $closedLoansCount,
            'total_borrowed' => $totalBorrowed,
            'formatted_borrowed' => number_format($totalBorrowed, 2),
            'total_repaid' => $totalRepaid,
            'formatted_repaid' => number_format($totalRepaid, 2),
            'rating' => $rating,
            'rating_class' => $ratingClass,
            'has_active' => $activeLoansCount > 0,
            'has_closed' => $closedLoansCount > 0 && $activeLoansCount === 0,
            'has_no_loan' => $totalLoansCount === 0,
            'profile_url' => route('customers.show', $c->id),
            'history_url' => route('customers.single-history', $c->id),
            'reloan_url' => route('loans.create', ['customer_id' => $c->id]),
            'edit_url' => route('customers.edit', $c->id),
        ];
    });
@endphp

<div x-data="{
        customers: {{ Js::from($customersJson) }},
        search: '',
        filterTab: 'all',
        quickModalOpen: false,
        selectedCust: null,

        filteredCustomers() {
            return this.customers.filter(c => {
                const matchesSearch = this.search === '' ||
                    c.name.toLowerCase().includes(this.search.toLowerCase()) ||
                    c.phone.includes(this.search) ||
                    (c.email && c.email.toLowerCase().includes(this.search.toLowerCase())) ||
                    (c.id_number && c.id_number.includes(this.search)) ||
                    ('CUS-' + String(c.id).padStart(4, '0')).toLowerCase().includes(this.search.toLowerCase());

                if (!matchesSearch) return false;

                if (this.filterTab === 'active') return c.has_active;
                if (this.filterTab === 'closed') return c.has_closed;
                if (this.filterTab === 'borrowers') return c.total_loans > 0;
                if (this.filterTab === 'new') return c.has_no_loan;

                return true;
            });
        },

        openQuickReloan(cust) {
            this.selectedCust = cust;
            this.quickModalOpen = true;
        }
     }"
     class="relative min-h-screen bg-[#f4f7f9] font-khmer p-4 sm:p-6 lg:p-8 overflow-hidden">

    <!-- Subtle Khmer Diamond Pattern Background -->
    <div class="pointer-events-none fixed inset-0 opacity-[0.45]"
         style="background-image: url(&quot;data:image/svg+xml,%3Csvg width='64' height='64' viewBox='0 0 64 64' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' stroke='%23cbd5e1' stroke-width='0.75'%3E%3Cpath d='M32 4 L60 32 L32 60 L4 32 Z'/%3E%3Cpath d='M32 16 L48 32 L32 48 L16 32 Z'/%3E%3Ccircle cx='32' cy='32' r='2.5'/%3E%3C/g%3E%3C/svg%3E&quot;);">
    </div>

    <div class="relative z-10 max-w-7xl mx-auto space-y-6">

        <!-- Top Card Header with Chhenla Gradient Bar -->
        <div class="rounded-2xl bg-white border border-slate-200/80 shadow-[0_8px_30px_rgb(15,41,66,0.04)] overflow-hidden">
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
                                អតិថិជនចាស់ (Existing Customers)
                            </h1>
                            <span class="text-xs font-semibold px-2.5 py-0.5 rounded-md bg-[#4caf7c]/15 text-[#2e7d56] border border-[#4caf7c]/30">
                                ធ្លាប់ប្រើប្រាស់សេវា
                            </span>
                            <span class="hidden sm:inline-block text-xs font-semibold text-slate-400 border-l border-slate-200 pl-2">
                                Chhenla Bank PLC.
                            </span>
                        </div>
                        <p class="text-xs sm:text-sm text-slate-500 mt-1">
                            បញ្ជីទិន្នន័យអតិថិជនចាស់ តាមដានប្រវត្តិកម្ចី ចំណាត់ថ្នាក់ឥណទាន និងការស្នើសុំកម្ចីបន្តក្នុងប្រព័ន្ធ <span class="text-[#4caf7c] font-semibold">ធនាគារ ចេនឡា</span>។
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <!-- Link to Customer History -->
                    <a href="{{ route('customers.history') }}"
                       class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-semibold text-[#142d42] bg-slate-100 hover:bg-slate-200 border border-slate-200 transition-all shadow-xs">
                        <i class="bi bi-clock-history text-[#1e5158]"></i>
                        <span>ប្រវត្តិប្រតិបត្តិការ</span>
                    </a>

                    <!-- Link to All Customers -->
                    <a href="{{ route('customers.index') }}"
                       class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-semibold text-slate-700 bg-white hover:bg-slate-50 border border-slate-300 transition-all shadow-xs">
                        <i class="bi bi-people text-slate-600"></i>
                        <span>បញ្ជីអតិថិជនទាំងអស់</span>
                    </a>

                    <!-- Link to Create Customer Page -->
                    <a href="{{ route('customers.create') }}"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-semibold text-white bg-[#4caf7c] hover:bg-[#3f996a] active:scale-[0.98] transition-all shadow-sm">
                        <i class="bi bi-plus-lg"></i>
                        <span>+ ចុះឈ្មោះថ្មី</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- Summary Metric Cards (4 in a row like image) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- Card 1: Total Existing Customers -->
            <div class="rounded-2xl bg-white border border-slate-200/80 p-5 shadow-[0_4px_20px_rgb(15,41,66,0.03)] flex flex-col justify-between relative overflow-hidden">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">អតិថិជនចាស់សរុប</span>
                    <div class="w-9 h-9 rounded-xl bg-[#193b52]/10 flex items-center justify-center text-[#193b52]">
                        <i class="bi bi-person-check-fill text-sm"></i>
                    </div>
                </div>
                <div class="my-3 flex items-baseline justify-between">
                    <div class="text-2xl font-extrabold text-[#142d42]">
                        {{ $totalCustomers }} <span class="text-xs font-normal text-slate-500">នាក់</span>
                    </div>
                    <span class="px-2.5 py-0.5 text-[11px] font-bold bg-[#4caf7c]/15 text-[#2e7d56] rounded-md">ទិន្នន័យចាស់</span>
                </div>
                <div class="text-[11px] text-slate-400">អតិថិជនបានចុះឈ្មោះក្នុងប្រព័ន្ធ</div>
            </div>

            <!-- Card 2: Active Borrowers -->
            <div class="rounded-2xl bg-white border border-slate-200/80 p-5 shadow-[0_4px_20px_rgb(15,41,66,0.03)] flex flex-col justify-between">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">កម្ចីសកម្មកំពុងដំណើរការ</span>
                    <div class="w-9 h-9 rounded-xl bg-[#4caf7c]/15 flex items-center justify-center text-[#3f996a]">
                        <i class="bi bi-activity text-sm"></i>
                    </div>
                </div>
                <div class="my-3 flex items-baseline justify-between">
                    <div class="text-2xl font-extrabold text-[#142d42]">
                        {{ $activeBorrowers->count() }} <span class="text-xs font-normal text-slate-500">នាក់</span>
                    </div>
                    <span class="px-2.5 py-0.5 text-[11px] font-bold bg-[#4caf7c]/15 text-[#2e7d56] rounded-md">កំពុងខ្ចី</span>
                </div>
                <div class="text-[11px] text-slate-400">អតិថិជនមានកិច្ចសន្យាសកម្ម</div>
            </div>

            <!-- Card 3: Closed Borrowers -->
            <div class="rounded-2xl bg-white border border-slate-200/80 p-5 shadow-[0_4px_20px_rgb(15,41,66,0.03)] flex flex-col justify-between">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">បានបង់ផ្តាច់រួចរាល់</span>
                    <div class="w-9 h-9 rounded-xl bg-blue-50 flex items-center justify-center text-blue-600">
                        <i class="bi bi-patch-check-fill text-sm"></i>
                    </div>
                </div>
                <div class="my-3 flex items-baseline justify-between">
                    <div class="text-2xl font-extrabold text-[#142d42]">
                        {{ $closedBorrowers->count() }} <span class="text-xs font-normal text-slate-500">នាក់</span>
                    </div>
                    <span class="px-2.5 py-0.5 text-[11px] font-bold bg-blue-50 text-blue-700 rounded-md">១០០% រួចរាល់</span>
                </div>
                <div class="text-[11px] text-slate-400">សក្តានុពលផ្តល់កម្ចីបន្ត (Re-loan)</div>
            </div>

            <!-- Card 4: Total Lifetime Borrowed -->
            <div class="rounded-2xl bg-white border border-slate-200/80 p-5 shadow-[0_4px_20px_rgb(15,41,66,0.03)] flex flex-col justify-between">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">ទំហំកម្ចីសរុបកន្លងមក</span>
                    <div class="w-9 h-9 rounded-xl bg-amber-50 border border-amber-100 flex items-center justify-center text-amber-600">
                        <i class="bi bi-cash-stack text-sm"></i>
                    </div>
                </div>
                <div class="my-3 flex items-baseline justify-between">
                    <div class="text-2xl font-extrabold text-[#142d42]">
                        ${{ number_format($totalLifetimeBorrowed, 2) }}
                    </div>
                    <span class="px-2.5 py-0.5 text-[11px] font-bold bg-amber-50 text-amber-700 rounded-md">ទំហំសរុប</span>
                </div>
                <div class="text-[11px] text-slate-400">ទឹកប្រាក់សងត្រឡប់: ${{ number_format($totalLifetimeRepaid, 2) }}</div>
            </div>
        </div>

        <!-- Alert Notifications -->
        @if(session('success'))
        <div x-data="{ show: true }" x-show="show" class="rounded-xl bg-[#4caf7c]/10 border border-[#4caf7c]/30 p-4 flex items-center justify-between text-[#142d42] shadow-sm">
            <div class="flex items-center gap-3">
                <i class="bi bi-check-circle-fill text-lg text-[#3f996a]"></i>
                <div>
                    <h3 class="font-bold text-xs sm:text-sm">ជោគជ័យ (Success)</h3>
                    <p class="text-xs text-slate-600">{{ session('success') }}</p>
                </div>
            </div>
            <button @click="show = false" class="text-slate-400 hover:text-slate-600"><i class="bi bi-x-lg"></i></button>
        </div>
        @endif

        <!-- Customer Matrix Card -->
        <div class="rounded-2xl border border-slate-200/80 bg-white shadow-[0_8px_30px_rgb(15,41,66,0.04)] overflow-hidden">
            <div class="h-1 w-full bg-gradient-to-r from-[#142d42] via-[#1e5158] to-[#4caf7c]"></div>

            <!-- Table Header Filter Bar -->
            <div class="p-6 border-b border-slate-100 flex flex-col lg:flex-row lg:items-center justify-between gap-4 bg-white">
                <div>
                    <div class="flex items-center gap-2.5">
                        <h2 class="text-base sm:text-lg font-bold text-[#142d42]">បញ្ជីអតិថិជនចាស់</h2>
                        <span class="px-2.5 py-0.5 text-xs font-bold bg-[#4caf7c]/15 text-[#2e7d56] rounded-md" x-text="filteredCustomers().length + ' នាក់'">
                            {{ $totalCustomers }} នាក់
                        </span>
                    </div>
                    <p class="text-xs text-slate-400 mt-1">ពិនិត្យព័ត៌មានលម្អិត ប្រវត្តិកម្ចី និងចំណាត់ថ្នាក់ឥណទានរបស់អតិថិជន</p>
                </div>

                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                    <!-- Filter Pills -->
                    <div class="inline-flex p-1 bg-slate-100 rounded-xl text-xs font-semibold text-slate-600">
                        <button type="button" @click="filterTab = 'all'"
                                :class="filterTab === 'all' ? 'bg-white text-[#142d42] shadow-xs' : 'hover:text-slate-900'"
                                class="px-3 py-1.5 rounded-lg transition-all">
                            ទាំងអស់
                        </button>
                        <button type="button" @click="filterTab = 'active'"
                                :class="filterTab === 'active' ? 'bg-white text-[#2e7d56] shadow-xs' : 'hover:text-slate-900'"
                                class="px-3 py-1.5 rounded-lg transition-all flex items-center gap-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#4caf7c]"></span>
                            <span>កំពុងខ្ចី</span>
                        </button>
                        <button type="button" @click="filterTab = 'closed'"
                                :class="filterTab === 'closed' ? 'bg-white text-blue-700 shadow-xs' : 'hover:text-slate-900'"
                                class="px-3 py-1.5 rounded-lg transition-all flex items-center gap-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                            <span>បង់ផ្តាច់</span>
                        </button>
                    </div>

                    <!-- Instant Search Input -->
                    <div class="relative w-full sm:w-72">
                        <i class="bi bi-search absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                        <input type="text" x-model="search" placeholder="ស្វែងរកតាមឈ្មោះ, លេខទូរស័ព្ទ, កូដ..."
                            class="w-full pl-9 pr-4 py-2 rounded-xl bg-white border border-slate-200/90 focus:outline-none focus:border-[#4caf7c] focus:ring-2 focus:ring-[#4caf7c]/20 text-xs sm:text-sm text-slate-800 placeholder:text-slate-400 transition-all">
                    </div>
                </div>
            </div>

            <!-- Customer Table -->
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-slate-50/70 border-b border-slate-100 text-xs font-bold text-[#142d42]/70">
                        <tr>
                            <th class="px-6 py-4">លេខកូដ</th>
                            <th class="px-6 py-4">ឈ្មោះអតិថិជន</th>
                            <th class="px-6 py-4">ទំនាក់ទំនង & ទីលំនៅ</th>
                            <th class="px-6 py-4">កិច្ចសន្យាកម្ចី</th>
                            <th class="px-6 py-4">ទំហំកម្ចី & សងត្រឡប់</th>
                            <th class="px-6 py-4">ចំណាត់ថ្នាក់ឥណទាន</th>
                            <th class="px-6 py-4 text-right">សកម្មភាព</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm bg-white">
                        <template x-for="c in filteredCustomers()" :key="c.id">
                            <tr class="hover:bg-slate-50/80 transition-colors group">
                                <!-- ID Code -->
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="font-bold text-[#142d42] text-xs font-mono" x-text="'#CUS-' + String(c.id).padStart(4, '0')"></span>
                                </td>

                                <!-- Customer Name & ID Card -->
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center gap-3">
                                        <div class="w-9 h-9 rounded-xl bg-[#193b52] text-white font-bold text-xs flex items-center justify-center shrink-0">
                                            <i class="bi bi-person-fill text-sm"></i>
                                        </div>
                                        <div>
                                            <div class="font-semibold text-[#142d42] group-hover:text-[#3f996a] transition-colors" x-text="c.name"></div>
                                            <div class="flex items-center gap-2 mt-0.5">
                                                <span class="text-[11px] text-slate-400" x-text="c.job"></span>
                                                <template x-if="c.id_number">
                                                    <span class="px-1.5 py-0.2 rounded text-[10px] font-mono font-semibold bg-slate-100 text-slate-600" x-text="c.id_number"></span>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <!-- Contact & Address -->
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-slate-700 text-xs" x-text="c.phone"></div>
                                    <div class="text-[11px] text-slate-400 truncate max-w-xs" x-text="c.address"></div>
                                </td>

                                <!-- Loan Summary -->
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <template x-if="c.total_loans > 0">
                                        <div class="space-y-1">
                                            <div class="flex items-center gap-1.5">
                                                <span class="text-xs font-bold text-[#142d42]" x-text="c.total_loans + ' កិច្ចសន្យា'"></span>
                                            </div>
                                            <div class="flex items-center gap-1">
                                                <template x-if="c.active_loans > 0">
                                                    <span class="px-2 py-0.5 text-[10px] font-bold rounded-md bg-[#4caf7c]/15 text-[#2e7d56]" x-text="c.active_loans + ' កំពុងខ្ចី'"></span>
                                                </template>
                                                <template x-if="c.closed_loans > 0">
                                                    <span class="px-2 py-0.5 text-[10px] font-bold rounded-md bg-blue-50 text-blue-700" x-text="c.closed_loans + ' បញ្ចប់'"></span>
                                                </template>
                                            </div>
                                        </div>
                                    </template>
                                    <template x-if="c.total_loans === 0">
                                        <span class="px-2.5 py-1 text-xs font-medium rounded-md bg-slate-100 text-slate-500">
                                            មិនទាន់មានកម្ចី
                                        </span>
                                    </template>
                                </td>

                                <!-- Borrowed & Repaid Amount -->
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-xs">
                                        <div class="font-bold text-[#142d42]" x-text="'$' + c.formatted_borrowed"></div>
                                        <div class="text-[11px] text-slate-400 mt-0.5">
                                            សងរួច: <span class="font-semibold text-[#3f996a]" x-text="'$' + c.formatted_repaid"></span>
                                        </div>
                                    </div>
                                </td>

                                <!-- Credit Rating -->
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-bold border"
                                          :class="c.rating_class"
                                          x-text="c.rating">
                                    </span>
                                </td>

                                <!-- Actions -->
                                <td class="px-6 py-4 whitespace-nowrap text-right">
                                    <div class="flex justify-end items-center gap-1.5">
                                        <!-- View Full History -->
                                        <a :href="c.history_url"
                                           title="ពិនិត្យប្រវត្តិប្រតិបត្តិការទាំងអស់"
                                           class="px-2.5 py-1.5 rounded-lg bg-[#142d42] text-white hover:bg-[#1e5158] transition-all inline-flex items-center gap-1 text-xs font-semibold shadow-xs">
                                            <i class="bi bi-clock-history"></i>
                                            <span>ប្រវត្តិ</span>
                                        </a>

                                        <!-- Fast Re-loan / Apply New Loan -->
                                        <a :href="c.reloan_url"
                                           title="បង្កើតកិច្ចសន្យាកម្ចីថ្មីសម្រាប់អតិថិជនចាស់នេះ"
                                           class="px-2.5 py-1.5 rounded-lg bg-[#4caf7c] text-white hover:bg-[#3f996a] transition-all inline-flex items-center gap-1 text-xs font-semibold shadow-xs">
                                            <i class="bi bi-plus-circle"></i>
                                            <span>កម្ចីថ្មី</span>
                                        </a>

                                        <!-- View Profile -->
                                        <a :href="c.profile_url"
                                           title="មើលប្រវត្តិរូបពេញលេញ"
                                           class="w-8 h-8 rounded-lg bg-white text-slate-600 hover:text-blue-600 hover:bg-blue-50 border border-slate-200 transition-all inline-flex items-center justify-center">
                                            <i class="bi bi-eye text-xs"></i>
                                        </a>

                                        <!-- Edit -->
                                        <a :href="c.edit_url"
                                           title="កែប្រែព័ត៌មានអតិថិជន"
                                           class="w-8 h-8 rounded-lg bg-white text-slate-600 hover:text-amber-600 hover:bg-amber-50 border border-slate-200 transition-all inline-flex items-center justify-center">
                                            <i class="bi bi-pencil-square text-xs"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        </template>

                        <!-- Empty Filtered Results -->
                        <tr x-show="filteredCustomers().length === 0">
                            <td colspan="7" class="py-16 text-center text-slate-400 text-xs">
                                <div class="w-12 h-12 rounded-2xl bg-slate-100 flex items-center justify-center text-slate-400 mx-auto mb-3">
                                    <i class="bi bi-people text-xl"></i>
                                </div>
                                <h4 class="font-bold text-slate-700 text-sm">រកមិនឃើញអតិថិជនដែលត្រូវគ្នានឹងការស្វែងរកទេ</h4>
                                <p class="text-xs text-slate-400 mt-1">សូមសាកល្បងសម្អាតពាក្យស្វែងរក ឬជ្រើសរើសផ្ទាំងតម្រងផ្សេង</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Footer Stats -->
            <div class="p-4 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-400">
                <div>
                    បង្ហាញ <span class="font-bold text-slate-700" x-text="filteredCustomers().length"></span> នៃ <span class="font-bold text-slate-700" x-text="customers.length"></span> អតិថិជនចាស់សរុប
                </div>
                <div class="flex items-center gap-3">
                    <span class="inline-flex items-center gap-1">
                        <span class="w-2 h-2 rounded-full bg-[#4caf7c]"></span> កំពុងខ្ចី ({{ $activeBorrowers->count() }})
                    </span>
                    <span class="inline-flex items-center gap-1">
                        <span class="w-2 h-2 rounded-full bg-blue-500"></span> បង់ផ្តាច់ ({{ $closedBorrowers->count() }})
                    </span>
                </div>
            </div>
        </div>

        <!-- Chhenla Bank Security Footer -->
        <div class="pt-4 pb-2 flex items-center justify-center gap-2 text-xs text-slate-400">
            <i class="bi bi-shield-check text-[#4caf7c] text-sm"></i>
            <span>© {{ date('Y') }} ធនាគារ ចេនឡា • ប្រព័ន្ធធនាគារមានសុវត្ថិភាព</span>
        </div>

    </div>

</div>
@endsection
