@php
    $isAr = app()->getLocale() === 'ar';
    $dir = $isAr ? 'rtl' : 'ltr';

    $shop = $booking->shop;
    $setting = $shop?->setting ?: \App\Models\Setting::withoutGlobalScopes()->where('shop_id', $shop?->id)->first();
    $trip = $booking->trip;

    // Brand Name
    $brandName = shop_brand_name($shop, $setting);
    if (empty($brandName) || $brandName === 'CRE Quotation') {
        $brandName = $shop->name ?? 'Umrah & Travel Agency';
    }

    // Company registration details
    $companyCr = $shop->cr_number ?? $setting->company_cr_no ?? null;
    $companyLicense = $shop->license_number ?? $setting->company_license_no ?? null;
    $companyTagline = $shop->tagline ?? $setting->company_tagline ?? null;
    $companyVat = $setting->company_vat_no ?? $shop->vat_number ?? null;
    $companyPhone = $setting->company_phone ?? $shop->phone ?? null;
    $companyEmail = $setting->company_email ?? $shop->email ?? null;
    $companyAddress = $setting->company_address ?? $shop->address ?? 'Kingdom of Saudi Arabia';
    $companyCity = $setting->company_city ?? '';

    // Logo resolution
    $logoPath = shop_logo_path($shop, $setting);
    if (!($logoPath && file_exists($logoPath))) {
        $logoPath = platform_logo_path();
    }

    // Group seats resolution
    $groupBookings = isset($groupBookings) && $groupBookings->isNotEmpty()
        ? $groupBookings
        : \App\Models\TravelBooking::where('booking_reference', $booking->booking_reference)
            ->where('travel_trip_id', $booking->travel_trip_id)
            ->where('booking_status', 'confirmed')
            ->orderBy('seat_number')
            ->get();

    $seatNumbers = $groupBookings->pluck('seat_number')->all();
    if (empty($seatNumbers)) {
        $seatNumbers = [$booking->seat_number];
    }
    $seatsCount = count($seatNumbers);
    $seatNumbersText = '#' . implode(', #', $seatNumbers);

    $totalTravelFare = (float) $groupBookings->sum('travel_fare');
    $totalHotelExpense = (float) $groupBookings->sum('hotel_expense');
    $totalExtraCharges = (float) $groupBookings->sum('extra_charges');
    $totalDiscount = (float) $groupBookings->sum('discount');
    $totalTaxAmount = (float) $groupBookings->sum('tax_amount');
    $totalVoucherAmount = (float) $groupBookings->sum('total_amount');
    $totalPaidAmount = (float) $groupBookings->sum('paid_amount');
    $totalBalanceDue = (float) $groupBookings->sum('balance_due');

    $tripConditions = $trip?->description ?: \App\Models\TravelTrip::defaultConditions();
    $conditionBlocks = \App\Models\TravelTrip::parseConditionsBlocks($tripConditions);
    $rtlBlocks = array_values(array_filter($conditionBlocks, fn($b) => $b['type'] === 'rtl'));
    $ltrBlocks = array_values(array_filter($conditionBlocks, fn($b) => $b['type'] === 'ltr'));
    $lastArCond = !empty($rtlBlocks) ? end($rtlBlocks[0]['lines']) : '١- المكتب غير مسؤول عن الأغراض التي تُنسى في الحافلة.';
    $lastEnCond = !empty($ltrBlocks) ? end($ltrBlocks[0]['lines']) : '1. The office is not responsible for items left behind on the bus.';
@endphp
<!DOCTYPE html>
<html dir="{{ $dir }}" lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('Ticket Voucher') }} - {{ $booking->booking_reference }}</title>
    <style>
        body {
            font-family: 'amiri', 'dejavusans', sans-serif;
            font-size: 7.8pt;
            color: #0f172a;
            direction: {{ $dir }};
            text-align: {{ $isAr ? 'right' : 'left' }};
            line-height: 1.1;
            padding: 0;
            margin: 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        td, th {
            vertical-align: middle;
            padding: 1px 2px;
        }

        /* Outer Box: Top of A4 page */
        .ticket-box {
            border: 1.2px solid #008cc0;
            padding: 2.5px 5px;
            background-color: #ffffff;
            box-sizing: border-box;
            page-break-inside: avoid;
        }

        /* Header */
        .header-table td {
            vertical-align: middle;
        }
        .agency-title {
            font-size: 10pt;
            font-weight: bold;
            color: #0f172a;
            margin: 0;
            line-height: 1.1;
        }
        .agency-meta {
            font-size: 6.8pt;
            color: #334155;
            line-height: 1.15;
        }
        .pnr-box {
            text-align: {{ $isAr ? 'left' : 'right' }};
        }
        .pnr-badge {
            display: inline-block;
            background-color: #008cc0;
            color: #ffffff;
            font-weight: bold;
            font-size: 8.8pt;
            padding: 1px 5px;
            border-radius: 3px;
            letter-spacing: 0.5px;
            font-family: monospace;
        }

        /* Route Banner */
        .route-table {
            margin-top: 1.2px;
            background-color: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 2px;
        }
        .route-table td {
            padding: 1.2px 3px;
        }
        .city-label {
            font-size: 6.5pt;
            color: #0369a1;
            font-weight: bold;
            text-transform: uppercase;
        }
        .city-title {
            font-size: 10pt;
            font-weight: bold;
            color: #0c4a6e;
            line-height: 1.1;
        }

        /* Passenger & Accommodation Box */
        .info-grid-table {
            margin-top: 1.2px;
            border: 1px solid #cbd5e1;
            background-color: #ffffff;
        }
        .info-grid-table td {
            padding: 1.2px 3px;
            border: 1px solid #e2e8f0;
        }
        .field-lbl {
            font-size: 6.5pt;
            color: #64748b;
            font-weight: bold;
            text-transform: uppercase;
        }
        .field-val {
            font-size: 8.8pt;
            font-weight: bold;
            color: #0f172a;
        }
        .seat-badge {
            display: inline-block;
            background-color: #008cc0;
            color: #ffffff;
            font-size: 9.5pt;
            font-weight: bold;
            padding: 1px 5px;
            border-radius: 3px;
            font-family: monospace;
            letter-spacing: 0.5px;
        }

        /* Financial Summary Box */
        .fare-box-table {
            margin-top: 1.2px;
            border: 1.2px solid #008cc0;
            background-color: #f8fafc;
        }
        .fare-box-table td {
            padding: 1.2px 3px;
            text-align: center;
            border: 1px solid #cbd5e1;
        }
        .fare-box-label {
            font-size: 6.5pt;
            text-transform: uppercase;
            font-weight: bold;
            color: #475569;
        }
        .fare-box-val {
            font-size: 9.5pt;
            font-weight: bold;
            font-family: monospace;
            margin-top: 0.5px;
        }

        /* Status Badges */
        .badge-paid {
            display: inline-block;
            background-color: #dcfce7;
            color: #15803d;
            font-size: 9.5pt;
            font-weight: bold;
            padding: 2px 8px;
            border-radius: 3px;
            white-space: nowrap;
        }
        .badge-partial {
            display: inline-block;
            background-color: #fef3c7;
            color: #b45309;
            font-size: 9.5pt;
            font-weight: bold;
            padding: 2px 8px;
            border-radius: 3px;
            white-space: nowrap;
        }
        .badge-unpaid {
            display: inline-block;
            background-color: #fee2e2;
            color: #b91c1c;
            font-size: 9.5pt;
            font-weight: bold;
            padding: 2px 8px;
            border-radius: 3px;
            white-space: nowrap;
        }

        /* Separate Bar 1: Travel Guidelines Table */
        .guideline-table {
            margin-top: 1.2px;
            background-color: #f0f9ff;
            border: 1px solid #bae6fd;
            border-left: 2.5px solid #0284c7;
            border-radius: 2px;
        }

        /* Separate Bar 2: Terms & Conditions Table */
        .terms-table {
            margin-top: 1px;
            background-color: #fffbeb;
            border: 1px solid #fde68a;
            border-left: 2.5px solid #d97706;
            border-radius: 2px;
        }

        /* Footer */
        .footer-note {
            text-align: center;
            font-size: 6.2pt;
            color: #94a3b8;
            margin-top: 0.5px;
        }
    </style>
</head>
<body>

<div class="ticket-box">
    <!-- Top Header: Logo + Agency Details + PNR -->
    <table class="header-table">
        <tr>
            <td style="width: 58%; vertical-align: middle;">
                <table style="width: 100%;">
                    <tr>
                        @if($logoPath && file_exists($logoPath))
                            <td style="width: 50px; vertical-align: middle; padding: 0; text-align: center;">
                                <img src="{{ $logoPath }}" style="max-height: 35px; max-width: 48px; object-fit: contain;" alt="Logo" />
                            </td>
                        @endif
                        <td style="vertical-align: middle; padding-{{ $isAr ? 'right' : 'left' }}: 5px;">
                            <div class="agency-title">{{ $brandName }}</div>
                            @if($companyTagline)
                                <div style="font-size: 7.2pt; color: #0284c7; font-style: italic; margin-top: -1px; margin-bottom: 1px;">{{ tdb($companyTagline) }}</div>
                            @endif
                            <div class="agency-meta">
                                {{ tdb($companyAddress) }}@if($companyCity) - {{ tdb($companyCity) }}@endif
                                @if($companyPhone) &bull; {{ __('Tel') }}: <span dir="ltr">{{ $companyPhone }}</span>@endif
                                @if($companyCr || $companyLicense || $companyVat)
                                    <br>
                                    @if($companyCr) <strong>{{ __('CR') }}:</strong> <span dir="ltr">{{ $companyCr }}</span> @endif
                                    @if($companyLicense) &bull; <strong>{{ __('License') }}:</strong> <span dir="ltr">{{ $companyLicense }}</span> @endif
                                    @if($companyVat) &bull; <strong>{{ __('VAT') }}:</strong> <span dir="ltr">{{ $companyVat }}</span> @endif
                                @endif
                            </div>
                        </td>
                    </tr>
                </table>
            </td>
            <td style="width: 42%; vertical-align: middle; text-align: {{ $isAr ? 'left' : 'right' }};">
                <div style="font-size: 7.5pt; font-weight: bold; color: #008cc0; text-transform: uppercase; white-space: nowrap;">
                    {{ __('PASSENGER TICKET & BOARDING PASS') }}
                </div>
                <div style="font-size: 7pt; color: #64748b; margin-top: 1px;">
                    {{ __('Booking Reference / رقم الحجز') }}
                </div>
                <div class="pnr-badge" dir="ltr">
                    {{ $booking->booking_reference }}
                </div>
                <div style="font-size: 7.2pt; color: #64748b; margin-top: 1px;">
                    {{ __('Date') }}: <span dir="ltr">{{ $booking->created_at->format('D, d M Y, h:i A') }}</span>
                    &bull; <strong>{{ __('Agent') }}:</strong> {{ tdb($booking->effective_salesman) }}@if($booking->effective_salesman_phone) (<span dir="ltr">{{ $booking->effective_salesman_phone }}</span>)@endif
                </div>
            </td>
        </tr>
    </table>

    <!-- Journey Banner: Origin -> Destination -->
    <table class="route-table">
        <tr>
            <td style="width: 42%;">
                <div class="city-label">{{ __('Origin / نقطة الانطلاق') }}</div>
                <div class="city-title">{{ $trip ? tdb($trip->departure_city) : __('Departure City') }}</div>
                @if($trip && $trip->departure_date)
                    <div style="font-size: 8.8pt; color: #000000; font-weight: bold; white-space: nowrap; margin-top: 1.5px;">
                        <strong>{{ __('Dep:') }}</strong> {{ \App\Models\TravelTrip::formatWithDay($trip->departure_date, true, true) }}
                    </div>
                @endif
                @if($booking->effective_pickup_location)
                    <div style="font-size: 7.2pt; color: #475569; white-space: nowrap; margin-top: 0.5px;">
                        <strong>{{ __('Boarding') }}:</strong> {{ $booking->effective_pickup_location }}
                    </div>
                @endif
            </td>
            <td style="width: 18%; text-align: center; vertical-align: middle;">
                @if($booking->isOneWay())
                    <div style="font-size: 11.5pt; font-weight: bold; color: #000000;">{!! $isAr ? '&larr;' : '&rarr;' !!}</div>
                    <div style="font-size: 9pt; font-weight: bold; color: #000000; background-color: #ffffff; border: 1px solid #cbd5e1; padding: 2px 6px; border-radius: 3px; white-space: nowrap;">
                        {{ __('ONE WAY / ذهاب') }}
                    </div>
                @else
                    <div style="font-size: 11.5pt; font-weight: bold; color: #000000;">&#8644;</div>
                    <div style="font-size: 9pt; font-weight: bold; color: #000000; background-color: #ffffff; border: 1px solid #cbd5e1; padding: 2px 6px; border-radius: 3px; white-space: nowrap;">
                        {{ __('ROUND / عودة') }} ({{ $booking->effective_duration_days }}D)
                    </div>
                @endif
            </td>
            <td style="width: 40%; text-align: {{ $isAr ? 'left' : 'right' }};">
                <div class="city-label">{{ __('Destination / الوجهة') }}</div>
                <div class="city-title">{{ $trip ? tdb($trip->destination_city) : __('Destination') }}</div>
                @if($booking->effective_return_date && !$booking->isOneWay())
                    <div style="font-size: 8.8pt; color: #047857; font-weight: bold; white-space: nowrap; margin-top: 1.5px;">
                        <strong>{{ __('Ret:') }}</strong> {{ \App\Models\TravelTrip::formatWithDay($booking->effective_return_date, false, true) }}
                    </div>
                @endif
                @if($booking->dropoff_location)
                    <div style="font-size: 7.2pt; color: #b91c1c; white-space: nowrap; margin-top: 0.5px;">
                        <strong>{{ __('Drop-off') }}:</strong> {{ $booking->dropoff_location }}
                    </div>
                @elseif($trip && $trip->bus_name)
                    <div style="font-size: 7.2pt; color: #475569; white-space: nowrap; margin-top: 0.5px;">
                        <strong>{{ __('Coach') }}:</strong> {{ tdb($trip->bus_name) }}
                    </div>
                @endif
            </td>
        </tr>
    </table>

    <!-- Passenger & Seat Grid -->
    <table class="info-grid-table">
        <tr>
            <td style="width: 42%;">
                <div class="field-lbl">{{ $seatsCount > 1 ? __('Lead Booker / المسافر الرئيسي') : __('Passenger Name / اسم الراكب') }}</div>
                <div class="field-val" style="white-space: nowrap;">{{ tdb($booking->passenger_name) }}</div>
                <div style="font-size: 7.5pt; color: #475569; white-space: nowrap; margin-top: 1px;">
                    <strong>{{ __('Phone') }}:</strong> <span dir="ltr">{{ $booking->passenger_phone }}</span> &bull; {{ $booking->passenger_gender === 'female' ? __('Female') : __('Male') }}
                </div>
            </td>
            <td style="width: 32%;">
                <div class="field-lbl">{{ __('ID / Iqama / Passport') }}</div>
                <div class="field-val" style="font-family: monospace; font-size: 9pt;">{{ $booking->passenger_id_number ?: '—' }}</div>
                <div style="font-size: 7.2pt; color: #64748b; margin-top: 1px;">
                    <strong>{{ __('Trip Code') }}:</strong> <span dir="ltr">{{ $trip ? $trip->trip_code : '—' }}</span>
                    @if($trip && $trip->departure_date)
                        &bull; <strong style="color: #0369a1;">{{ $trip->departure_date->format('l') }}</strong>
                    @endif
                </div>
            </td>
            <td style="width: 26%; text-align: center; background-color: #f0f9ff; vertical-align: middle;">
                <div class="field-lbl" style="color: #0369a1;">{{ __('Allocated Seat(s) / المقعد') }}</div>
                <div class="seat-badge" dir="ltr" style="margin-top: 2px;">
                    {{ $seatNumbersText }}
                </div>
            </td>
        </tr>

        <!-- Group Passengers inline if multiple seats -->
        @if($seatsCount > 1)
            <tr>
                <td colspan="3" style="background-color: #f8fafc; padding: 2px 4px;">
                    <div style="font-size: 7.2pt; color: #334155;">
                        <strong>{{ __('Seats & Passengers') }}:</strong>
                        @foreach($groupBookings as $gb)
                            <span style="display: inline-block; margin-{{ $isAr ? 'left' : 'right' }}: 6px;">
                                <strong style="color: #008cc0;"><span dir="ltr">#{{ $gb->seat_number }}</span>:</strong> {{ tdb($gb->passenger_name) }}
                                @if($gb->passenger_id_number) <span style="font-size: 6.8pt; color: #64748b;">({{ $gb->passenger_id_number }})</span>@endif
                            </span>
                        @endforeach
                    </div>
                </td>
            </tr>
        @endif

        <!-- Package & Hotel Accommodation -->
        <tr>
            <td colspan="3" style="background-color: #fafafa; padding: 2px 4px;">
                <table style="width: 100%; border-collapse: collapse;">
                    <tr>
                        <td style="width: 68%; vertical-align: middle; padding: 0;">
                            <span class="field-lbl" style="font-size: 7.2pt; color: #0369a1;">{{ __('Package & Accommodation / الفندق والإقامة') }}:</span>
                            @if($booking->package_type === 'with_hotel')
                                <div style="font-size: 8.5pt; font-weight: bold; color: #065f46; margin-top: 1px;">
                                    @if($booking->effective_hotel_name)
                                        <strong>{{ __('Hotel') }}:</strong> {{ tdb($booking->effective_hotel_name) }} &bull;
                                    @endif
                                    <strong style="color: #b45309;">{{ __('Room / الغرفة') }}:</strong> {{ $booking->roomTypeLabel() }}
                                    @if($booking->hotelStaySummary())
                                        &bull; <strong style="color: #0284c7;">{{ __('Stay / الإقامة') }}:</strong> {{ $booking->hotelStaySummary() }}
                                    @elseif($booking->hotel_city)
                                        &bull; <strong style="color: #0284c7;">{{ __('Location / المدينة') }}:</strong> {{ $booking->hotelCityLabel() }}
                                    @endif
                                </div>
                                @if($booking->effective_hotel_address)
                                    <div style="font-size: 7.2pt; color: #475569; margin-top: 0.5px;">
                                        <strong>{{ __('Address') }}:</strong> {{ tdb($booking->effective_hotel_address) }}
                                    </div>
                                @endif
                            @else
                                <div style="font-size: 8.5pt; font-weight: bold; color: #1e40af; margin-top: 1px;">
                                    {{ __('Seat Only (Transportation Only / مقعد فقط بدون فندق)') }}
                                </div>
                            @endif
                        </td>
                        <td style="width: 32%; text-align: {{ $isAr ? 'left' : 'right' }}; vertical-align: middle; padding: 0;">
                            <div style="font-size: 7pt; color: #64748b; text-transform: uppercase;">{{ __('Agent / مسؤول الحجز') }}:</div>
                            <div style="font-size: 8.5pt; font-weight: bold; color: #0f172a;">
                                {{ tdb($booking->effective_salesman) }}
                            </div>
                            @if($booking->effective_salesman_phone)
                                <div style="font-size: 7.5pt; color: #334155; font-weight: bold; margin-top: 1px;">
                                    <span style="color: #64748b; font-weight: normal;">{{ __('Phone') }}:</span>
                                    <span dir="ltr">{{ $booking->effective_salesman_phone }}</span>
                                </div>
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <!-- Financial & Payment Summary -->
    <table class="fare-box-table">
        <tr>
            <td style="width: 27%;">
                <div class="fare-box-label">{{ __('Total Voucher Fare / إجمالي القيمة') }}</div>
                <div class="fare-box-val" style="color: #008cc0;">
                    <span dir="ltr">{{ format_currency($totalVoucherAmount) }}</span>
                </div>
            </td>
            <td style="width: 25%;">
                <div class="fare-box-label" style="font-size: 7.8pt;">{{ __('Status / الحالة') }}</div>
                <div style="margin-top: 2px;">
                    @if($booking->payment_status === 'paid')
                        <span class="badge-paid">{{ __('PAID / مدفوع') }}</span>
                    @elseif($booking->payment_status === 'partial')
                        <span class="badge-partial">{{ __('PARTIAL / دفعة جزئية') }}</span>
                    @else
                        <span class="badge-unpaid">{{ __('UNPAID / غير مدفوع') }}</span>
                    @endif
                </div>
            </td>
            <td style="width: 24%;">
                <div class="fare-box-label">{{ __('Amount Paid / المبلغ المدفوع') }}</div>
                <div class="fare-box-val" style="color: #16a34a;">
                    <span dir="ltr">{{ format_currency($totalPaidAmount) }}</span>
                </div>
            </td>
            <td style="width: 24%; background-color: {{ $totalBalanceDue > 0 ? '#fef2f2' : '#f0fdf4' }};">
                <div class="fare-box-label" style="color: {{ $totalBalanceDue > 0 ? '#b91c1c' : '#15803d' }};">
                    {{ __('Balance Due at Bus / المتبقي') }}
                </div>
                <div class="fare-box-val" style="color: {{ $totalBalanceDue > 0 ? '#dc2626' : '#16a34a' }};">
                    <span dir="ltr">{{ format_currency($totalBalanceDue) }}</span>
                </div>
            </td>
        </tr>
    </table>

    <!-- 1. Travel Guidelines: Left English, Right Arabic -->
    <table class="guideline-table" dir="ltr" style="width: 100%;">
        <tr>
            <td style="width: 50%; padding: 1.2px 3.5px; font-size: 7pt; color: #0c4a6e; text-align: left; direction: ltr; vertical-align: middle;">
                <strong>Travel Guidelines:</strong> Madinah historical Ziyarat tour is optional with separate charges of SAR 10 per passenger.
            </td>
            <td style="width: 50%; padding: 1.2px 3.5px; font-size: 7pt; color: #0c4a6e; text-align: right; direction: rtl; vertical-align: middle;">
                <strong>إرشادات السفر:</strong> رحلة مزارات المدينة المنورة التاريخية اختيارية برسم 10 ريال للراكب.
            </td>
        </tr>
    </table>

    <!-- 2. Terms & Conditions: Left English, Right Arabic -->
    <table class="terms-table" dir="ltr" style="width: 100%;">
        <tr>
            <td style="width: 50%; padding: 1.2px 3.5px; font-size: 7pt; color: #78350f; text-align: left; direction: ltr; vertical-align: middle;">
                <strong>Terms &amp; Conditions:</strong> {{ $lastEnCond }}
            </td>
            <td style="width: 50%; padding: 1.2px 3.5px; font-size: 7pt; color: #78350f; text-align: right; direction: rtl; vertical-align: middle;">
                <strong>الشروط والأحكام:</strong> {{ $lastArCond }}
            </td>
        </tr>
    </table>

    <div class="footer-note" dir="{{ $dir }}">
        {{ __('Thank you for traveling with us. Verified Official Travel Voucher.') }} &bull; <span dir="ltr">{{ now()->format('d M Y, h:i A') }}</span>
    </div>
</div>

</body>
</html>
