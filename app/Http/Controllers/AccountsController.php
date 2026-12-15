<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\DailyProfit;
use App\Models\SalaryPayment;
use App\Models\Employee;
use App\Models\Expense;

class AccountsController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    // Updated: Super admin can access all shops

    /**
     * Get the authenticated user's shop or null (for super admin)
     * Super admins can access all shops
     */
    private function getShopOrNull()
    {
        $user = auth()->user();

        // Super admin can access all shops
        if ($user->isSuperAdmin()) {
            return null;
        }

        // Other users must have a shop assigned
        $shop = $user->shop;
        if (!$shop) {
            abort(403, __('You do not have a shop assigned. Please contact the administrator.'));
        }
        return $shop;
    }

    /**
     * Apply shop filter to query - returns query with shop filter if not super admin
     */
    private function applyShopFilter($query, $shop)
    {
        if ($shop) {
            return $query->where('shop_id', $shop->id);
        }
        return $query; // Super admin sees all shops
    }

    /**
     * Accounts Dashboard
     */
    public function index()
    {
        $shop = $this->getShopOrNull();
        $today = now()->toDateString();

        // Today's profit
        $todayProfitQuery = DailyProfit::where('profit_date', $today);
        $todayProfit = $this->applyShopFilter($todayProfitQuery, $shop)->first();

        // This month's profits
        $monthlyProfitsQuery = DailyProfit::whereMonth('profit_date', now()->month)
            ->whereYear('profit_date', now()->year);
        $monthlyProfits = $this->applyShopFilter($monthlyProfitsQuery, $shop)->get();

        $totalMonthlyIncome = $monthlyProfits->sum('travel_income') + $monthlyProfits->sum('other_income');
        $totalMonthlyExpenses = $monthlyProfits->sum('total_expenses') + $monthlyProfits->sum('salary_expenses');
        $totalMonthlyNetProfit = $monthlyProfits->sum('net_profit');

        // Recent salary payments
        $recentSalaryPaymentsQuery = SalaryPayment::with('employee');
        $recentSalaryPayments = $this->applyShopFilter($recentSalaryPaymentsQuery, $shop)
            ->orderBy('payment_date', 'desc')
            ->take(10)
            ->get();

        // Employee count with salary
        $employeesWithSalaryQuery = Employee::where('salary_status', 'active');
        $employeesWithSalary = $this->applyShopFilter($employeesWithSalaryQuery, $shop)->count();

        return view('accounts.index', compact(
            'todayProfit',
            'monthlyProfits',
            'totalMonthlyIncome',
            'totalMonthlyExpenses',
            'totalMonthlyNetProfit',
            'recentSalaryPayments',
            'employeesWithSalary'
        ));
    }

    /**
     * Daily Profits List
     */
    public function dailyProfits()
    {
        $shop = $this->getShopOrNull();
        $profitsQuery = DailyProfit::orderBy('profit_date', 'desc');
        $profits = $this->applyShopFilter($profitsQuery, $shop)->paginate(30);

        return view('accounts.daily_profits', compact('profits'));
    }

    /**
     * Create/Edit Daily Profit
     */
    public function createDailyProfit(Request $request)
    {
        $shop = $this->getShopOrNull();
        $date = $request->input('date', now()->toDateString());

        // Super admin needs to select a shop for creating profit
        if (!$shop) {
            $selectedShopId = $request->input('shop_id');
            if (!$selectedShopId) {
                // Redirect to shop selection or show error
                return redirect()->back()->with('error', __('Please select a shop to create daily profit.'));
            }
            $shop = \App\Models\Shop::find($selectedShopId);
            if (!$shop) {
                abort(404, __('Shop not found.'));
            }
        }

        $profit = DailyProfit::where('shop_id', $shop->id)
            ->where('profit_date', $date)
            ->first();

        // Auto-calculate expenses from expenses table
        $dayExpenses = Expense::where('shop_id', $shop->id)
            ->whereDate('expense_date', $date)
            ->sum('amount');

        return view('accounts.create_daily_profit', compact('profit', 'date', 'dayExpenses', 'shop'));
    }

    /**
     * Store Daily Profit
     */
    public function storeDailyProfit(Request $request)
    {
        $request->validate([
            'profit_date' => 'required|date',
            'travel_income' => 'required|numeric|min:0',
            'other_income' => 'nullable|numeric|min:0',
            'total_expenses' => 'required|numeric|min:0',
            'salary_expenses' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            'shop_id' => 'nullable|exists:shops,id', // Required for super admin
        ]);

        $shop = $this->getShopOrNull();

        // Super admin must select a shop
        if (!$shop) {
            if (!$request->shop_id) {
                return redirect()->back()->with('error', __('Please select a shop.'));
            }
            $shop = \App\Models\Shop::find($request->shop_id);
        }

        $profit = DailyProfit::updateOrCreate(
            [
                'shop_id' => $shop->id,
                'profit_date' => $request->profit_date,
            ],
            [
                'travel_income' => $request->travel_income,
                'other_income' => $request->other_income ?? 0,
                'total_expenses' => $request->total_expenses,
                'salary_expenses' => $request->salary_expenses ?? 0,
                'notes' => $request->notes,
                'created_by' => auth()->id(),
            ]
        );

        $profit->calculateNetProfit();

        return redirect()->route('accounts.daily-profits')
            ->with('success', __('Daily profit saved successfully.'));
    }

    /**
     * Salary Management
     */
    public function salaryManagement()
    {
        $shop = $this->getShopOrNull();

        $employeesQuery = Employee::where('salary_status', 'active');
        $employees = $this->applyShopFilter($employeesQuery, $shop)
            ->orderBy('name')
            ->get();

        $paymentsQuery = SalaryPayment::with('employee');
        $payments = $this->applyShopFilter($paymentsQuery, $shop)
            ->orderBy('payment_date', 'desc')
            ->paginate(30);

        return view('accounts.salary_management', compact('employees', 'payments'));
    }

    /**
     * Create Salary Payment
     */
    public function createSalaryPayment()
    {
        $shop = $this->getShopOrNull();

        $employeesQuery = Employee::where('salary_status', 'active');
        $employees = $this->applyShopFilter($employeesQuery, $shop)
            ->orderBy('name')
            ->get();

        return view('accounts.create_salary_payment', compact('employees'));
    }

    /**
     * Store Salary Payment
     */
    public function storeSalaryPayment(Request $request)
    {
        $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'payment_date' => 'required|date',
            'amount' => 'required|numeric|min:0',
            'payment_type' => 'required|in:full_salary,partial,advance,bonus',
            'payment_method' => 'required|in:cash,bank_transfer,check',
            'notes' => 'nullable|string',
        ]);

        $shop = $this->getShopOrNull();

        // Get the employee to determine shop_id
        $employee = Employee::find($request->employee_id);

        // If super admin, use the employee's shop
        if (!$shop) {
            $shop = $employee->shop;
        }

        SalaryPayment::create([
            'shop_id' => $shop->id,
            'employee_id' => $request->employee_id,
            'payment_date' => $request->payment_date,
            'amount' => $request->amount,
            'payment_type' => $request->payment_type,
            'payment_method' => $request->payment_method,
            'notes' => $request->notes,
            'created_by' => auth()->id(),
        ]);

        return redirect()->route('accounts.salary-management')
            ->with('success', __('Salary payment recorded successfully.'));
    }

    /**
     * Profit/Loss Report
     */
    public function profitLossReport(Request $request)
    {
        $shop = $this->getShopOrNull();
        $startDate = $request->input('start_date', now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', now()->endOfMonth()->toDateString());

        $profitsQuery = DailyProfit::whereBetween('profit_date', [$startDate, $endDate]);
        $profits = $this->applyShopFilter($profitsQuery, $shop)
            ->orderBy('profit_date')
            ->get();

        $totalIncome = $profits->sum('travel_income') + $profits->sum('other_income');
        $totalExpenses = $profits->sum('total_expenses') + $profits->sum('salary_expenses');
        $netProfit = $profits->sum('net_profit');

        return view('accounts.profit_loss_report', compact(
            'profits',
            'startDate',
            'endDate',
            'totalIncome',
            'totalExpenses',
            'netProfit'
        ));
    }
}
