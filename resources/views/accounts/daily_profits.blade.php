@extends('admin.layouts.app')

@section('title', __('Daily Profits'))

@section('content')
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">{{ __('Daily Profits') }}</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('accounts.index') }}">{{ __('Accounts') }}</a></li>
                    <li class="breadcrumb-item active">{{ __('Daily Profits') }}</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<div class="content">
    <div class="container-fluid">
        <div class="row mb-3">
            <div class="col-md-12">
                <a href="{{ route('accounts.create-daily-profit') }}" class="btn btn-primary">
                    <i class="fas fa-plus me-1"></i> {{ __('Add Daily Profit') }}
                </a>
            </div>
        </div>

        <div class="card">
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
                                <th>{{ __('Actions') }}</th>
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
                                <td>
                                    <a href="{{ route('accounts.create-daily-profit', ['date' => $profit->profit_date->format('Y-m-d')]) }}" class="btn btn-sm btn-warning">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $profits->links() }}
                @else
                <p class="text-muted p-3">{{ __('No daily profits recorded yet.') }}</p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
