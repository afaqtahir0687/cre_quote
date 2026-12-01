@extends('admin.layouts.app')

@section('title', $trip->title . ' - ' . __('Bus Seat Layout'))

@section('content')
<!-- Header & Navigation (Matching Job Orders & Quotes) -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div class="d-flex align-items-center">
        <a href="{{ route('travel.trips.index') }}" class="btn btn-light btn-sm rounded-circle me-3 shadow-sm">
            <i class="fas fa-arrow-left text-muted"></i>
        </a>
        <div>
            <div class="d-flex align-items-center gap-2">
                <h2 class="fw-bold text-dark mb-0">{{ tdb($trip->title) }}</h2>
                <span class="badge-soft badge-soft-primary">{{ $trip->trip_code }}</span>
                @php
                    $bMeta = $trip->effectiveStatusBadge();
                @endphp
                <span class="badge {{ $bMeta['class'] }} px-2 py-1">
                    <i class="{{ $bMeta['icon'] }} me-1"></i> {{ $bMeta['label'] }}
                </span>
            </div>
            <p class="text-muted small mb-0 mt-1">
                <i class="fas fa-route text-primary me-1"></i> {{ tdb($trip->departure_city) }} &rarr; {{ tdb($trip->destination_city) }}
                &bull; <i class="fas fa-bus text-secondary ms-2 me-1"></i> {{ tdb($trip->bus_name) }} ({{ $trip->bus_number ?: __('Reg. Pending') }})
                &bull; <i class="fas fa-calendar-day text-muted ms-2 me-1"></i> {{ $trip->duration_days }} {{ __('Days Trip') }}
            </p>
        </div>
    </div>
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <div class="dropdown">
            <button class="btn btn-outline-primary dropdown-toggle d-flex align-items-center shadow-sm" type="button" data-bs-toggle="dropdown">
                <i class="fas fa-clipboard-list me-2"></i> {{ __('Manifest / بيان الرحلة') }}
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow">
                <li>
                    <a class="dropdown-item py-2" href="{{ route('travel.trips.manifest', ['trip' => $trip->id, 'type' => 'driver']) }}" target="_blank">
                        <i class="fas fa-bus text-success me-2"></i> {{ __('Driver Manifest (نسخة السائق)') }}
                    </a>
                </li>
                <li>
                    <a class="dropdown-item py-2" href="{{ route('travel.trips.manifest', ['trip' => $trip->id, 'type' => 'office']) }}" target="_blank">
                        <i class="fas fa-building text-primary me-2"></i> {{ __('Office Manifest (نسخة المكتب)') }}
                    </a>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <a class="dropdown-item py-2 text-danger" href="{{ route('travel.trips.manifest_pdf', ['trip' => $trip->id, 'type' => 'driver']) }}" target="_blank">
                        <i class="fas fa-file-pdf text-danger me-2"></i> {{ __('Driver PDF (A4)') }}
                    </a>
                </li>
                <li>
                    <a class="dropdown-item py-2 text-danger" href="{{ route('travel.trips.manifest_pdf', ['trip' => $trip->id, 'type' => 'office']) }}" target="_blank">
                        <i class="fas fa-file-pdf text-danger me-2"></i> {{ __('Office PDF (A4)') }}
                    </a>
                </li>
            </ul>
        </div>
        @if(!$isEmployee)
            @if($trip->canBeEdited())
                <a href="{{ route('travel.trips.edit', $trip->id) }}" class="btn btn-outline-info d-flex align-items-center shadow-sm">
                    <i class="fas fa-edit me-2"></i> {{ __('Edit Trip') }}
                </a>
            @else
                <button class="btn btn-outline-secondary d-flex align-items-center shadow-sm disabled" disabled style="cursor: not-allowed; opacity: 0.65;" title="{{ __('Trip departed - editing locked') }}">
                    <i class="fas fa-lock me-2"></i> {{ __('Edit Trip (Locked)') }}
                </button>
            @endif
        @endif
        @if($trip->availableSeatsCount() > 0 && !$trip->isPastTrip())
            <a href="{{ route('travel.bookings.create', ['trip_id' => $trip->id]) }}" class="btn btn-primary-modern d-flex align-items-center shadow-sm text-nowrap">
                <i class="fas fa-plus me-2"></i> {{ __('Book Passenger Seat') }}
            </a>
        @elseif($trip->isPastTrip())
            <button class="btn btn-secondary d-flex align-items-center shadow-sm text-nowrap disabled" disabled style="cursor: not-allowed; opacity: 0.65;">
                <i class="fas fa-history me-2"></i> {{ __('Trip Departed') }}
            </button>
        @endif
    </div>
</div>

@if($trip->isPastTrip())
<div class="alert alert-secondary border-0 shadow-sm rounded-4 p-3 mb-4 d-flex align-items-center gap-3">
    <div class="rounded-circle d-flex align-items-center justify-content-center bg-secondary text-white" style="width: 44px; height: 44px; flex-shrink: 0;">
        <i class="fas fa-lock fa-lg"></i>
    </div>
    <div class="flex-grow-1">
        <h6 class="fw-bold mb-1 text-dark">
            <i class="fas fa-history text-warning me-1"></i> {{ __('Trip Departed / Locked Record (رحلة منتهية / مغلقة للتعديل)') }}
        </h6>
        <p class="text-muted small mb-0">
            {{ __('This trip departed on :date. Modifying trip parameters, editing details, and booking new seats are strictly locked.', ['date' => $trip->departure_date ? $trip->departure_date->format('l, d M Y - h:i A') : 'N/A']) }}
        </p>
    </div>
</div>
@endif

<!-- Trip Summary Bar -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="text-muted small fw-semibold">{{ __('Departure Schedule') }}</span>
                <div class="d-inline-flex p-2 rounded-3 bg-primary-subtle text-primary">
                    <i class="fas fa-clock"></i>
                </div>
            </div>
            <strong class="text-dark fs-6 d-block">{{ $trip->departure_date ? $trip->departure_date->format('l, d M Y — h:i A') : 'N/A' }}</strong>
            <span class="text-muted extra-small mt-auto">{{ __('Return:') }} {{ $trip->return_date ? $trip->return_date->format('l, d M Y') : __('Open') }}</span>
        </div>
    </div>
    <div class="col-sm-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="text-muted small fw-semibold">{{ __('Seat Occupancy') }}</span>
                <div class="d-inline-flex p-2 rounded-3 bg-success-subtle text-success">
                    <i class="fas fa-chair"></i>
                </div>
            </div>
            <div class="d-flex justify-content-between align-items-baseline">
                <h4 class="fw-bold text-dark mb-0" id="showLiveOccupancyCount">{{ $trip->bookedSeatsCount() }} / {{ $trip->total_seats }}</h4>
                <span class="badge {{ $trip->availableSeatsCount() > 0 ? 'badge-soft-success' : 'badge-soft-danger' }}" id="showLiveAvailableBadge">
                    {{ $trip->availableSeatsCount() }} {{ __('Available') }}
                </span>
            </div>
            <div class="progress mt-2" style="height: 6px; border-radius: 4px;">
                <div class="progress-bar bg-success" id="showLiveProgressBar" style="width: {{ round(($trip->bookedSeatsCount() / max(1, $trip->total_seats)) * 100) }}%;"></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="text-muted small fw-semibold">{{ __('Package Fares') }}</span>
                <div class="d-inline-flex p-2 rounded-3 bg-info-subtle text-info">
                    <i class="fas fa-tags"></i>
                </div>
            </div>
            <div class="d-flex justify-content-between small">
                <span class="text-muted">{{ __('Round-Trip:') }}</span>
                <strong class="text-dark">{{ format_currency($trip->price_without_hotel) }}</strong>
            </div>
            <div class="d-flex justify-content-between small text-info mt-1">
                <span>{{ __('One-Way Only:') }}</span>
                <strong>{{ format_currency($trip->one_way_price ?: round($trip->price_without_hotel / 2, 2)) }}</strong>
            </div>
            <div class="d-flex justify-content-between small text-success mt-1">
                <span>{{ __('With Hotel:') }}</span>
                @if($trip->price_with_hotel > 0)
                    <strong>{{ format_currency($trip->price_with_hotel) }}</strong>
                @else
                    <span class="text-muted">{{ __('None (Seat Only)') }}</span>
                @endif
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
            @if(!($canViewAllBookings ?? false))
                @php
                    $mySeatsOnTripCount = isset($visibleBookings) ? $visibleBookings->count() : 0;
                    $myRevenueOnTrip = isset($visibleBookings) ? (float) $visibleBookings->sum('total_amount') : 0;
                @endphp
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-semibold">{{ __('My Booked Seats') }}</span>
                    <div class="d-inline-flex p-2 rounded-3 bg-success-subtle text-success">
                        <i class="fas fa-user-check"></i>
                    </div>
                </div>
                <h4 class="fw-bold text-success mb-0">{{ $mySeatsOnTripCount }} {{ __('Seats') }}</h4>
                <span class="text-muted extra-small mt-auto">{{ __('My Sales:') }} {{ format_currency($myRevenueOnTrip) }}</span>
            @else
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-semibold">{{ __('Revenue Realized') }}</span>
                    <div class="d-inline-flex p-2 rounded-3 bg-warning-subtle text-warning">
                        <i class="fas fa-coins"></i>
                    </div>
                </div>
                <h4 class="fw-bold text-success mb-0">{{ format_currency($trip->totalRevenue()) }}</h4>
                <span class="text-muted extra-small mt-auto">{{ __('Across') }} {{ $trip->bookedSeatsCount() }} {{ __('confirmed bookings') }}</span>
            @endif
        </div>
    </div>
</div>

@if(($canViewAllBookings ?? false) && isset($branchBreakdown) && $branchBreakdown->count() > 0)
<!-- Multi-Branch Fleet Pooling Summary -->
<div class="card border-0 shadow-sm rounded-4 mb-4 bg-white">
    <div class="card-body p-3">
        <div class="d-flex align-items-center justify-content-between mb-2">
            <span class="fw-bold text-dark small">
                <i class="fas fa-network-wired text-primary me-2"></i>{{ __('Multi-Branch Passenger & Revenue Distribution (Fleet Shared Pooling)') }}
            </span>
            <span class="text-muted extra-small">{{ __('Live synchronized bookings across :count branches', ['count' => $branchBreakdown->count()]) }}</span>
        </div>
        <div class="row g-2">
            @foreach($branchBreakdown as $bStat)
                <div class="col-sm-6 col-md-4 col-xl-3">
                    <div class="p-2 px-3 rounded-3 bg-light border d-flex justify-content-between align-items-center">
                        <div>
                            <strong class="text-dark d-block small"><i class="fas fa-store text-primary me-1"></i>{{ $bStat->shop?->name ?? __('Main Branch') }}</strong>
                            <span class="badge bg-primary text-white extra-small">{{ $bStat->total_seats }} {{ __('Seats Booked') }}</span>
                        </div>
                        <div class="text-end font-monospace">
                            <span class="fw-bold text-success d-block small">{{ format_currency($bStat->total_revenue) }}</span>
                            <span class="text-muted extra-small">{{ __('Paid:') }} {{ format_currency($bStat->total_paid) }}</span>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endif

<div class="row g-4 mb-4">
    <!-- Visual Bus Layout Card -->
    <div class="col-xl-5 col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 h-100 bg-white">
            <div class="card-header bg-white border-bottom p-3 d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="fw-bold text-dark mb-0">
                        <i class="fas fa-bus text-primary me-2"></i>{{ __('Interactive 49-Seat Bus Layout') }}
                    </h5>
                    <div class="d-flex align-items-center gap-2 mt-1">
                        <span class="text-muted extra-small">{{ __('Click any available seat to book passenger') }}</span>
                        <span class="badge bg-success bg-opacity-25 text-success border border-success-subtle extra-small d-flex align-items-center gap-1" title="{{ __('Real-time seat status auto updates across all counters & offices without page refresh') }}">
                            <span class="live-dot-pulse"></span>
                            <span>{{ __('Live Sync Active') }}</span>
                        </span>
                    </div>
                </div>
                <!-- Legend -->
                <div class="d-flex gap-2 flex-wrap">
                    <span class="badge bg-success-subtle text-success border border-success-subtle extra-small"><i class="fas fa-chair me-1"></i> {{ __('Available Seat') }}</span>
                    <span class="badge bg-danger text-white extra-small"><i class="fas fa-user me-1"></i> {{ __('Booked') }}</span>
                </div>
            </div>

            <div class="card-body p-3">
                <!-- Bus Frame Graphic Container -->
                <div class="bus-container mx-auto p-3 rounded-4 shadow-sm" style="max-width: 380px; background: #F8FAFC; border: 2px solid #E2E8F0;">
                    
                    <!-- Front Cabin / Driver Section -->
                    <div class="bus-front p-2 mb-3 rounded-3 d-flex justify-content-between align-items-center text-white" style="background: linear-gradient(135deg, #1E293B, #0F172A);">
                        <div class="d-flex align-items-center gap-2">
                            <i class="fas fa-circle-notch fa-spin text-info fs-5"></i>
                            <span class="small fw-bold">{{ __('Driver Cabin') }}</span>
                        </div>
                        <div class="d-flex align-items-center gap-1 extra-small text-warning">
                            <i class="fas fa-door-open"></i>
                            <span>{{ __('Entrance Door') }}</span>
                        </div>
                    </div>

                    <!-- Windshield Line -->
                    <div class="w-100 mb-3" style="height: 4px; background: rgba(59, 130, 246, 0.4); border-radius: 4px;"></div>

                    <!-- Seats Grid -->
                    <div class="bus-seats-body">
                        @php
                            $totalSeats = (int) $trip->total_seats;
                            $standardRows = 11; // 11 rows x 4 = 44 seats
                            $seatCounter = 1;
                        @endphp

                        <!-- Rows 1 to 11 (2x2 with central aisle) -->
                        @for($r = 1; $r <= $standardRows && $seatCounter <= $totalSeats - 5; $r++)
                            <div class="bus-row d-flex align-items-center justify-content-between mb-2">
                                <!-- Left Pair (A & B) -->
                                <div class="d-flex gap-2">
                                    @for($pos = 0; $pos < 2; $pos++)
                                        @php
                                            $sNum = $seatCounter++;
                                            $isBooked = in_array($sNum, $bookedSeats, true);
                                            $b = $bookingsBySeat->get($sNum);
                                            $canInspectSeat = $b && (($canViewAllBookings ?? false) || in_array($b->id, $myBookingIds ?? []));
                                        @endphp
                                        <div class="seat-wrapper position-relative" id="showSeatWrapper_{{ $sNum }}">
                                            @if($isBooked && $canInspectSeat)
                                                <a href="{{ route('travel.bookings.show', $b->id) }}" 
                                                   class="btn-seat seat-booked text-decoration-none"
                                                   data-bs-toggle="tooltip" 
                                                   data-bs-html="true"
                                                   title="<strong>{{ __('Seat') }} #{{ $sNum }}</strong><br>{{ $b->passenger_name }}<br>{{ $b->passenger_phone }}<br><span class='badge bg-warning'>{{ $b->package_type === 'with_hotel' ? __('With Hotel') : __('No Hotel') }}</span>">
                                                    <span class="seat-num">{{ $sNum }}</span>
                                                    <i class="fas fa-user seat-icon"></i>
                                                </a>
                                            @elseif($isBooked)
                                                <div class="btn-seat seat-booked text-decoration-none"
                                                     style="cursor: not-allowed;"
                                                     data-bs-toggle="tooltip" 
                                                     title="{{ __('Seat #') }}{{ $sNum }} - {{ __('Reserved / Occupied') }}">
                                                    <span class="seat-num">{{ $sNum }}</span>
                                                    <i class="fas fa-lock seat-icon"></i>
                                                </div>
                                            @elseif($trip->isPastTrip())
                                                <div class="btn-seat seat-economy text-decoration-none disabled" 
                                                     style="opacity: 0.5; cursor: not-allowed;" 
                                                     data-bs-toggle="tooltip"
                                                     title="{{ __('Seat #') }}{{ $sNum }} - {{ __('Trip Departed / Booking Closed') }}">
                                                    <span class="seat-num">{{ $sNum }}</span>
                                                    <i class="fas fa-lock seat-icon"></i>
                                                </div>
                                            @else
                                                <a href="{{ route('travel.bookings.create', ['trip_id' => $trip->id, 'seat' => $sNum]) }}" 
                                                   class="btn-seat seat-economy text-decoration-none"
                                                   data-bs-toggle="tooltip"
                                                   title="{{ __('Seat #') }}{{ $sNum }} - {{ __('Available (Click to Book)') }}">
                                                    <span class="seat-num">{{ $sNum }}</span>
                                                    <i class="fas fa-chair seat-icon"></i>
                                                </a>
                                            @endif
                                        </div>
                                    @endfor
                                </div>

                                <!-- Central Aisle Indicator -->
                                <div class="bus-aisle text-muted extra-small opacity-50 px-2" style="font-size: 0.65rem;">
                                    {{ $r }}
                                </div>

                                <!-- Right Pair (C & D) -->
                                <div class="d-flex gap-2">
                                    @for($pos = 0; $pos < 2; $pos++)
                                        @php
                                            $sNum = $seatCounter++;
                                            $isBooked = in_array($sNum, $bookedSeats, true);
                                            $b = $bookingsBySeat->get($sNum);
                                            $canInspectSeat = $b && (($canViewAllBookings ?? false) || in_array($b->id, $myBookingIds ?? []));
                                        @endphp
                                        <div class="seat-wrapper position-relative" id="showSeatWrapper_{{ $sNum }}">
                                            @if($isBooked && $canInspectSeat)
                                                <a href="{{ route('travel.bookings.show', $b->id) }}" 
                                                   class="btn-seat seat-booked text-decoration-none"
                                                   data-bs-toggle="tooltip" 
                                                   data-bs-html="true"
                                                   title="<strong>{{ __('Seat') }} #{{ $sNum }}</strong><br>{{ $b->passenger_name }}<br>{{ $b->passenger_phone }}<br><span class='badge bg-warning'>{{ $b->package_type === 'with_hotel' ? __('With Hotel') : __('No Hotel') }}</span>">
                                                    <span class="seat-num">{{ $sNum }}</span>
                                                    <i class="fas fa-user seat-icon"></i>
                                                </a>
                                            @elseif($isBooked)
                                                <div class="btn-seat seat-booked text-decoration-none"
                                                     style="cursor: not-allowed;"
                                                     data-bs-toggle="tooltip" 
                                                     title="{{ __('Seat #') }}{{ $sNum }} - {{ __('Reserved / Occupied') }}">
                                                    <span class="seat-num">{{ $sNum }}</span>
                                                    <i class="fas fa-lock seat-icon"></i>
                                                </div>
                                            @elseif($trip->isPastTrip())
                                                <div class="btn-seat seat-economy text-decoration-none disabled" 
                                                     style="opacity: 0.5; cursor: not-allowed;" 
                                                     data-bs-toggle="tooltip"
                                                     title="{{ __('Seat #') }}{{ $sNum }} - {{ __('Trip Departed / Booking Closed') }}">
                                                    <span class="seat-num">{{ $sNum }}</span>
                                                    <i class="fas fa-lock seat-icon"></i>
                                                </div>
                                            @else
                                                <a href="{{ route('travel.bookings.create', ['trip_id' => $trip->id, 'seat' => $sNum]) }}" 
                                                   class="btn-seat seat-economy text-decoration-none"
                                                   data-bs-toggle="tooltip"
                                                   title="{{ __('Seat #') }}{{ $sNum }} - {{ __('Available (Click to Book)') }}">
                                                    <span class="seat-num">{{ $sNum }}</span>
                                                    <i class="fas fa-chair seat-icon"></i>
                                                </a>
                                            @endif
                                        </div>
                                    @endfor
                                </div>
                            </div>
                        @endfor

                        <!-- Back Row (5 seats continuous across the back bench) -->
                        <div class="bus-back-row mt-3 pt-2 border-top">
                            <div class="text-center extra-small text-muted mb-1" style="font-size: 0.7rem;">{{ __('Back Bench Row') }}</div>
                            <div class="d-flex justify-content-between gap-1">
                                @while($seatCounter <= $totalSeats)
                                    @php
                                        $sNum = $seatCounter++;
                                        $isBooked = in_array($sNum, $bookedSeats, true);
                                        $b = $bookingsBySeat->get($sNum);
                                        $canInspectSeat = $b && (($canViewAllBookings ?? false) || in_array($b->id, $myBookingIds ?? []));
                                    @endphp
                                    <div class="seat-wrapper flex-grow-1 text-center" id="showSeatWrapper_{{ $sNum }}">
                                        @if($isBooked && $canInspectSeat)
                                            <a href="{{ route('travel.bookings.show', $b->id) }}" 
                                               class="btn-seat seat-booked text-decoration-none w-100"
                                               data-bs-toggle="tooltip" 
                                               data-bs-html="true"
                                               title="<strong>{{ __('Seat') }} #{{ $sNum }}</strong><br>{{ $b->passenger_name }}<br><span class='badge bg-warning'>{{ $b->package_type === 'with_hotel' ? __('With Hotel') : __('No Hotel') }}</span>">
                                                <span class="seat-num">{{ $sNum }}</span>
                                                <i class="fas fa-user seat-icon"></i>
                                            </a>
                                        @elseif($isBooked)
                                            <div class="btn-seat seat-booked text-decoration-none w-100"
                                                 style="cursor: not-allowed;"
                                                 data-bs-toggle="tooltip"
                                                 title="{{ __('Seat #') }}{{ $sNum }} - {{ __('Reserved / Occupied') }}">
                                                <span class="seat-num">{{ $sNum }}</span>
                                                <i class="fas fa-lock seat-icon"></i>
                                            </div>
                                        @elseif($trip->isPastTrip())
                                            <div class="btn-seat seat-economy text-decoration-none w-100 disabled" 
                                                 style="opacity: 0.5; cursor: not-allowed;" 
                                                 data-bs-toggle="tooltip"
                                                 title="{{ __('Seat #') }}{{ $sNum }} - {{ __('Trip Departed / Booking Closed') }}">
                                                <span class="seat-num">{{ $sNum }}</span>
                                                <i class="fas fa-lock seat-icon"></i>
                                            </div>
                                        @else
                                            <a href="{{ route('travel.bookings.create', ['trip_id' => $trip->id, 'seat' => $sNum]) }}" 
                                               class="btn-seat seat-economy text-decoration-none w-100"
                                               data-bs-toggle="tooltip"
                                               title="{{ __('Seat #') }}{{ $sNum }} - {{ __('Available (Click to Book)') }}">
                                                <span class="seat-num">{{ $sNum }}</span>
                                                <i class="fas fa-chair seat-icon"></i>
                                            </a>
                                        @endif
                                    </div>
                                @endwhile
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Right: Passenger Manifest Table & Action Roster -->
    <div class="col-xl-7 col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 h-100 bg-white">
            <div class="card-header bg-white border-bottom p-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h5 class="fw-bold text-dark mb-0">
                        <i class="fas fa-clipboard-list text-success me-2"></i>{{ ($canViewAllBookings ?? false) ? __('Confirmed Passenger Manifest') : __('My Booked Passengers on This Bus') }}
                    </h5>
                    <span class="text-muted extra-small">
                        @if($canViewAllBookings ?? false)
                            {{ $trip->bookedSeatsCount() }} {{ __('passengers registered on this bus') }}
                        @else
                            {{ isset($visibleBookings) ? $visibleBookings->count() : 0 }} {{ __('passengers booked by me') }}
                        @endif
                    </span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <div class="btn-group btn-group-sm">
                        <a href="{{ route('travel.trips.manifest', ['trip' => $trip->id, 'type' => 'driver']) }}" target="_blank" class="btn btn-outline-success">
                            <i class="fas fa-bus me-1"></i> {{ __('Driver Copy') }}
                        </a>
                        <a href="{{ route('travel.trips.manifest', ['trip' => $trip->id, 'type' => 'office']) }}" target="_blank" class="btn btn-outline-primary">
                            <i class="fas fa-building me-1"></i> {{ __('Office Copy') }}
                        </a>
                        <a href="{{ route('travel.trips.manifest_pdf', ['trip' => $trip->id, 'type' => 'driver']) }}" target="_blank" class="btn btn-outline-danger">
                            <i class="fas fa-file-pdf me-1"></i> PDF
                        </a>
                    </div>
                    @if($trip->availableSeatsCount() > 0)
                        <a href="{{ route('travel.bookings.create', ['trip_id' => $trip->id]) }}" class="btn btn-sm btn-primary-modern">
                            <i class="fas fa-plus-circle me-1"></i> {{ __('Book Passenger') }}
                        </a>
                    @endif
                </div>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr class="small text-muted text-uppercase">
                                <th style="width: 70px;">{{ __('Seat') }}</th>
                                <th>{{ __('Passenger Info') }}</th>
                                <th>{{ __('Package Type') }}</th>
                                <th>{{ __('Fare & Total') }}</th>
                                <th>{{ __('Payment') }}</th>
                                <th class="text-end" style="width: 100px;">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse(($visibleBookings ?? $trip->confirmedBookings)->sortBy('seat_number') as $booking)
                                <tr>
                                    <td>
                                        <div class="p-2 rounded-3 text-center fw-bold bg-primary text-white" style="width: 44px; height: 44px; display: flex; align-items: center; justify-content: center; font-size: 1.1rem;">
                                            #{{ $booking->seat_number }}
                                        </div>
                                        <div class="mt-1 text-center">{!! $booking->seatClassBadge() !!}</div>
                                    </td>
                                    <td>
                                        <a href="{{ route('travel.bookings.show', $booking->id) }}" class="fw-bold text-dark text-decoration-none">
                                            {{ tdb($booking->passenger_name) }}
                                        </a>
                                        <div class="text-muted extra-small">
                                            <i class="fas fa-phone-alt me-1 text-primary"></i>{{ $booking->passenger_phone }}
                                            @if($booking->passenger_id_number)
                                                &bull; <i class="fas fa-id-card ms-1 me-1 text-secondary"></i>{{ $booking->passenger_id_number }}
                                            @endif
                                        </div>
                                        <div class="mt-1 d-flex align-items-center gap-1 flex-wrap">
                                            <span class="badge bg-light text-muted border extra-small">{{ $booking->booking_reference }}</span>
                                            @if($booking->shop)
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle extra-small">
                                                    <i class="fas fa-store me-1"></i>{{ tdb($booking->shop->name) }}
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        @if($booking->package_type === 'with_hotel')
                                            <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                <i class="fas fa-hotel me-1"></i> {{ __('With Hotel') }}
                                            </span>
                                            @if($booking->hotel_name)
                                                <div class="text-muted extra-small mt-1" style="font-size: 0.72rem;">{{ tdb($booking->hotel_name) }} ({{ $booking->room_type ? __(ucwords(str_replace('_', ' ', $booking->room_type))) : '' }})</div>
                                            @endif
                                        @else
                                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">
                                                <i class="fas fa-bus me-1"></i> {{ __('Seat Only') }}
                                            </span>
                                        @endif
                                    </td>
                                    <td>
                                        <strong class="text-dark d-block">{{ format_currency($booking->total_amount) }}</strong>
                                        @if($booking->balance_due > 0)
                                            <span class="text-danger extra-small">{{ __('Due:') }} {{ format_currency($booking->balance_due) }}</span>
                                        @else
                                            <span class="text-success extra-small">{{ __('Paid in Full') }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge {{ $booking->paymentBadgeClass() }}">
                                            {{ __(ucfirst($booking->payment_status)) }}
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <div class="d-flex justify-content-end gap-1">
                                            <a href="{{ route('travel.bookings.voucher', $booking->id) }}" target="_blank" class="btn btn-sm btn-light border p-1 px-2" title="{{ __('Print Ticket / Voucher') }}">
                                                <i class="fas fa-print text-primary"></i>
                                            </a>
                                            <a href="{{ route('travel.bookings.show', $booking->id) }}" class="btn btn-sm btn-light border p-1 px-2" title="{{ __('View Details') }}">
                                                <i class="fas fa-eye text-info"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">
                                        <i class="fas fa-chair fa-3x opacity-25 mb-2 d-block"></i>
                                        {{ __('No seats booked yet for this trip.') }}
                                        <div class="mt-2">
                                            <a href="{{ route('travel.bookings.create', ['trip_id' => $trip->id]) }}" class="btn btn-sm btn-primary-modern">
                                                <i class="fas fa-plus-circle me-1"></i> {{ __('Book First Seat') }}
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* Bus Seat Layout Custom Styles */
.btn-seat {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    width: 48px;
    height: 48px;
    border-radius: 10px;
    font-weight: 700;
    font-size: 0.8rem;
    cursor: pointer;
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: 0 1px 3px rgba(0,0,0,0.08);
}

.seat-available {
    background-color: #E8FBF4;
    border: 1.5px solid #10B981;
    color: #047857;
}

.seat-vip {
    background-color: #FEF3C7;
    border: 1.5px solid #F59E0B;
    color: #92400E;
}
.seat-vip:hover {
    background-color: #F59E0B;
    color: #FFFFFF;
    transform: translateY(-2px);
    box-shadow: 0 4px 10px rgba(245, 158, 11, 0.4);
}

.seat-business {
    background-color: #EFF6FF;
    border: 1.5px solid #3B82F6;
    color: #1D4ED8;
}
.seat-business:hover {
    background-color: #3B82F6;
    color: #FFFFFF;
    transform: translateY(-2px);
    box-shadow: 0 4px 10px rgba(59, 130, 246, 0.4);
}

.seat-economy {
    background-color: #ECFDF5;
    border: 1.5px solid #10B981;
    color: #047857;
}
.seat-economy:hover {
    background-color: #10B981;
    color: #FFFFFF;
    transform: translateY(-2px);
    box-shadow: 0 4px 10px rgba(16, 185, 129, 0.35);
}

.seat-available:hover {
    background-color: #10B981;
    color: #FFFFFF;
    transform: translateY(-2px);
    box-shadow: 0 4px 10px rgba(16, 185, 129, 0.35);
}

.seat-booked {
    background-color: #FEE2E2;
    border: 1.5px solid #EF4444;
    color: #B91C1C;
    cursor: pointer;
}

.seat-booked:hover {
    background-color: #EF4444;
    color: #FFFFFF;
    transform: translateY(-2px);
    box-shadow: 0 4px 10px rgba(239, 68, 68, 0.35);
}

.seat-icon {
    font-size: 0.72rem;
    margin-top: 2px;
}

.live-dot-pulse {
    display: inline-block;
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background-color: #10B981;
    box-shadow: 0 0 0 rgba(16, 185, 129, 0.7);
    animation: livePulseAnim 1.8s infinite;
}

@keyframes livePulseAnim {
    0% {
        transform: scale(0.95);
        box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
    }
    70% {
        transform: scale(1.15);
        box-shadow: 0 0 0 7px rgba(16, 185, 129, 0);
    }
    100% {
        transform: scale(0.95);
        box-shadow: 0 0 0 0 rgba(16, 185, 129, 0);
    }
}
</style>

@push('scripts')
<script>
    let tripShowPollingInterval = null;

    // Initialize Bootstrap tooltips & Start Live Sync
    document.addEventListener("DOMContentLoaded", function () {
        initTooltips();
        startTripShowLiveSync();
    });

    function initTooltips() {
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.forEach(function (tooltipTriggerEl) {
            new bootstrap.Tooltip(tooltipTriggerEl);
        });
    }

    function startTripShowLiveSync() {
        tripShowPollingInterval = setInterval(() => {
            fetch(`{{ url('travel/trips/' . $trip->id . '/seats-json') }}`)
                .then(res => res.json())
                .then(data => {
                    if (!data || !data.seats || !Array.isArray(data.seats)) return;
                    let bookedCount = 0;

                    data.seats.forEach(s => {
                        if (s.is_booked) bookedCount++;
                        const wrap = document.getElementById('showSeatWrapper_' + s.seat_number);
                        if (!wrap) return;

                        const curBtn = wrap.querySelector('.btn-seat');
                        const isNowBooked = !!s.is_booked;
                        const wasBooked = curBtn?.classList.contains('seat-booked');

                        if (isNowBooked && !wasBooked) {
                            // Dispose old tooltip if any
                            if (curBtn) {
                                const oldTip = bootstrap.Tooltip.getInstance(curBtn);
                                if (oldTip) oldTip.dispose();
                            }

                            const sClass = (s.seat_class || 'economy').toUpperCase();
                            const bookingId = s.booking_id;
                            const isFullWidth = wrap.classList.contains('flex-grow-1') ? 'w-100' : '';

                            if (bookingId && s.passenger_name) {
                                const passName = s.passenger_name;
                                const passPhone = s.passenger_phone || '';
                                const bookingUrl = `{{ url('travel/bookings') }}/${bookingId}`;

                                wrap.innerHTML = `
                                    <a href="${bookingUrl}" 
                                       class="btn-seat seat-booked text-decoration-none ${isFullWidth}"
                                       data-bs-toggle="tooltip" 
                                       data-bs-html="true"
                                       title="<strong>{{ __('Seat') }} #${s.seat_number} (${sClass})</strong><br>${passName}<br>${passPhone}">
                                        <span class="seat-num">${s.seat_number}</span>
                                        <i class="fas fa-user seat-icon"></i>
                                    </a>
                                `;
                                const newEl = wrap.querySelector('a');
                                if (newEl) new bootstrap.Tooltip(newEl);
                            } else {
                                wrap.innerHTML = `
                                    <div class="btn-seat seat-booked text-decoration-none ${isFullWidth}"
                                         style="cursor: not-allowed;"
                                         data-bs-toggle="tooltip"
                                         title="{{ __('Seat #') }}${s.seat_number} - {{ __('Reserved / Occupied') }}">
                                        <span class="seat-num">${s.seat_number}</span>
                                        <i class="fas fa-lock seat-icon"></i>
                                    </div>
                                `;
                                const newEl = wrap.querySelector('.btn-seat');
                                if (newEl) new bootstrap.Tooltip(newEl);
                            }
                        } else if (!isNowBooked && wasBooked) {
                            if (curBtn) {
                                const oldTip = bootstrap.Tooltip.getInstance(curBtn);
                                if (oldTip) oldTip.dispose();
                            }
                            // Seat was unbooked / freed
                            const sClass = s.seat_class || 'economy';
                            const classStyle = (sClass === 'vip') ? 'seat-vip' : (sClass === 'business' ? 'seat-business' : 'seat-economy');
                            const classIcon = (sClass === 'vip') ? 'fas fa-crown' : (sClass === 'business' ? 'fas fa-briefcase' : 'fas fa-chair');
                            const createUrl = `{{ route('travel.bookings.create', ['trip_id' => $trip->id]) }}&seat=${s.seat_number}`;

                            wrap.innerHTML = `
                                <a href="${createUrl}" 
                                   class="btn-seat ${classStyle} text-decoration-none ${wrap.classList.contains('flex-grow-1') ? 'w-100' : ''}"
                                   data-bs-toggle="tooltip"
                                   title="{{ __('Seat #') }}${s.seat_number} [${sClass.toUpperCase()}] - {{ __('Available (Click to Book)') }}">
                                    <span class="seat-num">${s.seat_number}</span>
                                    <i class="${classIcon} seat-icon"></i>
                                </a>
                            `;
                            const newA = wrap.querySelector('a');
                            if (newA) new bootstrap.Tooltip(newA);
                        }
                    });

                    // Update occupancy stats and progress bar live
                    const total = {{ (int) $trip->total_seats }};
                    const available = Math.max(0, total - bookedCount);
                    const pct = Math.min(100, Math.round((bookedCount / total) * 100));

                    const occEl = document.getElementById('showLiveOccupancyCount');
                    const availEl = document.getElementById('showLiveAvailableBadge');
                    const progEl = document.getElementById('showLiveProgressBar');

                    if (occEl) occEl.innerText = `${bookedCount} / ${total}`;
                    if (availEl) {
                        availEl.innerText = `${available} {{ __('Available') }}`;
                        availEl.className = `badge ${available > 0 ? 'badge-soft-success' : 'badge-soft-danger'}`;
                    }
                    if (progEl) {
                        progEl.style.width = `${pct}%`;
                    }
                })
                .catch(() => {});
        }, 3000);
    }

    window.addEventListener('beforeunload', function() {
        if (tripShowPollingInterval) clearInterval(tripShowPollingInterval);
    });
</script>
@endpush
@endsection
