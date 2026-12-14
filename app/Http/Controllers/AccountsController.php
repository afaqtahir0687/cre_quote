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

    /**
     * Get the authenticated user's shop or redirect with error
     */
    private function getShopOrRedirect()
    {
        $shop = auth()->user()->shop;
        if (!$shop) {
            abort(403, __('You do not have a shop assigned. Please contact the administrator.'));
        }
        return $shop;
    }

    /**
     * Accounts Dashboard
     */
    public function index()
    {
        $shop = $this->getShopOrRedirect();
        $today = now()->toDateString();

        // Today's profit
        $todayProfit = DailyProfit::where('shop_id', $shop->id)
            ->where('profit_date', $today)
            ->first();

        // This month's profits
        $monthlyProfits = DailyProfit::where('shop_id', $shop->id)
            ->whereMonth('profit_date', now()->month)
            ->whereYear('profit_date', now()->year)
            ->get();

        $totalMonthlyIncome = $monthlyProfits->sum('travel_income') + $monthlyProfits->sum('other_income');
        $totalMonthlyExpenses = $monthlyProfits->sum('total_expenses') + $monthlyProfits->sum('salary_expenses');
        $totalMonthlyNetProfit = $monthlyProfits->sum('net_profit');

        // Recent salary payments
        $recentSalaryPayments = SalaryPayment::with('employee')
            ->where('shop_id', $shop->id)
            ->orderBy('payment_date', 'desc')
            ->take(10)
            ->get();

        // Employee count with salary
        $employeesWithSalary = Employee::where('shop_id', $shop->id)
            ->where('salary_status', 'active')
            ->count();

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
        $shop = $this->getShopOrRedirect();
        $profits = DailyProfit::where('shop_id', $shop->id)
            ->orderBy('profit_date', 'desc')
            ->paginate(30);

        return view('accounts.daily_profits', compact('profits'));
    }

    /**
     * Create/Edit Daily Profit
     */
    public function createDailyProfit(Request $request)
    {
        $shop = $this->getShopOrRedirect();
        $date = $request->input('date', now()->toDateString());

        $profit = DailyProfit::where('shop_id', $shop->id)
            ->where('profit_date', $date)
            ->first();

        // Auto-calculate expenses from expenses table
        $dayExpenses = Expense::where('shop_id', $shop->id)
            ->whereDate('expense_date', $date)
            ->sum('amount');

        return view('accounts.create_daily_profit', compact('profit', 'date', 'dayExpenses'));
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
        ]);

        $shop = $this->getShopOrRedirect();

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
        $shop = $this->getShopOrRedirect();
        $employees = Employee::where('shop_id', $shop->id)
            ->where('salary_status', 'active')
            ->orderBy('name')
            ->get();

        $payments = SalaryPayment::with('employee')
            ->where('shop_id', $shop->id)
            ->orderBy('payment_date', 'desc')
            ->paginate(30);

        return view('accounts.salary_management', compact('employees', 'payments'));
    }

    /**
     * Create Salary Payment
     */
    public function createSalaryPayment()
    {
        $shop = $this->getShopOrRedirect();
        $employees = Employee::where('shop_id', $shop->id)
            ->where('salary_status', 'active')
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

        $shop = $this->getShopOrRedirect();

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
        $shop = $this->getShopOrRedirect();
        $startDate = $request->input('start_date', now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', now()->endOfMonth()->toDateString());

        $profits = DailyProfit::where('shop_id', $shop->id)
            ->whereBetween('profit_date', [$startDate, $endDate])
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
