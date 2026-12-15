@extends('admin.layouts.app')

@section('title', $profit ? __('Edit Daily Profit') : __('Add Daily Profit'))

@section('content')
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">{{ $profit ? __('Edit Daily Profit') : __('Add Daily Profit') }}</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('accounts.index') }}">{{ __('Accounts') }}</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('accounts.daily-profits') }}">{{ __('Daily Profits') }}</a></li>
                    <li class="breadcrumb-item active">{{ $profit ? __('Edit') : __('Add') }}</li>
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
                        <form method="POST" action="{{ route('accounts.store-daily-profit') }}">
                            @csrf
                            <input type="hidden" name="profit_date" value="{{ $date }}">

                            @if(auth()->user()->isSuperAdmin())
                                <div class="row mb-3">
                                    <div class="col-md-12">
                                        <label class="form-label">{{ __('Select Shop') }} <span class="text-danger">*</span></label>
                                        <select name="shop_id" class="form-control" required>
                                            <option value="">{{ __('-- Select Shop --') }}</option>
                                            @foreach(\App\Models\Shop::all() as $s)
                                                <option value="{{ $s->id }}" {{ (isset($shop) && $shop->id == $s->id) ? 'selected' : '' }}>{{ $s->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            @else
                                <input type="hidden" name="shop_id" value="{{ $shop->id ?? '' }}">
                            @endif

                            <div class="alert alert-info">
                                <strong>{{ __('Auto-calculated Expenses from System') }}:</strong> {{ format_currency($dayExpenses) }}
                                <input type="hidden" name="total_expenses" value="{{ $dayExpenses }}">
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Date') }}</label>
                                    <input type="date" class="form-control" value="{{ $date }}" disabled>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Travel Income') }}</label>
                                    <input type="number" step="0.01" name="travel_income" class="form-control" required value="{{ $profit->travel_income ?? 0 }}">
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Other Income') }}</label>
                                    <input type="number" step="0.01" name="other_income" class="form-control" value="{{ $profit->other_income ?? 0 }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Salary Expenses') }}</label>
                                    <input type="number" step="0.01" name="salary_expenses" class="form-control" value="{{ $profit->salary_expenses ?? 0 }}">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">{{ __('Notes') }}</label>
                                <textarea name="notes" class="form-control" rows="3">{{ $profit->notes ?? '' }}</textarea>
                            </div>

                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-1"></i> {{ __('Save') }}
                            </button>
                            <a href="{{ route('accounts.daily-profits') }}" class="btn btn-secondary">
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
