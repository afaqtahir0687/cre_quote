<?php

namespace App\Http\Controllers;

use App\Models\TravelBooking;
use App\Models\Expense;
use App\Models\Shop;
use App\Models\User;
use App\Models\Employee;
use App\Scopes\ShopScope;
use Illuminate\Http\Request;
use Carbon\Carbon;

class TravelDailyReportController extends Controller
{
    /**
     * Resolve allowed shop IDs for the authenticated user.
     */
    protected function getAllowedShopIds($user): array
    {
        if ($user->isSuperAdmin()) {
            $sessionShop = session('active_shop_id');
            if (!empty($sessionShop) && is_numeric($sessionShop)) {
                return [(int) $sessionShop];
            }
            return Shop::pluck('id')->all();
        }

        $userShop = $user->shop;
        if (!$userShop) {
            return $user->shop_id ? [$user->shop_id] : [];
        }

        if ($user->hasPermission('travel_daily_report_all')) {
            return $userShop->allBranchAndParentShopIds();
        }

        // Employee is confined to their assigned shop
        return [$user->shop_id];
    }

    /**
     * Gather and aggregate daily bookings, sales, and expenses data.
     */
    protected function buildReportData(Request $request)
    {
        $user = auth()->user();
        $allowedShopIds = $this->getAllowedShopIds($user);
        $isAdmin = $user->hasPermission('travel_daily_report_all');

        // 1. Resolve Date Range (Saudi Arabia / Asia/Riyadh timing)
        $datePreset = $request->get('date_preset', '');
        $nowKsa = travel_now();
        $today = $nowKsa->copy()->startOfDay();
        $yesterday = $today->copy()->subDay();

        if ($datePreset === 'today' || (empty($datePreset) && !$request->filled('start_date') && !$request->filled('date'))) {
            $startDate = $today->format('Y-m-d');
            $endDate = $startDate;
            $periodLabel = __('Today') . ' (' . $today->format('d M Y') . ')';
        } elseif ($datePreset === 'yesterday') {
            $startDate = $yesterday->format('Y-m-d');
            $endDate = $startDate;
            $periodLabel = __('Yesterday') . ' (' . $yesterday->format('d M Y') . ')';
        } elseif ($datePreset === 'this_week') {
            $start = $nowKsa->copy()->startOfWeek();
            $end = $nowKsa->copy()->endOfWeek();
            $startDate = $start->format('Y-m-d');
            $endDate = $end->format('Y-m-d');
            $periodLabel = __('This Week') . ' (' . $start->format('d M') . ' - ' . $end->format('d M Y') . ')';
        } elseif ($datePreset === 'this_month') {
            $start = $nowKsa->copy()->startOfMonth();
            $end = $nowKsa->copy()->endOfMonth();
            $startDate = $start->format('Y-m-d');
            $endDate = $end->format('Y-m-d');
            $periodLabel = __('This Month') . ' (' . $nowKsa->format('F Y') . ')';
        } else {
            if ($request->filled('date')) {
                $startDate = $request->date;
                $endDate = $request->date;
                $periodLabel = Carbon::parse($startDate)->format('d M Y');
            } elseif ($request->filled('start_date') && $request->filled('end_date')) {
                $startDate = $request->start_date;
                $endDate = $request->end_date;
                $periodLabel = Carbon::parse($startDate)->format('d M Y') . ' ' . __('to') . ' ' . Carbon::parse($endDate)->format('d M Y');
            } elseif ($request->filled('start_date')) {
                $startDate = $request->start_date;
                $endDate = $today->format('Y-m-d');
                $periodLabel = __('From') . ' ' . Carbon::parse($startDate)->format('d M Y');
            } else {
                $startDate = $today->format('Y-m-d');
                $endDate = $startDate;
                $periodLabel = __('Today') . ' (' . $today->format('d M Y') . ')';
            }
        }

        // 2. Query Bookings
        $bookingsQuery = TravelBooking::withoutGlobalScope(ShopScope::class)
            ->whereIn('shop_id', $allowedShopIds)
            ->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->where('booking_status', '!=', 'cancelled')
            ->with(['trip', 'customer', 'creator.employee', 'employee.user', 'shop']);

        // 3. Query Expenses
        $expensesQuery = Expense::withoutGlobalScope(ShopScope::class)
            ->whereIn('shop_id', $allowedShopIds)
            ->whereBetween('expense_date', [$startDate, $endDate])
            ->with(['shop', 'user.employee', 'employee.user']);

        // Filter: Specific Office / Branch
        $selectedOffice = null;
        $filteredShopIds = $allowedShopIds;
        if ($isAdmin && $request->filled('shop_id')) {
            $shopId = (int) $request->shop_id;
            $bookingsQuery->where('shop_id', $shopId);
            $expensesQuery->where('shop_id', $shopId);
            $selectedOffice = Shop::find($shopId);
            $filteredShopIds = [$shopId];
        } elseif (!$isAdmin) {
            $selectedOffice = $user->shop;
            $filteredShopIds = $user->shop_id ? [$user->shop_id] : $allowedShopIds;
        }

        // Filter: Specific Employee / User
        if ($isAdmin && $request->filled('user_id')) {
            $userId = (int) $request->user_id;
            $filterUser = User::find($userId);
            $filterEmp = $filterUser?->employee;
            $userName = $filterUser ? $filterUser->name : '';

            $bookingsQuery->where(function ($q) use ($userId, $filterEmp, $userName) {
                $q->where('created_by', $userId)
                  ->orWhere('salesman_name', $userName);
                if ($filterEmp) {
                    $q->orWhere('employee_id', $filterEmp->id);
                }
            });

            $expensesQuery->where(function ($q) use ($userId, $filterEmp) {
                $q->where('user_id', $userId);
                if ($filterEmp) {
                    $q->orWhere('employee_id', $filterEmp->id);
                }
            });
        } elseif (!$isAdmin) {
            // Employee sees strictly their own bookings & own expenses
            $currentEmp = $user->employee;

            $bookingsQuery->where(function ($q) use ($user, $currentEmp) {
                $q->where('created_by', $user->id);
                if ($currentEmp) {
                    $q->orWhere('employee_id', $currentEmp->id);
                }
            });

            $expensesQuery->where(function ($q) use ($user, $currentEmp) {
                $q->where('user_id', $user->id);
                if ($currentEmp) {
                    $q->orWhere('employee_id', $currentEmp->id);
                }
            });
        }

        $bookings = $bookingsQuery->latest('created_at')->get();
        $expenses = $expensesQuery->latest('expense_date')->latest('id')->get();

        // 4. Per-Shop & Per-Staff Aggregation Matrices
        $shopStats = [];
        $shopsInScope = Shop::whereIn('id', $filteredShopIds)
            ->orderByRaw('CASE WHEN parent_shop_id IS NULL THEN 0 ELSE 1 END, id ASC')
            ->get();
        foreach ($shopsInScope as $sh) {
            $shopStats[$sh->id] = [
                'shop_id' => $sh->id,
                'name' => $sh->name,
                'is_branch' => !empty($sh->parent_shop_id),
                'seats_count' => 0,
                'complete_count' => 0,
                'pending_count' => 0,
                'gross_sales' => 0.0,
                'cash_collected' => 0.0,
                'balance_due' => 0.0,
                'expenses' => 0.0,
                'expenses_count' => 0,
                'net_cash' => 0.0,
                'active_staff_keys' => [],
            ];
        }

        $staffStats = [];
        if ($isAdmin && !$request->filled('user_id')) {
            $registeredEmployees = Employee::withoutGlobalScope(ShopScope::class)
                ->whereIn('shop_id', $filteredShopIds)
                ->with(['user', 'shop'])
                ->orderBy('name')
                ->get();

            foreach ($registeredEmployees as $emp) {
                $empKey = 'emp_' . $emp->id;
                $staffStats[$empKey] = [
                    'key' => $empKey,
                    'employee_id' => $emp->id,
                    'user_id' => $emp->user_id,
                    'name' => $emp->name,
                    'designation' => $emp->designation ?: __('Staff'),
                    'phone' => $emp->phone ?: ($emp->user?->phone ?? null),
                    'shop_id' => $emp->shop_id,
                    'office' => $emp->shop ? $emp->shop->name : __('Office'),
                    'seats_count' => 0,
                    'complete_count' => 0,
                    'pending_count' => 0,
                    'booking_refs' => [],
                    'gross_sales' => 0.0,
                    'cash_collected' => 0.0,
                    'balance_due' => 0.0,
                    'expenses' => 0.0,
                    'expenses_count' => 0,
                    'net_cash' => 0.0,
                ];
            }
        }

        $grandCompleteCount = 0;
        $grandPendingCount = 0;

        foreach ($bookings as $b) {
            $actor = \App\Services\TravelAnalyticsService::resolveBookingActor($b);
            $key = $actor['key'];
            $isComplete = \App\Services\TravelAnalyticsService::isPaymentComplete($b);
            if ($isComplete) {
                $grandCompleteCount++;
            } else {
                $grandPendingCount++;
            }

            if (!isset($staffStats[$key])) {
                $staffStats[$key] = [
                    'key' => $key,
                    'employee_id' => $actor['employee_id'],
                    'user_id' => $actor['user_id'],
                    'name' => $actor['name'],
                    'designation' => $actor['designation'],
                    'phone' => $actor['phone'],
                    'shop_id' => $actor['shop_id'],
                    'office' => $actor['office'],
                    'seats_count' => 0,
                    'complete_count' => 0,
                    'pending_count' => 0,
                    'booking_refs' => [],
                    'gross_sales' => 0.0,
                    'cash_collected' => 0.0,
                    'balance_due' => 0.0,
                    'expenses' => 0.0,
                    'expenses_count' => 0,
                    'net_cash' => 0.0,
                ];
            }

            $staffStats[$key]['seats_count'] += 1;
            $staffStats[$key]['complete_count'] += $isComplete ? 1 : 0;
            $staffStats[$key]['pending_count'] += $isComplete ? 0 : 1;
            $staffStats[$key]['booking_refs'][$b->booking_reference] = true;
            $staffStats[$key]['gross_sales'] += (float) $b->total_amount;
            $staffStats[$key]['cash_collected'] += (float) $b->paid_amount;
            $staffStats[$key]['balance_due'] += (float) $b->balance_due;

            $sid = (int) $b->shop_id;
            if (isset($shopStats[$sid])) {
                $shopStats[$sid]['seats_count'] += 1;
                $shopStats[$sid]['complete_count'] += $isComplete ? 1 : 0;
                $shopStats[$sid]['pending_count'] += $isComplete ? 0 : 1;
                $shopStats[$sid]['gross_sales'] += (float) $b->total_amount;
                $shopStats[$sid]['cash_collected'] += (float) $b->paid_amount;
                $shopStats[$sid]['balance_due'] += (float) $b->balance_due;
                $shopStats[$sid]['active_staff_keys'][$key] = true;
            }
        }

        foreach ($expenses as $exp) {
            $actor = \App\Services\TravelAnalyticsService::resolveExpenseActor($exp);
            $key = $actor['key'];

            if (!isset($staffStats[$key])) {
                $staffStats[$key] = [
                    'key' => $key,
                    'employee_id' => $actor['employee_id'],
                    'user_id' => $actor['user_id'],
                    'name' => $actor['name'],
                    'designation' => $actor['designation'],
                    'phone' => $actor['phone'],
                    'shop_id' => $actor['shop_id'],
                    'office' => $actor['office'],
                    'seats_count' => 0,
                    'complete_count' => 0,
                    'pending_count' => 0,
                    'booking_refs' => [],
                    'gross_sales' => 0.0,
                    'cash_collected' => 0.0,
                    'balance_due' => 0.0,
                    'expenses' => 0.0,
                    'expenses_count' => 0,
                    'net_cash' => 0.0,
                ];
            }

            $staffStats[$key]['expenses'] += (float) $exp->amount;
            $staffStats[$key]['expenses_count'] += 1;

            $sid = (int) $exp->shop_id;
            if (isset($shopStats[$sid])) {
                $shopStats[$sid]['expenses'] += (float) $exp->amount;
                $shopStats[$sid]['expenses_count'] += 1;
                $shopStats[$sid]['active_staff_keys'][$key] = true;
            }
        }

        // Finalize calculations
        foreach ($staffStats as &$st) {
            $st['bookings_count'] = count($st['booking_refs']);
            $st['net_cash'] = $st['cash_collected'] - $st['expenses'];
        }
        unset($st);

        foreach ($shopStats as &$shSt) {
            $shSt['active_staff_count'] = count($shSt['active_staff_keys']);
            $shSt['net_cash'] = $shSt['cash_collected'] - $shSt['expenses'];
            unset($shSt['active_staff_keys']);
        }
        unset($shSt);

        // Sort by seats booked descending, then cash collected, then name
        uasort($staffStats, function ($a, $b) {
            $seatCmp = $b['seats_count'] <=> $a['seats_count'];
            if ($seatCmp !== 0) {
                return $seatCmp;
            }
            $expCmp = $b['expenses'] <=> $a['expenses'];
            if ($expCmp !== 0) {
                return $expCmp;
            }
            return strcasecmp($a['name'], $b['name']);
        });

        // 5. Grand Totals
        $grandSeats = $bookings->count();
        $grandSales = (float) $bookings->sum('total_amount');
        $grandCashIn = (float) $bookings->sum('paid_amount');
        $grandPendingDue = (float) $bookings->sum('balance_due');
        $grandExpenses = (float) $expenses->sum('amount');
        $grandNetCash = $grandCashIn - $grandExpenses;

        // Available offices and staff for filter dropdowns
        $availableOffices = $isAdmin ? Shop::whereIn('id', $allowedShopIds)->get() : collect();
        $availableStaff = $isAdmin ? User::whereIn('shop_id', $allowedShopIds)->orderBy('name')->get() : collect();

        $currentShop = current_shop() ?: ($selectedOffice ?: Shop::first());
        $setting = $currentShop ? $currentShop->setting : null;
        $reportType = $request->get('type', 'full');

        return compact(
            'bookings',
            'expenses',
            'shopStats',
            'staffStats',
            'grandSeats',
            'grandCompleteCount',
            'grandPendingCount',
            'grandSales',
            'grandCashIn',
            'grandPendingDue',
            'grandExpenses',
            'grandNetCash',
            'startDate',
            'endDate',
            'periodLabel',
            'selectedOffice',
            'availableOffices',
            'availableStaff',
            'currentShop',
            'setting',
            'isAdmin',
            'reportType'
        );
    }

    /**
     * Display the Daily Closing & Staff Sales Web Dashboard.
     */
    public function index(Request $request)
    {
        $data = $this->buildReportData($request);
        return view('travel.reports.daily_report', $data);
    }

    /**
     * Download or view the official Daily Staff Sales & Expenses Statement PDF.
     */
    public function downloadPdf(Request $request)
    {
        $data = $this->buildReportData($request);

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'orientation' => 'P',
            'margin_left' => 5,
            'margin_right' => 5,
            'margin_top' => 5,
            'margin_bottom' => 5,
            'default_font' => 'amiri',
            'autoScriptToLang' => true,
            'autoLangToFont'   => true,
        ]);

        if (app()->getLocale() === 'ar') {
            $mpdf->SetDirectionality('rtl');
        }

        $html = view('travel.reports.daily_report_pdf', $data)->render();
        $mpdf->WriteHTML($html);

        $prefix = ($data['reportType'] === 'staff_summary') ? 'Staff_Performance_Cash_Summary_' : 'Daily_Closing_Statement_';
        $filename = $prefix . $data['startDate'] . '_' . travel_now()->format('His') . '.pdf';
        $disposition = $request->has('download') ? 'attachment' : 'inline';

        return response($mpdf->Output('', 'S'))
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', $disposition . '; filename="' . $filename . '"');
    }
}
