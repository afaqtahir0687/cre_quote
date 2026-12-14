@extends('admin.layouts.app')

@section('title', __('Accounts Dashboard'))

@section('content')
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">{{ __('Accounts Dashboard') }}</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
                    <li class="breadcrumb-item active">{{ __('Accounts') }}</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<div class="content">
    <div class="container-fluid">
        <div class="row mb-3">
            <div class="col-md-3">
                <a href="{{ route('accounts.daily-profits') }}" class="btn btn-primary w-100 mb-2">
                    <i class="fas fa-chart-line me-1"></i> {{ __('Daily Profits') }}
                </a>
            </div>
            <div class="col-md-3">
                <a href="{{ route('accounts.salary-management') }}" class="btn btn-success w-100 mb-2">
                    <i class="fas fa-money-bill-wave me-1"></i> {{ __('Salary Management') }}
                </a>
            </div>
            <div class="col-md-3">
                <a href="{{ route('accounts.profit-loss-report') }}" class="btn btn-info w-100 mb-2">
                    <i class="fas fa-file-invoice-dollar me-1"></i> {{ __('Profit/Loss Report') }}
                </a>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <h6 class="card-title">{{ __('Monthly Income') }}</h6>
                        <h3 class="card-text">{{ format_currency($totalMonthlyIncome) }}</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-danger text-white">
                    <div class="card-body">
                        <h6 class="card-title">{{ __('Monthly Expenses') }}</h6>
                        <h3 class="card-text">{{ format_currency($totalMonthlyExpenses) }}</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <h6 class="card-title">{{ __('Net Profit') }}</h6>
                        <h3 class="card-text">{{ format_currency($totalMonthlyNetProfit) }}</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-info text-white">
                    <div class="card-body">
                        <h6 class="card-title">{{ __('Active Employees') }}</h6>
                        <h3 class="card-text">{{ $employeesWithSalary }}</h3>
                    </div>
                </div>
            </div>
        </div>

        <!-- Today's Profit -->
        @if($todayProfit)
        <div class="card card-warning card-outline mb-4">
            <div class="card-header">
                <h3 class="card-title">{{ __('Today\'s Profit') }} - {{ $todayProfit->profit_date->format('d M Y') }}</h3>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3">
                        <strong>{{ __('Travel Income') }}:</strong> {{ format_currency($todayProfit->travel_income) }}
                    </div>
                    <div class="col-md-3">
                        <strong>{{ __('Other Income') }}:</strong> {{ format_currency($todayProfit->other_income) }}
                    </div>
                    <div class="col-md-3">
                        <strong>{{ __('Total Expenses') }}:</strong> {{ format_currency($todayProfit->total_expenses) }}
                    </div>
                    <div class="col-md-3">
                        <strong>{{ __('Net Profit') }}:</strong> {{ format_currency($todayProfit->net_profit) }}
                    </div>
                </div>
            </div>
        </div>
        @else
        <div class="alert alert-info mb-4">
            <a href="{{ route('accounts.create-daily-profit') }}" class="btn btn-sm btn-success float-end">
                {{ __('Add Today\'s Profit') }}
            </a>
            {{ __('No profit recorded for today. Click to add.') }}
        </div>
        @endif

        <!-- Recent Salary Payments -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">{{ __('Recent Salary Payments') }}</h3>
            </div>
            <div class="card-body p-0">
                @if($recentSalaryPayments->count() > 0)
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>{{ __('Date') }}</th>
                                <th>{{ __('Employee') }}</th>
                                <th>{{ __('Amount') }}</th>
                                <th>{{ __('Type') }}</th>
                                <th>{{ __('Method') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($recentSalaryPayments as $payment)
                            <tr>
                                <td>{{ $payment->payment_date->format('d M Y') }}</td>
                                <td>{{ $payment->employee->name }}</td>
                                <td>{{ format_currency($payment->amount) }}</td>
                                <td>{{ __('' . ucfirst($payment->payment_type)) }}</td>
                                <td>{{ __('' . ucfirst($payment->payment_method)) }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <p class="text-muted p-3">{{ __('No salary payments recorded yet.') }}</p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
