<?php

namespace App\Http\Controllers;

use App\Models\Collateral;
use App\Models\Customer;
use App\Models\Deposit;
use App\Models\Loan;
use App\Models\Repayment;
use App\Models\Staff;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const KHMER_MONTHS = [
        1 => 'មករា',
        2 => 'កុម្ភៈ',
        3 => 'មីនា',
        4 => 'មេសា',
        5 => 'ឧសភា',
        6 => 'មិថុនា',
        7 => 'កក្កដា',
        8 => 'សីហា',
        9 => 'កញ្ញា',
        10 => 'តុលា',
        11 => 'វិច្ឆិកា',
        12 => 'ធ្នូ',
    ];

    public function index(Request $request): JsonResponse|View
    {
        $now = now();
        $currentYear = $now->year;
        $previousYear = $currentYear - 1;
        $startOfThisMonth = $now->copy()->startOfMonth();
        $startOfLastMonth = $now->copy()->subMonth()->startOfMonth();
        $endOfLastMonth = $now->copy()->subMonth()->endOfMonth();

        // Core portfolio counts & sums
        $totalLoansCount = Loan::count();
        $activeLoansCount = Loan::whereIn('status', ['Active', 'active'])->count();
        $pendingLoansCount = Loan::whereIn('status', ['Pending', 'pending'])->count();
        $totalLoanPrincipal = (float) Loan::whereIn('status', ['Active', 'active'])->sum('amount');
        $totalRemainingPayable = (float) Loan::whereIn('status', ['Active', 'active'])->sum('total_payable');

        $collateralsCount = Collateral::count();
        $totalCollateralValue = (float) Collateral::sum('value');

        $repaymentsCount = Repayment::count();
        $repaymentsSum = (float) Repayment::sum('amount_paid');

        $totalCustomersCount = Customer::count();
        $totalStaffCount = Staff::count();
        $depositsCount = Deposit::count();
        $depositsSum = (float) Deposit::sum('amount');

        // Period comparisons
        $newLoansThisMonth = Loan::whereDate('start_date', '>=', $startOfThisMonth->toDateString())->count();
        $newLoansLastMonth = Loan::whereBetween('start_date', [
            $startOfLastMonth->toDateString(),
            $endOfLastMonth->toDateString(),
        ])->count();
        $loansGrowthPct = $this->calculateGrowthPct($newLoansThisMonth, $newLoansLastMonth);

        $thisMonthPrincipal = (float) Loan::whereDate('start_date', '>=', $startOfThisMonth->toDateString())->sum('amount');
        $lastMonthPrincipal = (float) Loan::whereBetween('start_date', [
            $startOfLastMonth->toDateString(),
            $endOfLastMonth->toDateString(),
        ])->sum('amount');
        $portfolioGrowthPct = $this->calculateGrowthPct($thisMonthPrincipal, $lastMonthPrincipal);
        $activeLoanRatioPct = $totalLoansCount > 0
            ? round(($activeLoansCount / $totalLoansCount) * 100, 1)
            : 0.0;

        $thisMonthRepayments = (float) Repayment::whereDate('payment_date', '>=', $startOfThisMonth->toDateString())->sum('amount_paid');
        $lastMonthRepayments = (float) Repayment::whereBetween('payment_date', [
            $startOfLastMonth->toDateString(),
            $endOfLastMonth->toDateString(),
        ])->sum('amount_paid');
        $repaymentsGrowthPct = $this->calculateGrowthPct($thisMonthRepayments, $lastMonthRepayments);

        $totalExpectedPortfolio = $repaymentsSum + $totalRemainingPayable;
        $collectionProgressPct = $totalExpectedPortfolio > 0
            ? round(($repaymentsSum / $totalExpectedPortfolio) * 100, 1)
            : 0.0;

        // Due & pending repayments for current month
        $dueStats = $this->calculateDueStats($startOfThisMonth, $activeLoansCount, $totalLoansCount);

        // Monthly revenue comparison chart (repayments collected by month)
        $chartData = $this->buildMonthlyRevenueChart($currentYear, $previousYear);

        // Collateral breakdown by category
        $collateralBreakdown = $this->buildCollateralBreakdown($collateralsCount, $totalCollateralValue);

        // Unified recent financial activity (Repayments + Loan disbursements + Deposits)
        $recentTransactions = $this->buildRecentTransactions();

        $payload = [
            'userName'               => auth()->user()->name ?? 'អ្នកគ្រប់គ្រង',
            'totalLoansCount'        => $totalLoansCount,
            'activeLoansCount'       => $activeLoansCount,
            'pendingLoansCount'      => $pendingLoansCount,
            'newLoansThisMonth'      => $newLoansThisMonth,
            'loansGrowthPct'         => $loansGrowthPct,
            'portfolioGrowthPct'     => $portfolioGrowthPct,
            'activeLoanRatioPct'     => $activeLoanRatioPct,
            'totalLoanPrincipal'     => $totalLoanPrincipal,
            'collateralsCount'       => $collateralsCount,
            'totalCollateralValue'   => $totalCollateralValue,
            'repaymentsCount'        => $repaymentsCount,
            'repaymentsSum'          => $repaymentsSum,
            'repaymentsGrowthPct'    => $repaymentsGrowthPct,
            'collectionProgressPct'  => $collectionProgressPct,
            'dueRepaymentsAmount'    => $dueStats['amount'],
            'dueCustomersCount'      => $dueStats['customers_count'],
            'dueLoansCount'          => $dueStats['loans_count'],
            'riskRatePct'            => $dueStats['risk_rate_pct'],
            'totalCustomersCount'    => $totalCustomersCount,
            'totalStaffCount'        => $totalStaffCount,
            'depositsCount'          => $depositsCount,
            'depositsSum'            => $depositsSum,
            'currentYear'            => $currentYear,
            'previousYear'           => $previousYear,
            'currentYearKh'          => $this->toKhmerDigits((string) $currentYear),
            'previousYearKh'         => $this->toKhmerDigits((string) $previousYear),
            'currYearTotal'          => $chartData['curr_year_total'],
            'prevYearTotal'          => $chartData['prev_year_total'],
            'monthlyRevenue'         => $chartData['months'],
            'avgMonthlyGrowthPct'    => $chartData['avg_growth_pct'],
            'collateralBreakdown'    => $collateralBreakdown,
            'recentTransactions'     => $recentTransactions,
        ];

        if ($this->isApiRequest($request)) {
            return $this->apiSuccess($payload, 'Dashboard metrics retrieved successfully.');
        }

        return view('user.home', $payload);
    }

    private function calculateGrowthPct(float $current, float $previous): float
    {
        if ($previous > 0) {
            return round((($current - $previous) / $previous) * 100, 1);
        }

        return $current > 0 ? 100.0 : 0.0;
    }

    private function calculateDueStats(Carbon $startOfThisMonth, int $activeLoansCount, int $totalLoansCount): array
    {
        $loans = Loan::whereIn('status', ['Active', 'active', 'Pending', 'pending'])
            ->with(['repayments' => function ($query) use ($startOfThisMonth) {
                $query->whereDate('payment_date', '>=', $startOfThisMonth->toDateString());
            }])
            ->get();

        $dueLoans = $loans->filter(function (Loan $loan) {
            if (strcasecmp((string) $loan->status, 'Pending') === 0) {
                return true;
            }

            return (float) $loan->total_payable > 0 && $loan->repayments->isEmpty();
        });

        $amount = $dueLoans->sum(function (Loan $loan) {
            $installment = (float) ($loan->monthly_payment ?? 0);
            $payable = (float) ($loan->total_payable ?? 0);

            if ($payable > 0) {
                return $installment > 0 ? min($installment, $payable) : $payable;
            }

            return (float) $loan->amount;
        });

        $dueLoansCount = $dueLoans->count();
        $denominator = max($activeLoansCount, $totalLoansCount, 1);
        $riskRatePct = $totalLoansCount > 0 ? round(($dueLoansCount / $denominator) * 100, 1) : 0.0;

        return [
            'amount'          => (float) $amount,
            'customers_count' => $dueLoans->pluck('customer_id')->filter()->unique()->count(),
            'loans_count'     => $dueLoansCount,
            'risk_rate_pct'   => $riskRatePct,
        ];
    }

    private function buildMonthlyRevenueChart(int $currentYear, int $previousYear): array
    {
        $repayments = Repayment::whereBetween('payment_date', [
            "{$previousYear}-01-01",
            "{$currentYear}-12-31",
        ])->get(['payment_date', 'amount_paid']);

        $currByMonth = array_fill(1, 12, 0.0);
        $prevByMonth = array_fill(1, 12, 0.0);

        foreach ($repayments as $repayment) {
            if (! $repayment->payment_date) {
                continue;
            }

            $date = Carbon::parse($repayment->payment_date);
            $month = $date->month;
            $year = $date->year;

            if ($year === $currentYear) {
                $currByMonth[$month] += (float) $repayment->amount_paid;
            } elseif ($year === $previousYear) {
                $prevByMonth[$month] += (float) $repayment->amount_paid;
            }
        }

        $currYearTotal = array_sum($currByMonth);
        $prevYearTotal = array_sum($prevByMonth);
        $maxMonthlyValue = max(array_merge($currByMonth, $prevByMonth, [0.0]));

        $peakMonth = null;
        $peakValue = 0.0;
        foreach ($currByMonth as $month => $value) {
            if ($value > $peakValue) {
                $peakValue = $value;
                $peakMonth = $month;
            }
        }

        $months = [];
        foreach (self::KHMER_MONTHS as $monthNum => $label) {
            $currAmt = $currByMonth[$monthNum];
            $prevAmt = $prevByMonth[$monthNum];

            $months[] = [
                'month'           => $monthNum,
                'label'           => $label,
                'curr_amount'     => $currAmt,
                'prev_amount'     => $prevAmt,
                'curr_height_pct' => $this->scaleBarHeight($currAmt, $maxMonthlyValue),
                'prev_height_pct' => $this->scaleBarHeight($prevAmt, $maxMonthlyValue),
                'is_peak'         => $monthNum === $peakMonth && $currAmt > 0,
            ];
        }

        // Average month-over-month change across active repayment months in current year
        $nonZeroCurr = array_values(array_filter($currByMonth, fn (float $v) => $v > 0));
        $avgGrowthPct = 0.0;
        if (count($nonZeroCurr) >= 2) {
            $changes = [];
            for ($i = 1; $i < count($nonZeroCurr); $i++) {
                $changes[] = (($nonZeroCurr[$i] - $nonZeroCurr[$i - 1]) / $nonZeroCurr[$i - 1]) * 100;
            }
            $avgGrowthPct = round(array_sum($changes) / count($changes), 1);
        } elseif ($prevYearTotal > 0) {
            $avgGrowthPct = $this->calculateGrowthPct($currYearTotal, $prevYearTotal);
        } elseif ($currYearTotal > 0) {
            $avgGrowthPct = 100.0;
        }

        return [
            'curr_year_total' => $currYearTotal,
            'prev_year_total' => $prevYearTotal,
            'months'          => $months,
            'avg_growth_pct'  => $avgGrowthPct,
        ];
    }

    private function scaleBarHeight(float $amount, float $maxAmount): int
    {
        if ($amount <= 0 || $maxAmount <= 0) {
            return 0;
        }

        return max(10, (int) round(($amount / $maxAmount) * 90));
    }

    private function buildCollateralBreakdown(int $collateralsCount, float $totalCollateralValue): Collection
    {
        return Collateral::selectRaw('type, COUNT(*) as items_count, COALESCE(SUM(value), 0) as total_value')
            ->groupBy('type')
            ->orderByDesc('total_value')
            ->get()
            ->map(function ($row) use ($collateralsCount, $totalCollateralValue) {
                $type = (string) $row->type;
                $value = (float) $row->total_value;
                $count = (int) $row->items_count;

                $pct = $totalCollateralValue > 0
                    ? round(($value / $totalCollateralValue) * 100, 1)
                    : ($collateralsCount > 0 ? round(($count / $collateralsCount) * 100, 1) : 0.0);

                $style = $this->resolveCollateralStyle($type);

                return [
                    'type'        => $type,
                    'count'       => $count,
                    'total_value' => $value,
                    'percentage'  => $pct,
                    'icon'        => $style['icon'],
                    'badge_class' => $style['badge_class'],
                    'bar_class'   => $style['bar_class'],
                ];
            });
    }

    private function resolveCollateralStyle(string $type): array
    {
        $lower = mb_strtolower($type);

        if (str_contains($type, 'ដី') || str_contains($lower, 'land')) {
            return [
                'icon'        => 'bi-house-check-fill',
                'badge_class' => 'bg-teal-100 text-teal-800',
                'bar_class'   => 'from-[#0F4C5C] to-teal-500',
            ];
        }

        if (str_contains($type, 'យានយន្ត') || str_contains($lower, 'vehicle')) {
            return [
                'icon'        => 'bi-car-front-fill',
                'badge_class' => 'bg-[#0F4C5C]/10 text-[#0F4C5C]',
                'bar_class'   => 'from-[#0B2B40] to-[#0F4C5C]',
            ];
        }

        if (str_contains($type, 'មាស') || str_contains($type, 'អលង្ការ') || str_contains($lower, 'gold')) {
            return [
                'icon'        => 'bi-gem',
                'badge_class' => 'bg-emerald-100 text-emerald-700',
                'bar_class'   => 'from-emerald-500 to-[#10B981]',
            ];
        }

        if (str_contains($type, 'អេឡិចត្រូនិក') || str_contains($lower, 'electronic')) {
            return [
                'icon'        => 'bi-laptop',
                'badge_class' => 'bg-amber-100 text-amber-700',
                'bar_class'   => 'from-amber-400 to-amber-500',
            ];
        }

        return [
            'icon'        => 'bi-shield-check',
            'badge_class' => 'bg-slate-200 text-slate-700',
            'bar_class'   => 'from-slate-500 to-slate-700',
        ];
    }

    private function buildRecentTransactions(): Collection
    {
        $repayments = Repayment::with(['loan.customer'])
            ->latest('payment_date')
            ->latest('id')
            ->take(6)
            ->get()
            ->map(function (Repayment $repayment) {
                $date = $repayment->payment_date ?? $repayment->created_at;
                $timeStr = $repayment->created_at ? $repayment->created_at->format('h:i A') : '';

                return [
                    'code'           => $repayment->receipt_code ?: ('#TRX-' . str_pad((string) $repayment->id, 5, '0', STR_PAD_LEFT)),
                    'title'          => 'ទទួលប្រាក់សង (' . ($repayment->payment_method ?: 'សាច់ប្រាក់') . ')',
                    'customer_name'  => $repayment->loan?->customer?->name ?? 'អតិថិជនទូទៅ',
                    'customer_phone' => $repayment->loan?->customer?->phone ?? null,
                    'date_display'   => $date ? Carbon::parse($date)->format('d/m/Y') . ($timeStr ? ', ' . $timeStr : '') : '-',
                    'direction'      => 'in',
                    'icon'           => 'bi-arrow-down-left',
                    'icon_class'     => 'bg-emerald-50 text-emerald-600',
                    'status_label'   => 'ជោគជ័យ',
                    'status_badge'   => 'bg-[#EEF7F0] text-[#059669] border-emerald-200/70',
                    'dot_class'      => 'bg-[#10B981]',
                    'amount'         => (float) $repayment->amount_paid,
                    'sort_ts'        => $date ? Carbon::parse($date)->timestamp : 0,
                ];
            });

        $loans = Loan::with(['customer'])
            ->latest('start_date')
            ->latest('id')
            ->take(6)
            ->get()
            ->map(function (Loan $loan) {
                $date = $loan->start_date ?? $loan->created_at;
                $timeStr = $loan->created_at ? $loan->created_at->format('h:i A') : '';
                $status = (string) ($loan->status ?? 'Active');
                $isClosed = in_array(strtolower($status), ['paid', 'closed'], true);
                $isPending = strtolower($status) === 'pending';

                return [
                    'code'           => $loan->loan_number ?: ('#LN-' . str_pad((string) $loan->id, 5, '0', STR_PAD_LEFT)),
                    'title'          => 'បញ្ចេញប្រាក់កម្ចីថ្មី' . ($loan->purpose ? ' (' . $loan->purpose . ')' : ''),
                    'customer_name'  => $loan->customer?->name ?? 'អតិថិជនទូទៅ',
                    'customer_phone' => $loan->customer?->phone ?? null,
                    'date_display'   => $date ? Carbon::parse($date)->format('d/m/Y') . ($timeStr ? ', ' . $timeStr : '') : '-',
                    'direction'      => 'out',
                    'icon'           => 'bi-arrow-up-right',
                    'icon_class'     => 'bg-sky-50 text-sky-600',
                    'status_label'   => $isClosed ? 'បានបិទកិច្ចសន្យា' : ($isPending ? 'រង់ចាំអនុម័ត' : 'បានបើកប្រាក់'),
                    'status_badge'   => $isPending
                        ? 'bg-amber-50 text-amber-700 border-amber-200'
                        : 'bg-sky-50 text-sky-700 border-sky-200',
                    'dot_class'      => $isPending ? 'bg-amber-500' : 'bg-sky-500',
                    'amount'         => (float) $loan->amount,
                    'sort_ts'        => $date ? Carbon::parse($date)->timestamp : 0,
                ];
            });

        $deposits = Deposit::with(['customer'])
            ->latest('created_at')
            ->take(6)
            ->get()
            ->map(function (Deposit $deposit) {
                $date = $deposit->created_at;

                return [
                    'code'           => '#DEP-' . str_pad((string) $deposit->id, 5, '0', STR_PAD_LEFT),
                    'title'          => 'ប្រាក់បញ្ញើសន្សំ',
                    'customer_name'  => $deposit->customer?->name ?? 'អតិថិជនទូទៅ',
                    'customer_phone' => $deposit->customer?->phone ?? null,
                    'date_display'   => $date ? $date->format('d/m/Y, h:i A') : '-',
                    'direction'      => 'in',
                    'icon'           => 'bi-piggy-bank',
                    'icon_class'     => 'bg-emerald-50 text-emerald-600',
                    'status_label'   => $deposit->status === 'completed' ? 'ជោគជ័យ' : 'កំពុងរង់ចាំ',
                    'status_badge'   => $deposit->status === 'completed'
                        ? 'bg-[#EEF7F0] text-[#059669] border-emerald-200/70'
                        : 'bg-amber-50 text-amber-700 border-amber-200',
                    'dot_class'      => $deposit->status === 'completed' ? 'bg-[#10B981]' : 'bg-amber-500',
                    'amount'         => (float) $deposit->amount,
                    'sort_ts'        => $date ? $date->timestamp : 0,
                ];
            });

        return $repayments
            ->concat($loans)
            ->concat($deposits)
            ->sortByDesc('sort_ts')
            ->take(8)
            ->values();
    }

    private function toKhmerDigits(string $value): string
    {
        return strtr($value, [
            '0' => '០',
            '1' => '១',
            '2' => '២',
            '3' => '៣',
            '4' => '៤',
            '5' => '៥',
            '6' => '៦',
            '7' => '៧',
            '8' => '៨',
            '9' => '៩',
        ]);
    }
}
