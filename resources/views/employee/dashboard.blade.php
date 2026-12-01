@extends('admin.layouts.app')

@section('title', 'Employee Dashboard')

@section('content')
<!-- Active Shop Branding Banner for Employee -->
@php
    $dashLogo = shop_logo_url($currentShop, $setting);
    $dashTitle = shop_brand_name($currentShop, $setting);
@endphp
<div class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden" style="background: linear-gradient(135deg, #ffffff 0%, #f8faff 100%); border-left: 4px solid #0d6efd !important;">
    <div class="card-body p-3 p-md-4">
        <div class="d-flex align-items-center gap-3">
            <div class="bg-white p-2 rounded-3 shadow-sm border d-flex align-items-center justify-content-center" style="width: 60px; height: 60px; min-width: 60px;">
                @if($dashLogo)
                    <img src="{{ $dashLogo }}" alt="{{ $dashTitle }}" class="img-fluid" style="max-height: 46px; max-width: 46px; object-fit: contain;">
                @else
                    <div class="w-100 h-100 rounded bg-primary text-white d-flex align-items-center justify-content-center fs-4">
                        <i class="fas fa-store"></i>
                    </div>
                @endif
            </div>
            <div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <h5 class="fw-bold text-dark mb-0">{{ $dashTitle }}</h5>
                    @if($currentShop)
                        <span class="badge bg-light text-secondary border px-2 py-1 rounded-pill small">
                            <i class="fas fa-store me-1"></i>Branch #{{ $currentShop->id }}
                        </span>
                    @endif
                </div>
                <div class="text-muted small mt-1">
                    Welcome back, <strong>{{ auth()->user()->name }}</strong>. Here is your production and task summary.
                </div>
            </div>
        </div>
    </div>
</div>

@if(shop_has_module('travel_tourism') && !shop_has_module('job_orders'))
    <!-- Employee Personal Umrah & Travel KPI Cards (Strictly Own Data) -->
    <div class="row g-4 mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="card-modern kpi-card bg-gradient-indigo">
                <div class="icon-box">
                    <i class="fas fa-chair fa-lg"></i>
                </div>
                <h6 class="text-white-50 text-uppercase mb-2 fw-semibold">{{ __('My Confirmed Seats') }}</h6>
                <h2 class="mb-0 fw-bold text-white kpi-value" style="color: #ffffff !important;">{{ $myTravelStats['confirmed_bookings'] ?? 0 }}</h2>
                <small class="text-white-50 d-block mt-1">{{ $myTravelStats['total_bookings'] ?? 0 }} {{ __('Total Registered') }}</small>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card-modern kpi-card bg-gradient-emerald">
                <div class="icon-box">
                    <i class="fas fa-coins fa-lg"></i>
                </div>
                <h6 class="text-white-50 text-uppercase mb-2 fw-semibold">{{ __('My Total Sales') }}</h6>
                <h2 class="mb-0 fw-bold text-white kpi-value" style="color: #ffffff !important;">{{ format_currency($myTravelStats['travel_revenue'] ?? 0) }}</h2>
                <small class="text-white-50 d-block mt-1">{{ __('My Confirmed Bookings') }}</small>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card-modern kpi-card bg-gradient-amber">
                <div class="icon-box">
                    <i class="fas fa-wallet fa-lg"></i>
                </div>
                <h6 class="text-white-50 text-uppercase mb-2 fw-semibold">{{ __('My Cash Collected') }}</h6>
                <h2 class="mb-0 fw-bold text-white kpi-value" style="color: #ffffff !important;">{{ format_currency($myTravelStats['travel_paid'] ?? 0) }}</h2>
                <small class="text-white-50 d-block mt-1">{{ __('Actual Collected') }}</small>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card-modern kpi-card bg-gradient-rose">
                <div class="icon-box">
                    <i class="fas fa-clock fa-lg"></i>
                </div>
                <h6 class="text-white-50 text-uppercase mb-2 fw-semibold">{{ __('My Pending Due') }}</h6>
                <h2 class="mb-0 fw-bold text-white kpi-value" style="color: #ffffff !important;">{{ format_currency($myTravelStats['travel_pending'] ?? 0) }}</h2>
                <small class="text-white-50 d-block mt-1">{{ __('To Collect at Boarding') }}</small>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-12">
            <x-card :title="__('My Recent Seat Bookings')" :padding="false">
                <x-slot name="headerActions">
                    <a href="{{ route('travel.bookings.index') }}" class="btn btn-sm btn-link text-decoration-none fw-medium">{{ __('View All My Bookings') }}</a>
                </x-slot>

                <x-table>
                    <x-slot name="thead">
                        <th>{{ __('Seat #') }}</th>
                        <th>{{ __('Booking Ref') }}</th>
                        <th>{{ __('Passenger') }}</th>
                        <th>{{ __('Trip / Route') }}</th>
                        <th>{{ __('Total') }}</th>
                        <th>{{ __('Paid') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th class="text-end">{{ __('Action') }}</th>
                    </x-slot>

                    @forelse($myRecentBookings ?? [] as $b)
                        <tr>
                            <td><span class="badge bg-primary text-white">#{{ $b->seat_number }}</span></td>
                            <td class="fw-bold font-monospace small">{{ $b->booking_reference }}</td>
                            <td>
                                <div class="fw-semibold text-dark">{{ tdb($b->passenger_name) }}</div>
                                <div class="text-muted extra-small">{{ $b->passenger_phone }}</div>
                            </td>
                            <td>
                                @if($b->trip)
                                    <div class="small fw-semibold text-dark">{{ tdb($b->trip->title) }}</div>
                                    <div class="text-muted extra-small">{{ $b->trip->departure_date ? $b->trip->departure_date->format('d M Y') : '' }}</div>
                                @else
                                    <span class="text-muted">---</span>
                                @endif
                            </td>
                            <td class="fw-semibold font-monospace">{{ format_currency($b->total_amount) }}</td>
                            <td class="text-success fw-semibold font-monospace">{{ format_currency($b->paid_amount) }}</td>
                            <td>
                                <span class="badge-soft {{ $b->payment_status === 'paid' ? 'badge-soft-success' : ($b->payment_status === 'partial' ? 'badge-soft-warning' : 'badge-soft-danger') }}">
                                    {{ __(ucfirst($b->payment_status)) }}
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('travel.bookings.voucher', $b->id) }}" target="_blank" class="btn btn-sm btn-light border me-1" title="{{ __('Print Voucher') }}">
                                    <i class="fas fa-print text-primary"></i>
                                </a>
                                <a href="{{ route('travel.bookings.show', $b->id) }}" class="btn btn-sm btn-light border" title="{{ __('View') }}">
                                    <i class="fas fa-eye text-info"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">
                                {{ __('You have not booked any seats yet.') }}
                            </td>
                        </tr>
                    @endforelse
                </x-table>
            </x-card>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-12">
            <x-card :title="__('Quick Actions')">
                <div class="d-grid gap-3 d-md-flex flex-wrap">
                    <a href="{{ route('travel.bookings.create') }}" class="btn btn-primary-modern text-start d-flex align-items-center">
                        <i class="fas fa-ticket-alt me-3"></i>
                        <div>
                            <span class="d-block fw-bold">{{ __('Book a Seat') }}</span>
                            <small class="text-white-50 fw-normal">{{ __('Reserve a coach seat & print voucher') }}</small>
                        </div>
                    </a>
                    <a href="{{ route('travel.bookings.index') }}" class="btn btn-outline-primary border-2 text-start d-flex align-items-center py-3 rounded-3">
                        <i class="fas fa-list me-3 fa-lg opacity-75"></i>
                        <div>
                            <span class="d-block fw-bold text-dark">{{ __('My Seat Bookings') }}</span>
                            <small class="text-muted fw-normal">{{ __('View only my booked passengers') }}</small>
                        </div>
                    </a>
                    <a href="{{ route('travel.daily_report') }}" class="btn btn-outline-success border-2 text-start d-flex align-items-center py-3 rounded-3">
                        <i class="fas fa-file-invoice-dollar me-3 fa-lg opacity-75"></i>
                        <div>
                            <span class="d-block fw-bold text-dark">{{ __('My Daily Closing') }}</span>
                            <small class="text-muted fw-normal">{{ __('Check my daily sales, cash & expenses') }}</small>
                        </div>
                    </a>
                    <a href="{{ route('expenses.create') }}" class="btn btn-outline-warning border-2 text-start d-flex align-items-center py-3 rounded-3">
                        <i class="fas fa-wallet me-3 fa-lg opacity-75"></i>
                        <div>
                            <span class="d-block fw-bold text-dark">{{ __('Record Expense') }}</span>
                            <small class="text-muted fw-normal">{{ __('Log your daily office expense') }}</small>
                        </div>
                    </a>
                </div>
            </x-card>
        </div>
    </div>
@else
<div class="row g-4 mb-4">
    <!-- KPI Cards -->
    <div class="col-xl-3 col-md-6">
        <div class="card-modern kpi-card bg-gradient-indigo">
            <div class="icon-box">
                <i class="fas fa-file-invoice fa-lg"></i>
            </div>
            <h6 class="text-white-50 text-uppercase mb-2 fw-semibold">My Quotes</h6>
            <h2 class="mb-0 fw-bold text-white kpi-value" style="color: #ffffff !important;">{{ $stats['quotes_count'] }}</h2>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6">
        <div class="card-modern kpi-card bg-gradient-emerald">
            <div class="icon-box">
                <i class="fas fa-file-invoice-dollar fa-lg"></i>
            </div>
            <h6 class="text-white-50 text-uppercase mb-2 fw-semibold">My Invoices</h6>
            <h2 class="mb-0 fw-bold text-white kpi-value" style="color: #ffffff !important;">{{ $stats['invoices_count'] }}</h2>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="card-modern kpi-card bg-gradient-amber">
            <div class="icon-box">
                <i class="fas fa-tasks fa-lg"></i>
            </div>
            <h6 class="text-white-50 text-uppercase mb-2 fw-semibold">My Job Orders</h6>
            <h2 class="mb-0 fw-bold text-white kpi-value" style="color: #ffffff !important;">{{ $stats['job_orders_count'] }}</h2>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="card-modern kpi-card bg-gradient-rose">
            <div class="icon-box">
                <i class="fas fa-tags fa-lg"></i>
            </div>
            <h6 class="text-white-50 text-uppercase mb-2 fw-semibold">Total Customer Discount</h6>
            <h2 class="mb-0 fw-bold text-white kpi-value" style="color: #ffffff !important;">{{ format_currency($stats['total_discount']) }}</h2>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <x-card title="Recent Quotes" :padding="false">
            <x-slot name="headerActions">
                <a href="{{ route('quotes.index') }}" class="btn btn-sm btn-link text-decoration-none fw-medium">{{ __('View All') }}</a>
            </x-slot>

            <x-table>
                <x-slot name="thead">
                    <th>Quote #</th>
                    <th>Customer</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th class="text-end">Action</th>
                </x-slot>

                @foreach($recentQuotes as $quote)
                <tr>
                    <td class="fw-medium text-dark">{{ $quote->quote_number }}</td>
                    <td>
                        <div class="d-flex align-items-center">
                            
                            {{ $quote->customer->name }}
                        </div>
                    </td>
                    <td class="fw-semibold text-dark">{{ format_currency($quote->grand_total) }}</td>
                    <td>
                        <span class="badge-soft {{ $quote->status == 'Accepted' ? 'badge-soft-success' : 'badge-soft-warning' }}">
                            {{ $quote->status }}
                        </span>
                    </td>
                    <td class="text-end">
                        <a href="{{ route('quotes.show', $quote->id) }}" class="btn btn-sm btn-light rounded-circle shadow-none">
                            <i class="fas fa-eye text-muted"></i>
                        </a>
                    </td>
                </tr>
                @endforeach
            </x-table>
        </x-card>
    </div>

    <div class="col-lg-6">
        <x-card title="Recent Job Orders" :padding="false">
            <x-slot name="headerActions">
                <a href="{{ route('job-orders.index') }}" class="btn btn-sm btn-link text-decoration-none fw-medium">{{ __('View All') }}</a>
            </x-slot>

            <x-table>
                <x-slot name="thead">
                    <th>Order #</th>
                    <th>Customer</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th class="text-end">Action</th>
                </x-slot>

                @foreach($recentJobOrders as $jobOrder)
                <tr>
                    <td class="fw-medium text-dark">{{ $jobOrder->order_number }}</td>
                    <td>
                        <div class="d-flex align-items-center">
                            
                            {{ $jobOrder->customer->name }}
                        </div>
                    </td>
                    <td>{{ $jobOrder->order_date ?? 'N/A' }}</td>
                    <td>
                        <span class="badge-soft {{ $jobOrder->status == 'completed' ? 'badge-soft-success' : 'badge-soft-warning' }}">
                            {{ ucfirst($jobOrder->status) }}
                        </span>
                    </td>
                    <td class="text-end">
                        <a href="{{ route('job-orders.show', $jobOrder->id) }}" class="btn btn-sm btn-light rounded-circle shadow-none">
                            <i class="fas fa-eye text-muted"></i>
                        </a>
                    </td>
                </tr>
                @endforeach
            </x-table>
        </x-card>
    </div>
</div>

<div class="row g-4 mt-4">
    <div class="col-lg-12">
        <x-card title="Quick Actions">
            <div class="d-grid gap-3 d-md-flex">
                <a href="{{ route('quotes.create') }}" class="btn btn-primary-modern text-start d-flex align-items-center">
                    <i class="fas fa-file-invoice me-3"></i> 
                    <div>
                        <span class="d-block fw-bold">Create New Quote</span>
                        <small class="text-white-50 fw-normal">Generate a professional quote</small>
                    </div>
                </a>
                
                <a href="{{ route('invoices.create') }}" class="btn btn-outline-primary border-2 text-start d-flex align-items-center py-3 rounded-3 group">
                    <i class="fas fa-file-invoice-dollar me-3 fa-lg opacity-75"></i>
                    <div>
                        <span class="d-block fw-bold text-dark">Create New Invoice</span>
                        <small class="text-muted fw-normal">Bill your customers easily</small>
                    </div>
                </a>

                <a href="{{ route('job-orders.create') }}" class="btn btn-outline-success border-2 text-start d-flex align-items-center py-3 rounded-3">
                    <i class="fas fa-tasks me-3 fa-lg opacity-75"></i>
                    <div>
                        <span class="d-block fw-bold text-dark">Create Job Order</span>
                        <small class="text-muted fw-normal">Create a new job order</small>
                    </div>
                </a>
            </div>
        </x-card>
    </div>
</div>
@endif
@endsection
