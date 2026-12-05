<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Expense;
use App\Models\Shop;
use App\Models\TravelBooking;
use App\Models\User;
use App\Scopes\ShopScope;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class TravelAnalyticsService
{
    /**
     * Resolve booking owner identity (Employee preferred, then Creator User, then Salesman Name).
     */
    public static function resolveBookingActor(TravelBooking $booking): array
    {
        $emp = $booking->employee ?: $booking->creator?->employee;
        $user = $booking->creator ?: $emp?->user;
        $officeName = $booking->shop ? $booking->shop->name : __('Office');

        if ($emp) {
            return [
                'key' => 'emp_' . $emp->id,
                'employee_id' => $emp->id,
                'user_id' => $emp->user_id ?: $user?->id,
                'name' => $emp->name,
                'designation' => $emp->designation ?: __('Staff'),
                'phone' => $emp->phone ?: ($user?->phone ?? null),
                'shop_id' => $booking->shop_id ?: $emp->shop_id,
                'office' => $officeName,
            ];
        }

        if ($user) {
            return [
                'key' => 'user_' . $user->id,
                'employee_id' => null,
                'user_id' => $user->id,
                'name' => $user->name,
                'designation' => $user->role ? ucfirst(str_replace('_', ' ', $user->role)) : __('Admin'),
                'phone' => $user->phone ?? null,
                'shop_id' => $booking->shop_id ?: $user->shop_id,
                'office' => $officeName,
            ];
        }

        if (!empty($booking->salesman_name)) {
            return [
                'key' => 'name_' . md5(mb_strtolower(trim($booking->salesman_name))),
                'employee_id' => null,
                'user_id' => null,
                'name' => $booking->salesman_name,
                'designation' => __('Booking Agent'),
                'phone' => $booking->salesman_phone ?? null,
                'shop_id' => $booking->shop_id,
                'office' => $officeName,
            ];
        }

        return [
            'key' => 'direct_online',
            'employee_id' => null,
            'user_id' => null,
            'name' => __('Direct / Front Desk'),
            'designation' => __('System'),
            'phone' => null,
            'shop_id' => $booking->shop_id,
            'office' => $officeName,
        ];
    }

    /**
     * Resolve expense owner identity consistently with booking actors so employee rows merge cleanly.
     */
    public static function resolveExpenseActor(Expense $expense): array
    {
        $emp = $expense->employee ?: $expense->user?->employee;
        $user = $expense->user ?: $emp?->user;
        $officeName = $expense->shop ? $expense->shop->name : __('Office');

        if ($emp) {
            return [
                'key' => 'emp_' . $emp->id,
                'employee_id' => $emp->id,
                'user_id' => $emp->user_id ?: $user?->id,
                'name' => $emp->name,
                'designation' => $emp->designation ?: __('Staff'),
                'phone' => $emp->phone ?: ($user?->phone ?? null),
                'shop_id' => $expense->shop_id ?: $emp->shop_id,
                'office' => $officeName,
            ];
        }

        if ($user) {
            return [
                'key' => 'user_' . $user->id,
                'employee_id' => null,
                'user_id' => $user->id,
                'name' => $user->name,
                'designation' => $user->role ? ucfirst(str_replace('_', ' ', $user->role)) : __('Admin'),
                'phone' => $user->phone ?? null,
                'shop_id' => $expense->shop_id ?: $user->shop_id,
                'office' => $officeName,
            ];
        }

        return [
            'key' => 'office_' . $expense->shop_id,
            'employee_id' => null,
            'user_id' => null,
            'name' => $officeName . ' ' . __('Office'),
            'designation' => __('Branch Expense'),
            'phone' => null,
            'shop_id' => $expense->shop_id,
            'office' => $officeName,
        ];
    }

    /**
     * Determine whether a booking's payment is complete vs pending.
     */
    public static function isPaymentComplete(TravelBooking $booking): bool
    {
        if ($booking->payment_status === 'paid') {
            return true;
        }
        return (float) $booking->balance_due <= 0.009;
    }

    /**
     * Build dashboard overview containing Today's summary, per-Shop breakdown, and per-Employee breakdown.
     */
    public static function buildDashboardBreakdown(array $shopIds): array
    {
        if (empty($shopIds)) {
            return [
                'daily' => [
                    'records' => 0,
                    'complete_count' => 0,
                    'pending_count' => 0,
                    'gross_sales' => 0.0,
                    'complete_amount' => 0.0,
                    'pending_amount' => 0.0,
                    'expenses' => 0.0,
                    'net_cash' => 0.0,
                ],
                'shopBreakdown' => [],
                'employeeBreakdown' => [],
            ];
        }

        $todayStr = Carbon::today()->format('Y-m-d');
        $todayStart = $todayStr . ' 00:00:00';
        $todayEnd = $todayStr . ' 23:59:59';

        $shops = Shop::whereIn('id', $shopIds)
            ->orderByRaw('CASE WHEN parent_shop_id IS NULL THEN 0 ELSE 1 END, id ASC')
            ->get()
            ->keyBy('id');

        $employees = Employee::withoutGlobalScope(ShopScope::class)
            ->whereIn('shop_id', $shopIds)
            ->with(['user', 'shop'])
            ->orderBy('name')
            ->get();

        $bookings = TravelBooking::withoutGlobalScope(ShopScope::class)
            ->whereIn('shop_id', $shopIds)
            ->where('booking_status', '!=', 'cancelled')
            ->with(['employee.user', 'creator.employee', 'shop'])
            ->get();

        $todayExpenses = Expense::withoutGlobalScope(ShopScope::class)
            ->whereIn('shop_id', $shopIds)
            ->whereDate('expense_date', $todayStr)
            ->with(['employee.user', 'user.employee', 'shop'])
            ->get();

        // Initialize Shop rows
        $shopBreakdown = [];
        foreach ($shops as $sid => $shop) {
            $shopBreakdown[$sid] = [
                'shop_id' => $sid,
                'name' => $shop->name,
                'is_branch' => !empty($shop->parent_shop_id),
                'employees_count' => $employees->where('shop_id', $sid)->count(),
                'total_records' => 0,
                'complete_count' => 0,
                'pending_count' => 0,
                'gross_sales' => 0.0,
                'complete_amount' => 0.0,
                'pending_amount' => 0.0,
                'today_records' => 0,
                'today_complete_count' => 0,
                'today_pending_count' => 0,
                'today_gross_sales' => 0.0,
                'today_complete_amount' => 0.0,
                'today_pending_amount' => 0.0,
                'today_expenses' => 0.0,
                'today_net_cash' => 0.0,
            ];
        }

        // Initialize all registered Employees (so even 0-record staff show up for Admin)
        $employeeBreakdown = [];
        foreach ($employees as $emp) {
            $key = 'emp_' . $emp->id;
            $employeeBreakdown[$key] = self::emptyEmployeeRow(
                $key,
                $emp->id,
                $emp->user_id,
                $emp->name,
                $emp->designation ?: __('Staff'),
                $emp->phone ?: ($emp->user?->phone ?? null),
                $emp->shop_id,
                $emp->shop?->name ?: ($shops->get($emp->shop_id)?->name ?? __('Office'))
            );
        }

        // Daily summary
        $daily = [
            'records' => 0,
            'complete_count' => 0,
            'pending_count' => 0,
            'gross_sales' => 0.0,
            'complete_amount' => 0.0,
            'pending_amount' => 0.0,
            'expenses' => 0.0,
            'net_cash' => 0.0,
        ];

        foreach ($bookings as $b) {
            $isComplete = self::isPaymentComplete($b);
            $totalAmt = (float) $b->total_amount;
            $paidAmt = (float) $b->paid_amount;
            $dueAmt = (float) $b->balance_due;
            $createdStr = $b->created_at ? $b->created_at->format('Y-m-d H:i:s') : '';
            $isToday = ($createdStr >= $todayStart && $createdStr <= $todayEnd);

            // Daily overall
            if ($isToday) {
                $daily['records']++;
                if ($isComplete) {
                    $daily['complete_count']++;
                } else {
                    $daily['pending_count']++;
                }
                $daily['gross_sales'] += $totalAmt;
                $daily['complete_amount'] += $paidAmt;
                $daily['pending_amount'] += $dueAmt;
            }

            // Per-Shop aggregation
            $sid = (int) $b->shop_id;
            if (isset($shopBreakdown[$sid])) {
                $shopBreakdown[$sid]['total_records']++;
                if ($isComplete) {
                    $shopBreakdown[$sid]['complete_count']++;
                } else {
                    $shopBreakdown[$sid]['pending_count']++;
                }
                $shopBreakdown[$sid]['gross_sales'] += $totalAmt;
                $shopBreakdown[$sid]['complete_amount'] += $paidAmt;
                $shopBreakdown[$sid]['pending_amount'] += $dueAmt;

                if ($isToday) {
                    $shopBreakdown[$sid]['today_records']++;
                    if ($isComplete) {
                        $shopBreakdown[$sid]['today_complete_count']++;
                    } else {
                        $shopBreakdown[$sid]['today_pending_count']++;
                    }
                    $shopBreakdown[$sid]['today_gross_sales'] += $totalAmt;
                    $shopBreakdown[$sid]['today_complete_amount'] += $paidAmt;
                    $shopBreakdown[$sid]['today_pending_amount'] += $dueAmt;
                }
            }

            // Per-Employee aggregation
            $actor = self::resolveBookingActor($b);
            $eKey = $actor['key'];
            if (!isset($employeeBreakdown[$eKey])) {
                $employeeBreakdown[$eKey] = self::emptyEmployeeRow(
                    $eKey,
                    $actor['employee_id'],
                    $actor['user_id'],
                    $actor['name'],
                    $actor['designation'],
                    $actor['phone'],
                    $actor['shop_id'],
                    $actor['office']
                );
            }

            $employeeBreakdown[$eKey]['total_records']++;
            if ($isComplete) {
                $employeeBreakdown[$eKey]['complete_count']++;
            } else {
                $employeeBreakdown[$eKey]['pending_count']++;
            }
            $employeeBreakdown[$eKey]['gross_sales'] += $totalAmt;
            $employeeBreakdown[$eKey]['complete_amount'] += $paidAmt;
            $employeeBreakdown[$eKey]['pending_amount'] += $dueAmt;

            if ($isToday) {
                $employeeBreakdown[$eKey]['today_records']++;
                if ($isComplete) {
                    $employeeBreakdown[$eKey]['today_complete_count']++;
                } else {
                    $employeeBreakdown[$eKey]['today_pending_count']++;
                }
                $employeeBreakdown[$eKey]['today_gross_sales'] += $totalAmt;
                $employeeBreakdown[$eKey]['today_complete_amount'] += $paidAmt;
                $employeeBreakdown[$eKey]['today_pending_amount'] += $dueAmt;
            }
        }

        // Factor Today's Expenses
        foreach ($todayExpenses as $exp) {
            $amt = (float) $exp->amount;
            $daily['expenses'] += $amt;

            $sid = (int) $exp->shop_id;
            if (isset($shopBreakdown[$sid])) {
                $shopBreakdown[$sid]['today_expenses'] += $amt;
            }

            $actor = self::resolveExpenseActor($exp);
            $eKey = $actor['key'];
            if (!isset($employeeBreakdown[$eKey])) {
                $employeeBreakdown[$eKey] = self::emptyEmployeeRow(
                    $eKey,
                    $actor['employee_id'],
                    $actor['user_id'],
                    $actor['name'],
                    $actor['designation'],
                    $actor['phone'],
                    $actor['shop_id'],
                    $actor['office']
                );
            }
            $employeeBreakdown[$eKey]['today_expenses'] += $amt;
        }

        $daily['net_cash'] = $daily['complete_amount'] - $daily['expenses'];

        foreach ($shopBreakdown as &$sb) {
            $sb['today_net_cash'] = $sb['today_complete_amount'] - $sb['today_expenses'];
        }
        unset($sb);

        foreach ($employeeBreakdown as &$eb) {
            $eb['today_net_cash'] = $eb['today_complete_amount'] - $eb['today_expenses'];
        }
        unset($eb);

        // Sort employees: most active today, then total records, then name
        uasort($employeeBreakdown, function ($a, $b) {
            $todayCmp = $b['today_records'] <=> $a['today_records'];
            if ($todayCmp !== 0) {
                return $todayCmp;
            }
            $totalCmp = $b['total_records'] <=> $a['total_records'];
            if ($totalCmp !== 0) {
                return $totalCmp;
            }
            return strcasecmp($a['name'], $b['name']);
        });

        return [
            'daily' => $daily,
            'shopBreakdown' => array_values($shopBreakdown),
            'employeeBreakdown' => array_values($employeeBreakdown),
        ];
    }

    private static function emptyEmployeeRow(
        string $key,
        ?int $employeeId,
        ?int $userId,
        string $name,
        ?string $designation,
        ?string $phone,
        ?int $shopId,
        string $office
    ): array {
        return [
            'key' => $key,
            'employee_id' => $employeeId,
            'user_id' => $userId,
            'name' => $name,
            'designation' => $designation,
            'phone' => $phone,
            'shop_id' => $shopId,
            'office' => $office,
            'total_records' => 0,
            'complete_count' => 0,
            'pending_count' => 0,
            'gross_sales' => 0.0,
            'complete_amount' => 0.0,
            'pending_amount' => 0.0,
            'today_records' => 0,
            'today_complete_count' => 0,
            'today_pending_count' => 0,
            'today_gross_sales' => 0.0,
            'today_complete_amount' => 0.0,
            'today_pending_amount' => 0.0,
            'today_expenses' => 0.0,
            'today_net_cash' => 0.0,
        ];
    }
}
