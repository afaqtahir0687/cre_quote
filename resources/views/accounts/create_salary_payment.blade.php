@extends('admin.layouts.app')

@section('title', __('Add Salary Payment'))

@section('content')
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">{{ __('Add Salary Payment') }}</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('accounts.index') }}">{{ __('Accounts') }}</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('accounts.salary-management') }}">{{ __('Salary Management') }}</a></li>
                    <li class="breadcrumb-item active">{{ __('Add Payment') }}</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<div class="content">
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-body">
                        <form method="POST" action="{{ route('accounts.store-salary-payment') }}">
                            @csrf

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Employee') }}</label>
                                    <select name="employee_id" class="form-select" required>
                                        <option value="">{{ __('Select Employee') }}</option>
                                        @foreach($employees as $employee)
                                        <option value="{{ $employee->id }}">{{ $employee->name }} - {{ $employee->designation }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Payment Date') }}</label>
                                    <input type="date" name="payment_date" class="form-control" required value="{{ now()->toDateString() }}">
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Amount') }}</label>
                                    <input type="number" step="0.01" name="amount" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Payment Type') }}</label>
                                    <select name="payment_type" class="form-select" required>
                                        <option value="full_salary">{{ __('Full Salary') }}</option>
                                        <option value="partial">{{ __('Partial') }}</option>
                                        <option value="advance">{{ __('Advance') }}</option>
                                        <option value="bonus">{{ __('Bonus') }}</option>
                                    </select>
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Payment Method') }}</label>
                                    <select name="payment_method" class="form-select" required>
                                        <option value="cash">{{ __('Cash') }}</option>
                                        <option value="bank_transfer">{{ __('Bank Transfer') }}</option>
                                        <option value="check">{{ __('Check') }}</option>
                                    </select>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">{{ __('Notes') }}</label>
                                <textarea name="notes" class="form-control" rows="3"></textarea>
                            </div>

                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-save me-1"></i> {{ __('Save Payment') }}
                            </button>
                            <a href="{{ route('accounts.salary-management') }}" class="btn btn-secondary">
                                {{ __('Cancel') }}
                            </a>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
