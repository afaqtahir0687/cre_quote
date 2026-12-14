@extends('admin.layouts.app')

@section('title', __('Profit/Loss Report'))

@section('content')
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">{{ __('Profit/Loss Report') }}</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('accounts.index') }}">{{ __('Accounts') }}</a></li>
                    <li class="breadcrumb-item active">{{ __('Profit/Loss Report') }}</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<div class="content">
    <div class="container-fluid">
        <!-- Date Filter -->
        <div class="card card-primary card-outline mb-4">
            <div class="card-body">
                <form method="GET" action="{{ route('accounts.profit-loss-report') }}">
                    <div class="row">
                        <div class="col-md-4">
                            <label class="form-label">{{ __('Start Date') }}</label>
                            <input type="date" name="start_date" class="form-control" value="{{ $startDate }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ __('End Date') }}</label>
                            <input type="date" name="end_date" class="form-control" value="{{ $endDate }}">
                        </div>
                        <div class="col-md-4 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-filter me-1"></i> {{ __('Filter') }}
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Summary -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <h6 class="card-title">{{ __('Total Income') }}</h6>
                        <h3 class="card-text">{{ format_currency($totalIncome) }}</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-danger text-white">
                    <div class="card-body">
                        <h6 class="card-title">{{ __('Total Expenses') }}</h6>
                        <h3 class="card-text">{{ format_currency($totalExpenses) }}</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card {{ $netProfit >= 0 ? 'bg-success' : 'bg-danger' }} text-white">
                    <div class="card-body">
                        <h6 class="card-title">{{ __('Net Profit/Loss') }}</h6>
                        <h3 class="card-text">{{ format_currency($netProfit) }}</h3>
                    </div>
                </div>
            </div>
        </div>

        <!-- Details Table -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">{{ __('Daily Breakdown') }}</h3>
            </div>
            <div class="card-body p-0">
                @if($profits->count() > 0)
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>{{ __('Date') }}</th>
                                <th>{{ __('Travel Income') }}</th>
                                <th>{{ __('Other Income') }}</th>
                                <th>{{ __('Total Expenses') }}</th>
                                <th>{{ __('Salary Expenses') }}</th>
                                <th>{{ __('Net Profit') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($profits as $profit)
                            <tr>
                                <td>{{ $profit->profit_date->format('d M Y') }}</td>
                                <td>{{ format_currency($profit->travel_income) }}</td>
                                <td>{{ format_currency($profit->other_income) }}</td>
                                <td>{{ format_currency($profit->total_expenses) }}</td>
                                <td>{{ format_currency($profit->salary_expenses) }}</td>
                                <td class="{{ $profit->net_profit >= 0 ? 'text-success' : 'text-danger' }}">
                                    {{ format_currency($profit->net_profit) }}
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="table-dark">
                                <th>{{ __('Total') }}</th>
                                <th>{{ format_currency($profits->sum('travel_income')) }}</th>
                                <th>{{ format_currency($profits->sum('other_income')) }}</th>
                                <th>{{ format_currency($profits->sum('total_expenses')) }}</th>
                                <th>{{ format_currency($profits->sum('salary_expenses')) }}</th>
                                <th class="{{ $netProfit >= 0 ? 'text-success' : 'text-danger' }}">
                                    {{ format_currency($netProfit) }}
                                </th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                @else
                <p class="text-muted p-3">{{ __('No data available for selected date range.') }}</p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
