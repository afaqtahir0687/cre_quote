@extends('admin.layouts.app')

@section('title', __('Salary Management'))

@section('content')
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">{{ __('Salary Management') }}</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('accounts.index') }}">{{ __('Accounts') }}</a></li>
                    <li class="breadcrumb-item active">{{ __('Salary Management') }}</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<div class="content">
    <div class="container-fluid">
        <div class="row mb-3">
            <div class="col-md-12">
                <a href="{{ route('accounts.create-salary-payment') }}" class="btn btn-success">
                    <i class="fas fa-plus me-1"></i> {{ __('Add Salary Payment') }}
                </a>
            </div>
        </div>

        <!-- Employees with Salary -->
        <div class="card card-primary card-outline mb-4">
            <div class="card-header">
                <h3 class="card-title">{{ __('Employees with Active Salary') }}</h3>
            </div>
            <div class="card-body p-0">
                @if($employees->count() > 0)
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>{{ __('Name') }}</th>
                                <th>{{ __('Designation') }}</th>
                                <th>{{ __('Salary Type') }}</th>
                                <th>{{ __('Monthly Salary') }}</th>
                                <th>{{ __('Hourly Rate') }}</th>
                                <th>{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($employees as $employee)
                            <tr>
                                <td>{{ $employee->name }}</td>
                                <td>{{ $employee->designation }}</td>
                                <td>{{ ucfirst($employee->salary_type) }}</td>
                                <td>{{ $employee->monthly_salary ? format_currency($employee->monthly_salary) : '-' }}</td>
                                <td>{{ $employee->hourly_rate ? format_currency($employee->hourly_rate) : '-' }}</td>
                                <td>
                                    <span class="badge bg-success">{{ ucfirst($employee->salary_status) }}</span>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <p class="text-muted p-3">{{ __('No employees with active salary.') }}</p>
                @endif
            </div>
        </div>

        <!-- Salary Payments History -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">{{ __('Salary Payments History') }}</h3>
            </div>
            <div class="card-body p-0">
                @if($payments->count() > 0)
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>{{ __('Date') }}</th>
                                <th>{{ __('Employee') }}</th>
                                <th>{{ __('Amount') }}</th>
                                <th>{{ __('Type') }}</th>
                                <th>{{ __('Method') }}</th>
                                <th>{{ __('Notes') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($payments as $payment)
                            <tr>
                                <td>{{ $payment->payment_date->format('d M Y') }}</td>
                                <td>{{ $payment->employee->name }}</td>
                                <td>{{ format_currency($payment->amount) }}</td>
                                <td>{{ ucfirst($payment->payment_type) }}</td>
                                <td>{{ ucfirst($payment->payment_method) }}</td>
                                <td>{{ $payment->notes ?? '-' }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $payments->links() }}
                @else
                <p class="text-muted p-3">{{ __('No salary payments recorded yet.') }}</p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
