@extends('layouts.master')

@section('title', 'ផ្ទាំងគ្រប់គ្រងទូទៅ | ធនាគារ ចេនឡា (Chhenla Bank Dashboard)')

@section('content')
@php
    $userName = $userName ?? (auth()->user()->name ?? 'អ្នកគ្រប់គ្រង');
    $totalLoansCount = $totalLoansCount ?? 0;
    $activeLoansCount = $activeLoansCount ?? 0;
    $newLoansThisMonth = $newLoansThisMonth ?? 0;
    $loansGrowthPct = $loansGrowthPct ?? 0.0;
    $portfolioGrowthPct = $portfolioGrowthPct ?? 0.0;
    $activeLoanRatioPct = $activeLoanRatioPct ?? 0.0;
    $totalLoanPrincipal = $totalLoanPrincipal ?? 0.0;
    $collateralsCount = $collateralsCount ?? 0;
    $totalCollateralValue = $totalCollateralValue ?? 0.0;
    $repaymentsCount = $repaymentsCount ?? 0;
    $repaymentsSum = $repaymentsSum ?? 0.0;
    $repaymentsGrowthPct = $repaymentsGrowthPct ?? 0.0;
    $collectionProgressPct = $collectionProgressPct ?? 0.0;
    $dueRepaymentsAmount = $dueRepaymentsAmount ?? 0.0;
    $dueCustomersCount = $dueCustomersCount ?? 0;
    $dueLoansCount = $dueLoansCount ?? 0;
    $riskRatePct = $riskRatePct ?? 0.0;
    $totalCustomersCount = $totalCustomersCount ?? 0;
    $totalStaffCount = $totalStaffCount ?? 0;
    $depositsCount = $depositsCount ?? 0;
    $depositsSum = $depositsSum ?? 0.0;
    $currentYear = $currentYear ?? now()->year;
    $previousYear = $previousYear ?? ($currentYear - 1);
    $currentYearKh = $currentYearKh ?? (string) $currentYear;
    $previousYearKh = $previousYearKh ?? (string) $previousYear;
    $currYearTotal = $currYearTotal ?? 0.0;
    $prevYearTotal = $prevYearTotal ?? 0.0;
    $monthlyRevenue = $monthlyRevenue ?? [];
    $avgMonthlyGrowthPct = $avgMonthlyGrowthPct ?? 0.0;
    $collateralBreakdown = $collateralBreakdown ?? collect();
    $recentTransactions = $recentTransactions ?? collect();

    $loansGrowthFormatted = ($loansGrowthPct >= 0 ? '+' : '') . number_format($loansGrowthPct, 1) . '%';
    $portfolioGrowthFormatted = ($portfolioGrowthPct >= 0 ? '+' : '') . number_format($portfolioGrowthPct, 1) . '%';
    $repaymentsGrowthFormatted = ($repaymentsGrowthPct >= 0 ? '+' : '') . number_format($repaymentsGrowthPct, 1) . '%';
    $avgMonthlyGrowthFormatted = ($avgMonthlyGrowthPct >= 0 ? '+' : '') . number_format($avgMonthlyGrowthPct, 1) . '%';
@endphp

<div class="space-y-6">

    <!-- ============================================================== -->
    <!-- HERO EXECUTIVE BANNER & GREETING                               -->
    <!-- ============================================================== -->
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#0B2B40] via-[#0F4C5C] to-[#0A2233] text-white p-6 sm:p-8 shadow-md border border-slate-700/30">
        
        <!-- Subtle Pattern & Ambient Glows -->
        <div class="absolute inset-0 bg-[radial-gradient(#10B981_1px,transparent_1px)] [background-size:24px_24px] opacity-10 pointer-events-none"></div>
        <div class="absolute -right-16 -top-16 w-72 h-72 bg-[#10B981]/15 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -left-16 -bottom-16 w-72 h-72 bg-[#0F4C5C]/40 rounded-full blur-3xl pointer-events-none"></div>

        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            
            <!-- Left Info & Greeting -->
            <div class="space-y-2 max-w-2xl">
                <div class="flex items-center gap-2.5 flex-wrap">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold bg-emerald-500/15 text-emerald-300 border border-emerald-400/20 backdrop-blur-sm">
                        <span class="w-2 h-2 rounded-full bg-[#10B981] animate-pulse"></span>
                        <span>ប្រព័ន្ធដំណើរការប្រក្រតី (System Online)</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-medium bg-white/10 text-slate-200 border border-white/10">
                        <i class="bi bi-calendar3 text-[10px] text-[#10B981]"></i>
                        <span>{{ now()->locale('km')->isoFormat('dddd ទី D ខែ MMMM ឆ្នាំ Y') }}</span>
                    </span>
                </div>

                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-white flex items-center gap-2 flex-wrap">
                    <span>សូមស្វាគមន៍, {{ $userName }}!</span>
                    <span class="text-xl">👋</span>
                </h1>

                <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                    ផ្ទាំងព័ត៌មានប្រតិបត្តិការហិរញ្ញវត្ថុ និងឥណទានធនាគារ ចេនឡា។ ស្ថានភាពកម្ចីសកម្មមានចំនួន
                    <strong class="text-[#10B981] font-bold">{{ number_format($activeLoansCount) }}/{{ number_format($totalLoansCount) }}</strong>
                    កិច្ចសន្យា ({{ number_format($activeLoanRatioPct, 1) }}%) និងកំណើនបញ្ចេញប្រាក់ខែនេះ
                    <strong class="text-[#10B981] font-bold">{{ $portfolioGrowthFormatted }}</strong>។
                </p>
            </div>

            <!-- Right Fast Action Buttons -->
            <div class="flex items-center gap-3 shrink-0 flex-wrap">
                <a href="{{ route('repayments.index') }}" 
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-semibold backdrop-blur-md border border-white/20 transition-all duration-200 active:scale-95 shadow-sm">
                    <i class="bi bi-cash-coin text-base text-emerald-400"></i>
                    <span>ទទួលប្រាក់សង</span>
                </a>

                <a href="{{ route('loans.create') }}" 
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#10B981] hover:bg-[#059669] text-white text-xs font-semibold transition-all duration-200 shadow-md shadow-emerald-950/20 active:scale-95">
                    <i class="bi bi-plus-circle-fill text-base"></i>
                    <span>បង្កើតកម្ចីថ្មី (New Loan)</span>
                </a>

                <a href="{{ route('staff.index') }}" 
                   class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl bg-white/10 hover:bg-white/15 text-slate-200 text-xs font-semibold border border-white/10 transition-all duration-200">
                    <i class="bi bi-people text-sm"></i>
                    <span>បុគ្គលិក</span>
                </a>
            </div>

        </div>

    </div>

    <!-- ============================================================== -->
    <!-- ROW 1: 4 KEY FINANCIAL METRIC CARDS                            -->
    <!-- ============================================================== -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">

        <!-- Metric 1: Active Loans -->
        <div class="group relative bg-white p-5 rounded-2xl border border-slate-200/90 shadow-2xs hover:shadow-md hover:border-[#10B981]/50 transition-all duration-300">
            <div class="flex items-center justify-between">
                <div>
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">កិច្ចសន្យាកម្ចីសកម្ម</span>
                    <p class="text-[11px] text-slate-400 mt-0.5">Active Loan Contracts</p>
                </div>
                <span class="w-11 h-11 rounded-xl bg-[#EEF7F0] text-[#10B981] flex items-center justify-center text-lg shadow-2xs group-hover:scale-105 transition-transform">
                    <i class="bi bi-file-earmark-check-fill"></i>
                </span>
            </div>

            <div class="mt-4 flex items-baseline justify-between">
                <h4 class="text-2xl sm:text-3xl font-extrabold text-[#0B2B40] tracking-tight">
                    {{ number_format($activeLoansCount) }}
                    <span class="text-xs font-normal text-slate-400 ml-1">កិច្ចសន្យា</span>
                </h4>
                <span class="text-xs font-bold px-2 py-0.5 rounded-md flex items-center gap-0.5 border {{ $loansGrowthPct >= 0 ? 'text-[#10B981] bg-[#EEF7F0] border-emerald-200/60' : 'text-rose-600 bg-rose-50 border-rose-200/60' }}">
                    <i class="bi {{ $loansGrowthPct >= 0 ? 'bi-arrow-up-short' : 'bi-arrow-down-short' }}"></i>{{ $loansGrowthFormatted }}
                </span>
            </div>

            <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-400">
                <span class="flex items-center gap-1">
                    <i class="bi bi-check-circle-fill text-[#10B981]"></i> ថ្មី {{ number_format($newLoansThisMonth) }} ក្នុងខែនេះ
                </span>
                <a href="{{ route('loans.index') }}" class="text-[#0F4C5C] hover:text-[#10B981] font-semibold transition-colors">
                    មើលបញ្ជី &rarr;
                </a>
            </div>
        </div>

        <!-- Metric 2: Total Disbursed / Portfolio Principal -->
        <div x-data="{ show: false }" class="group relative bg-white p-5 rounded-2xl border border-slate-200/90 shadow-2xs hover:shadow-md hover:border-[#0F4C5C]/50 transition-all duration-300">
            <div class="flex items-center justify-between">
                <div>
                    <div class="flex items-center gap-1.5">
                        <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">សមតុល្យប្រាក់ដើមសរុប</span>
                        <button type="button" 
                                @click="show = !show" 
                                class="text-slate-400 hover:text-[#0F4C5C] p-0.5 rounded transition-colors focus:outline-none" 
                                :title="show ? 'ចុចដើម្បីលាក់' : 'ចុចដើម្បីបង្ហាញ'">
                            <i class="bi text-xs" :class="show ? 'bi-eye' : 'bi-eye-slash'"></i>
                        </button>
                    </div>
                    <p class="text-[11px] text-slate-400 mt-0.5">Total Portfolio Principal</p>
                </div>
                <span class="w-11 h-11 rounded-xl bg-[#0F4C5C]/10 text-[#0F4C5C] flex items-center justify-center text-lg shadow-2xs group-hover:scale-105 transition-transform">
                    <i class="bi bi-safe2-fill"></i>
                </span>
            </div>

            <div class="mt-4 flex items-baseline justify-between">
                <h4 class="text-2xl sm:text-3xl font-extrabold text-[#0B2B40] tracking-tight cursor-pointer select-none inline-flex items-center" 
                    @click="show = !show" 
                    :title="show ? 'ចុចដើម្បីលាក់' : 'ចុចដើម្បីបង្ហាញ'">
                    <span x-show="show" x-cloak>${{ number_format($totalLoanPrincipal, 2) }}</span>
                    <span x-show="!show" class="tracking-wider text-slate-400 font-mono text-xl group-hover:text-slate-600 transition-colors">$ ••••••••</span>
                </h4>
                <span class="text-xs font-semibold text-[#0F4C5C] bg-[#0F4C5C]/10 px-2 py-0.5 rounded-md border border-[#0F4C5C]/20">
                    {{ $activeLoansCount > 0 ? 'សកម្ម ' . number_format($activeLoansCount) : 'គ្មានកម្ចី' }}
                </span>
            </div>

            <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-400">
                <span class="flex items-center gap-1">
                    <i class="bi bi-shield-check text-[#0F4C5C]"></i> ទ្រព្យបញ្ចាំ {{ number_format($collateralsCount) }} មុខ
                </span>
                <a href="{{ route('collaterals.index') }}" class="text-[#0F4C5C] hover:text-[#10B981] font-semibold transition-colors">
                    ឃ្លាំងទ្រព្យ &rarr;
                </a>
            </div>
        </div>

        <!-- Metric 3: Interest & Payments Collected -->
        <div x-data="{ show: false }" class="group relative bg-white p-5 rounded-2xl border border-slate-200/90 shadow-2xs hover:shadow-md hover:border-[#10B981]/50 transition-all duration-300">
            <div class="flex items-center justify-between">
                <div>
                    <div class="flex items-center gap-1.5">
                        <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">ប្រាក់សងប្រមូលបានសរុប</span>
                        <button type="button" 
                                @click="show = !show" 
                                class="text-slate-400 hover:text-emerald-600 p-0.5 rounded transition-colors focus:outline-none" 
                                :title="show ? 'ចុចដើម្បីលាក់' : 'ចុចដើម្បីបង្ហាញ'">
                            <i class="bi text-xs" :class="show ? 'bi-eye' : 'bi-eye-slash'"></i>
                        </button>
                    </div>
                    <p class="text-[11px] text-slate-400 mt-0.5">Total Repayments Collected</p>
                </div>
                <span class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg shadow-2xs group-hover:scale-105 transition-transform">
                    <i class="bi bi-graph-up-arrow"></i>
                </span>
            </div>

            <div class="mt-4 flex items-baseline justify-between">
                <h4 class="text-2xl sm:text-3xl font-extrabold text-[#0B2B40] tracking-tight cursor-pointer select-none inline-flex items-center" 
                    @click="show = !show" 
                    :title="show ? 'ចុចដើម្បីលាក់' : 'ចុចដើម្បីបង្ហាញ'">
                    <span x-show="show" x-cloak>${{ number_format($repaymentsSum, 2) }}</span>
                    <span x-show="!show" class="tracking-wider text-slate-400 font-mono text-xl group-hover:text-slate-600 transition-colors">$ ••••••••</span>
                </h4>
                <span class="text-xs font-bold px-2 py-0.5 rounded-md flex items-center gap-0.5 border {{ $repaymentsGrowthPct >= 0 ? 'text-[#10B981] bg-[#EEF7F0] border-emerald-200/60' : 'text-rose-600 bg-rose-50 border-rose-200/60' }}">
                    <i class="bi {{ $repaymentsGrowthPct >= 0 ? 'bi-arrow-up-short' : 'bi-arrow-down-short' }}"></i>{{ $repaymentsGrowthFormatted }}
                </span>
            </div>

            <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-400">
                <span class="flex items-center gap-1">
                    <i class="bi bi-pie-chart-fill text-emerald-600"></i> សម្រេចបាន {{ number_format($collectionProgressPct, 1) }}% ផែនការ
                </span>
                <a href="{{ route('repayments.index') }}" class="text-[#0F4C5C] hover:text-[#10B981] font-semibold transition-colors">
                    ប្រវត្តិបង់ &rarr;
                </a>
            </div>
        </div>

        <!-- Metric 4: Overdue & Upcoming Repayments -->
        <div x-data="{ show: false }" class="group relative bg-white p-5 rounded-2xl border border-slate-200/90 shadow-2xs hover:shadow-md hover:border-amber-400/50 transition-all duration-300">
            <div class="flex items-center justify-between">
                <div>
                    <div class="flex items-center gap-1.5">
                        <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">ប្រាក់ដល់កំណត់បង់</span>
                        <button type="button" 
                                @click="show = !show" 
                                class="text-slate-400 hover:text-amber-600 p-0.5 rounded transition-colors focus:outline-none" 
                                :title="show ? 'ចុចដើម្បីលាក់' : 'ចុចដើម្បីបង្ហាញ'">
                            <i class="bi text-xs" :class="show ? 'bi-eye' : 'bi-eye-slash'"></i>
                        </button>
                    </div>
                    <p class="text-[11px] text-slate-400 mt-0.5">Due & Pending Repayments</p>
                </div>
                <span class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-lg shadow-2xs group-hover:scale-105 transition-transform">
                    <i class="bi bi-clock-history"></i>
                </span>
            </div>

            <div class="mt-4 flex items-baseline justify-between">
                <h4 class="text-2xl sm:text-3xl font-extrabold text-[#0B2B40] tracking-tight cursor-pointer select-none inline-flex items-center" 
                    @click="show = !show" 
                    :title="show ? 'ចុចដើម្បីលាក់' : 'ចុចដើម្បីបង្ហាញ'">
                    <span x-show="show" x-cloak>${{ number_format($dueRepaymentsAmount, 2) }}</span>
                    <span x-show="!show" class="tracking-wider text-slate-400 font-mono text-xl group-hover:text-slate-600 transition-colors">$ ••••••••</span>
                </h4>
                <span class="text-xs font-semibold text-amber-800 bg-amber-100/70 px-2 py-0.5 rounded-md border border-amber-300/50">
                    {{ number_format($dueCustomersCount) }} អតិថិជន
                </span>
            </div>

            <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-400">
                <span class="flex items-center gap-1 text-amber-600">
                    <i class="bi bi-exclamation-triangle-fill"></i> {{ number_format($dueLoansCount) }} កិច្ចសន្យាក្នុងខែនេះ
                </span>
                <a href="{{ route('loans.index') }}" class="text-[#0F4C5C] hover:text-[#10B981] font-semibold transition-colors">
                    ពិនិត្យ &rarr;
                </a>
            </div>
        </div>

    </div>

    <!-- ============================================================== -->
    <!-- QUICK SHORTCUTS STRIP                                          -->
    <!-- ============================================================== -->
    <div class="bg-white rounded-2xl border border-slate-200/90 p-4 sm:p-5 shadow-2xs">
        <div class="flex items-center justify-between mb-3 px-1">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 flex items-center gap-2">
                <i class="bi bi-grid text-[#0F4C5C]"></i>
                <span>ផ្លូវកាត់ប្រតិបត្តិការរហ័ស (Quick Operations)</span>
            </h3>
            <span class="text-[11px] text-slate-400">ចុចលើផ្នែកណាមួយដើម្បីចូលប្រើ</span>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            <!-- Shortcut 1: Loans -->
            <a href="{{ route('loans.index') }}" class="group p-3 rounded-xl bg-slate-50/80 hover:bg-[#EEF7F0] border border-slate-200/70 hover:border-emerald-300 transition-all text-center flex flex-col items-center">
                <div class="w-10 h-10 rounded-xl bg-white group-hover:bg-[#10B981] text-[#0F4C5C] group-hover:text-white flex items-center justify-center text-lg shadow-2xs transition-colors mb-2">
                    <i class="bi bi-file-earmark-text"></i>
                </div>
                <span class="text-xs font-bold text-slate-700 group-hover:text-emerald-900">កិច្ចសន្យាកម្ចី</span>
                <span class="text-[10px] text-slate-400 mt-0.5">{{ number_format($activeLoansCount) }} កិច្ចសន្យា</span>
            </a>

            <!-- Shortcut 2: Repayments -->
            <a href="{{ route('repayments.index') }}" class="group p-3 rounded-xl bg-slate-50/80 hover:bg-[#EEF7F0] border border-slate-200/70 hover:border-emerald-300 transition-all text-center flex flex-col items-center">
                <div class="w-10 h-10 rounded-xl bg-white group-hover:bg-[#10B981] text-[#0F4C5C] group-hover:text-white flex items-center justify-center text-lg shadow-2xs transition-colors mb-2">
                    <i class="bi bi-cash-stack"></i>
                </div>
                <span class="text-xs font-bold text-slate-700 group-hover:text-emerald-900">ទទួលប្រាក់សង</span>
                <span class="text-[10px] text-slate-400 mt-0.5">{{ number_format($repaymentsCount) }} ប្រតិបត្តិការ</span>
            </a>

            <!-- Shortcut 3: Customers -->
            <a href="{{ route('customers.index') }}" class="group p-3 rounded-xl bg-slate-50/80 hover:bg-[#EEF7F0] border border-slate-200/70 hover:border-emerald-300 transition-all text-center flex flex-col items-center">
                <div class="w-10 h-10 rounded-xl bg-white group-hover:bg-[#10B981] text-[#0F4C5C] group-hover:text-white flex items-center justify-center text-lg shadow-2xs transition-colors mb-2">
                    <i class="bi bi-person-lines-fill"></i>
                </div>
                <span class="text-xs font-bold text-slate-700 group-hover:text-emerald-900">បញ្ជីអតិថិជន</span>
                <span class="text-[10px] text-slate-400 mt-0.5">{{ number_format($totalCustomersCount) }} អតិថិជន</span>
            </a>

            <!-- Shortcut 4: Collaterals -->
            <a href="{{ route('collaterals.index') }}" class="group p-3 rounded-xl bg-slate-50/80 hover:bg-[#EEF7F0] border border-slate-200/70 hover:border-emerald-300 transition-all text-center flex flex-col items-center">
                <div class="w-10 h-10 rounded-xl bg-white group-hover:bg-[#10B981] text-[#0F4C5C] group-hover:text-white flex items-center justify-center text-lg shadow-2xs transition-colors mb-2">
                    <i class="bi bi-box-seam"></i>
                </div>
                <span class="text-xs font-bold text-slate-700 group-hover:text-emerald-900">ឃ្លាំងទ្រព្យបញ្ចាំ</span>
                <span class="text-[10px] text-slate-400 mt-0.5">{{ number_format($collateralsCount) }} មុខ</span>
            </a>

            <!-- Shortcut 5: Staff -->
            <a href="{{ route('staff.index') }}" class="group p-3 rounded-xl bg-slate-50/80 hover:bg-[#EEF7F0] border border-slate-200/70 hover:border-emerald-300 transition-all text-center flex flex-col items-center">
                <div class="w-10 h-10 rounded-xl bg-white group-hover:bg-[#10B981] text-[#0F4C5C] group-hover:text-white flex items-center justify-center text-lg shadow-2xs transition-colors mb-2">
                    <i class="bi bi-person-badge"></i>
                </div>
                <span class="text-xs font-bold text-slate-700 group-hover:text-emerald-900">បុគ្គលិកធនាគារ</span>
                <span class="text-[10px] text-slate-400 mt-0.5">{{ number_format($totalStaffCount) }} នាក់</span>
            </a>

            <!-- Shortcut 6: Deposits / Savings -->
            <a href="{{ route('deposits.index') }}" class="group p-3 rounded-xl bg-slate-50/80 hover:bg-[#EEF7F0] border border-slate-200/70 hover:border-emerald-300 transition-all text-center flex flex-col items-center">
                <div class="w-10 h-10 rounded-xl bg-white group-hover:bg-[#10B981] text-[#0F4C5C] group-hover:text-white flex items-center justify-center text-lg shadow-2xs transition-colors mb-2">
                    <i class="bi bi-piggy-bank"></i>
                </div>
                <span class="text-xs font-bold text-slate-700 group-hover:text-emerald-900">ប្រាក់បញ្ញើសន្សំ</span>
                <span class="text-[10px] text-slate-400 mt-0.5">{{ number_format($depositsCount) }} គណនី (${{ number_format($depositsSum, 2) }})</span>
            </a>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- ROW 2: REVENUE ANALYTICS + COLLATERAL INVENTORY BREAKDOWN      -->
    <!-- ============================================================== -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

        <!-- Monthly Revenue Comparison Bar Graph (8 cols) -->
        <div class="lg:col-span-8 bg-white p-5 sm:p-6 rounded-2xl border border-slate-200/90 shadow-2xs flex flex-col justify-between">
            <div>
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-[#0F4C5C]"></span>
                            <h4 class="text-sm sm:text-base font-bold text-[#0B2B40]">
                                របាយការណ៍ចំណូលប្រមូលបានប្រចាំខែ ({{ $previousYearKh }} - {{ $currentYearKh }})
                            </h4>
                        </div>
                        <p class="text-xs text-slate-400 mt-0.5">
                            ការប្រៀបធៀបចំណូលប្រាក់សង និងសេវាឥណទានពីមួយខែទៅមួយខែ
                        </p>
                    </div>

                    <div class="flex items-center gap-3 sm:gap-4 text-xs font-semibold flex-wrap">
                        <div class="flex items-center gap-1.5 bg-slate-50 px-2.5 py-1 rounded-md border border-slate-200">
                            <span class="w-3 h-3 rounded-xs bg-[#0F4C5C]"></span>
                            <span class="text-slate-700">ឆ្នាំ {{ $currentYearKh }} (${{ number_format($currYearTotal, 2) }})</span>
                        </div>
                        <div class="flex items-center gap-1.5 bg-slate-50 px-2.5 py-1 rounded-md border border-slate-200">
                            <span class="w-3 h-3 rounded-xs bg-[#10B981]"></span>
                            <span class="text-slate-700">ឆ្នាំ {{ $previousYearKh }} (${{ number_format($prevYearTotal, 2) }})</span>
                        </div>
                    </div>
                </div>

                <!-- Clean Styled Bar Chart Visualizer (12 Months Real Data) -->
                <div class="h-64 w-full flex items-end justify-between gap-1 sm:gap-2 pt-10 pb-2 px-1 sm:px-2 border-b border-slate-200">
                    @foreach($monthlyRevenue as $item)
                        @php
                            $currVal = $item['curr_amount'];
                            $prevVal = $item['prev_amount'];
                            $currDisplay = $currVal >= 1000
                                ? '$' . number_format($currVal / 1000, 1) . 'k'
                                : '$' . number_format($currVal, $currVal > 0 ? 0 : 0);
                        @endphp
                        <div class="flex-1 min-w-0 flex flex-col items-center h-full justify-end group cursor-pointer">
                            <div class="text-[10px] {{ $item['is_peak'] ? 'text-[#0F4C5C] font-bold' : 'text-slate-400' }} opacity-0 group-hover:opacity-100 transition-opacity mb-1 font-mono whitespace-nowrap">
                                {{ $currDisplay }}
                            </div>
                            <div class="w-full max-w-[34px] flex items-end justify-center gap-0.5 sm:gap-1 h-full">
                                @if($item['curr_height_pct'] > 0)
                                    <div class="w-2.5 sm:w-3.5 bg-[#0F4C5C] group-hover:bg-[#134E5E] rounded-t-md transition-all shadow-2xs {{ $item['is_peak'] ? 'ring-2 ring-[#0F4C5C]/20' : '' }}"
                                         style="height: {{ $item['curr_height_pct'] }}%"
                                         title="{{ $currentYear }} ({{ $item['label'] }}): ${{ number_format($currVal, 2) }}"></div>
                                @else
                                    <div class="w-2.5 sm:w-3.5 h-1 bg-slate-200/80 rounded-t-xs transition-all"
                                         title="{{ $currentYear }} ({{ $item['label'] }}): $0.00"></div>
                                @endif

                                @if($item['prev_height_pct'] > 0)
                                    <div class="w-2.5 sm:w-3.5 bg-[#10B981] group-hover:bg-[#059669] rounded-t-md transition-all shadow-2xs"
                                         style="height: {{ $item['prev_height_pct'] }}%"
                                         title="{{ $previousYear }} ({{ $item['label'] }}): ${{ number_format($prevVal, 2) }}"></div>
                                @else
                                    <div class="w-2.5 sm:w-3.5 h-1 bg-emerald-100 rounded-t-xs transition-all"
                                         title="{{ $previousYear }} ({{ $item['label'] }}): $0.00"></div>
                                @endif
                            </div>
                            <span class="text-[10px] sm:text-[11px] {{ $item['is_peak'] ? 'font-bold text-[#0F4C5C]' : 'font-semibold text-slate-500' }} mt-2.5 truncate max-w-full">
                                {{ $item['label'] }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Footer Stats Insight -->
            <div class="pt-4 mt-2 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-slate-500">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="w-2 h-2 rounded-full {{ $avgMonthlyGrowthPct >= 0 ? 'bg-[#10B981]' : 'bg-amber-500' }}"></span>
                    <span>អត្រាកំណើនមធ្យមប្រចាំខែ៖
                        <strong class="{{ $avgMonthlyGrowthPct >= 0 ? 'text-[#059669]' : 'text-amber-600' }} font-bold">{{ $avgMonthlyGrowthFormatted }}</strong>
                    </span>
                    <span class="text-slate-300">|</span>
                    <span>អត្រាកម្ចីដល់កំណត់បង់៖ <strong class="text-[#0F4C5C] font-semibold">{{ number_format($riskRatePct, 1) }}%</strong></span>
                </div>
                @can('view-reports')
                    <a href="{{ route('reports.index') }}" class="text-[#0F4C5C] hover:text-[#10B981] font-semibold inline-flex items-center gap-1 transition-colors">
                        <span>ទាញយករបាយការណ៍លម្អិត</span>
                        <i class="bi bi-arrow-right"></i>
                    </a>
                @else
                    <a href="{{ route('repayments.index') }}" class="text-[#0F4C5C] hover:text-[#10B981] font-semibold inline-flex items-center gap-1 transition-colors">
                        <span>ទាញយករបាយការណ៍លម្អិត</span>
                        <i class="bi bi-arrow-right"></i>
                    </a>
                @endcan
            </div>
        </div>

        <!-- Collateral / Portfolio Categories (4 cols) -->
        <div class="lg:col-span-4 bg-white p-5 sm:p-6 rounded-2xl border border-slate-200/90 shadow-2xs flex flex-col justify-between">
            <div>
                <div class="pb-4 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h4 class="text-sm sm:text-base font-bold text-[#0B2B40]">ប្រភេទទ្រព្យបញ្ចាំក្នុងឃ្លាំង</h4>
                        <p class="text-xs text-slate-400 mt-0.5">បែងចែកតាមប្រភេទទ្រព្យធានាក្នុងប្រព័ន្ធ</p>
                    </div>
                    <span class="w-8 h-8 rounded-lg bg-slate-100 text-[#0F4C5C] flex items-center justify-center text-sm">
                        <i class="bi bi-shield-shaded"></i>
                    </span>
                </div>

                <!-- Category Progress Bars -->
                <div class="space-y-4 mt-5">
                    @forelse($collateralBreakdown as $category)
                        <div class="p-3 rounded-xl bg-slate-50/70 border border-slate-200/60">
                            <div class="flex justify-between text-xs mb-2 gap-2">
                                <span class="font-bold text-slate-800 flex items-center gap-2 min-w-0">
                                    <span class="w-6 h-6 rounded-md {{ $category['badge_class'] }} flex items-center justify-center text-xs shrink-0">
                                        <i class="bi {{ $category['icon'] }}"></i>
                                    </span>
                                    <span class="truncate">{{ $category['type'] }} ({{ $category['count'] }})</span>
                                </span>
                                <div class="text-right shrink-0">
                                    <span class="font-bold text-[#0B2B40]">{{ number_format($category['percentage'], 1) }}%</span>
                                    <span class="text-[11px] text-slate-400 block">${{ number_format($category['total_value'], 2) }}</span>
                                </div>
                            </div>
                            <div class="w-full h-2.5 bg-slate-200/80 rounded-full overflow-hidden">
                                <div class="bg-gradient-to-r {{ $category['bar_class'] }} h-full rounded-full transition-all duration-500"
                                     style="width: {{ min(100, max(0, $category['percentage'])) }}%"></div>
                            </div>
                        </div>
                    @empty
                        <div class="p-6 rounded-xl bg-slate-50 border border-dashed border-slate-200 text-center text-xs text-slate-400 space-y-2">
                            <i class="bi bi-safe2 text-2xl text-slate-300 block"></i>
                            <p>មិនទាន់មានទ្រព្យបញ្ចាំក្នុងឃ្លាំងនៅឡើយទេ</p>
                            <a href="{{ route('collaterals.create') }}" class="inline-flex items-center gap-1 text-[#0F4C5C] hover:text-[#10B981] font-semibold">
                                <span>+ បញ្ចូលទ្រព្យបញ្ចាំថ្មី</span>
                            </a>
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between text-xs">
                <span class="text-slate-500">
                    ទ្រព្យសរុប៖ <strong class="text-[#0B2B40] font-bold">{{ number_format($collateralsCount) }} មុខ (${{ number_format($totalCollateralValue, 2) }})</strong>
                </span>
                <a href="{{ route('collaterals.index') }}" class="text-[#0F4C5C] hover:text-[#10B981] font-bold inline-flex items-center gap-1 transition-colors">
                    <span>ពិនិត្យមើលឃ្លាំង</span>
                    <i class="bi bi-arrow-right"></i>
                </a>
            </div>
        </div>

    </div>

    <!-- ============================================================== -->
    <!-- ROW 3: RECENT FINANCIAL TRANSACTIONS TABLE                     -->
    <!-- ============================================================== -->
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">
        
        <!-- Table Top Header -->
        <div class="p-5 sm:p-6 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#10B981]"></span>
                    <h4 class="text-base font-bold text-[#0B2B40]">
                        ប្រតិបត្តិការហិរញ្ញវត្ថុ និងការបង់ប្រាក់ចុងក្រោយ (Recent Financial Activity)
                    </h4>
                </div>
                <p class="text-xs text-slate-400 mt-0.5">
                    បញ្ជីប្រតិបត្តិការបញ្ចេញកម្ចី ការទទួលប្រាក់សង និងប្រាក់បញ្ញើសន្សំជាក់ស្តែងក្នុងប្រព័ន្ធ
                </p>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('repayments.index') }}" 
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:border-slate-300 transition-all shadow-2xs">
                    <i class="bi bi-list-check text-sm text-[#0F4C5C]"></i>
                    <span>មើលប្រតិបត្តិការទាំងអស់</span>
                    <i class="bi bi-chevron-right text-[10px]"></i>
                </a>
            </div>
        </div>

        <!-- Transactions Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                        <th class="py-3.5 px-6">លេខកូដប្រតិបត្តិការ (Tx ID)</th>
                        <th class="py-3.5 px-6">ប្រភេទប្រតិបត្តិការ</th>
                        <th class="py-3.5 px-6">អតិថិជន (Customer)</th>
                        <th class="py-3.5 px-6">កាលបរិច្ឆេទ & ម៉ោង</th>
                        <th class="py-3.5 px-6">ស្ថានភាព</th>
                        <th class="py-3.5 px-6 text-right">ចំនួនទឹកប្រាក់</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($recentTransactions as $tx)
                        <tr class="hover:bg-slate-50/70 transition-colors group">
                            <!-- Tx ID -->
                            <td class="py-4 px-6 whitespace-nowrap font-mono font-bold text-[#0F4C5C]">
                                {{ $tx['code'] }}
                            </td>

                            <!-- Transaction Type -->
                            <td class="py-4 px-6 whitespace-nowrap font-semibold text-slate-800">
                                <div class="flex items-center gap-2">
                                    <span class="w-7 h-7 rounded-lg {{ $tx['icon_class'] }} flex items-center justify-center text-xs">
                                        <i class="bi {{ $tx['icon'] }}"></i>
                                    </span>
                                    <span>{{ $tx['title'] }}</span>
                                </div>
                            </td>

                            <!-- Customer Name -->
                            <td class="py-4 px-6 whitespace-nowrap">
                                <div class="font-bold text-slate-700">
                                    {{ $tx['customer_name'] }}
                                </div>
                                @if(!empty($tx['customer_phone']))
                                    <div class="text-[10px] text-slate-400">
                                        {{ $tx['customer_phone'] }}
                                    </div>
                                @endif
                            </td>

                            <!-- Date -->
                            <td class="py-4 px-6 whitespace-nowrap text-slate-500">
                                {{ $tx['date_display'] }}
                            </td>

                            <!-- Status -->
                            <td class="py-4 px-6 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold border {{ $tx['status_badge'] }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $tx['dot_class'] }}"></span>
                                    <span>{{ $tx['status_label'] }}</span>
                                </span>
                            </td>

                            <!-- Amount -->
                            <td class="py-4 px-6 whitespace-nowrap text-right font-extrabold text-sm {{ $tx['direction'] === 'in' ? 'text-[#059669]' : 'text-[#0B2B40]' }}">
                                {{ $tx['direction'] === 'in' ? '+' : '-' }}${{ number_format($tx['amount'], 2) }} USD
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 px-6 text-center text-slate-400">
                                <i class="bi bi-inbox text-2xl text-slate-300 block mb-2"></i>
                                មិនទាន់មានប្រតិបត្តិការហិរញ្ញវត្ថុនៅឡើយទេ
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <!-- Table Footer -->
        <div class="p-4 bg-slate-50/70 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500">
            <span class="flex items-center gap-2">
                <i class="bi bi-info-circle text-[#0F4C5C]"></i>
                <span>ទិន្នន័យត្រូវបានទាញយកផ្ទាល់ពីមូលដ្ឋានទិន្នន័យ (Live Database Synchronization)</span>
            </span>
            <a href="{{ route('repayments.index') }}" class="font-bold text-[#0F4C5C] hover:text-[#10B981] transition-colors">
                ចូលទៅកាន់ទំព័រប្រតិបត្តិការលម្អិត &rarr;
            </a>
        </div>
    </div>

</div>
@endsection
