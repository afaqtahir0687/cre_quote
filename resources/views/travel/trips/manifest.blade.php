@php
    $manifestType = $manifestType ?? request('type', 'office');
    $isDriver = $manifestType === 'driver';

    $shop = $trip->shop;
    $setting = $shop?->setting;
    $logoPath = shop_logo_path($shop, $setting);
    if (!($logoPath && file_exists($logoPath))) {
        $logoPath = platform_logo_path();
    }
    $logoSrc = null;
    if ($logoPath && file_exists($logoPath)) {
        $mime = @mime_content_type($logoPath) ?: 'image/png';
        $logoSrc = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($logoPath));
    }
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $isDriver ? __('Driver Bus Manifest') : __('Trip Passenger Manifest') }} - {{ $trip->trip_code }}</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background-color: #f1f5f9;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #1e293b;
            font-size: 0.85rem;
        }

        .action-bar {
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            padding: 12px 0;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }

        .manifest-paper {
            background: #ffffff;
            max-width: 1050px;
            margin: 16px auto;
            padding: 16px 20px;
            border-radius: 8px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            border: 1px solid #cbd5e1;
        }

        .driver-box, .meta-box {
            border: 1.5px solid #1e293b;
            padding: 6px 10px;
            background: #f8fafc;
            border-radius: 4px;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .driver-box-title, .meta-box-title {
            font-weight: 800;
            font-size: 0.78rem;
            color: #0f172a;
            border-bottom: 1px solid #cbd5e1;
            padding-bottom: 2px;
            margin-bottom: 3px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .company-name {
            font-size: 1.05rem;
            font-weight: 800;
            color: #0A6FB7;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            margin: 0;
            line-height: 1.1;
        }
        .manifest-title {
            font-size: 0.88rem;
            font-weight: 800;
            color: #0f172a;
            margin: 1px 0;
            text-transform: uppercase;
            line-height: 1.2;
        }
        .route-subtext {
            font-size: 0.78rem;
            font-weight: 700;
            color: #FA7436;
            line-height: 1.2;
        }

        /* Manifest Grid Table */
        .manifest-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            font-size: 0.72rem;
            margin-top: 6px;
        }
        .manifest-table th {
            background-color: #1e293b !important;
            color: #ffffff !important;
            font-weight: 700;
            text-align: center;
            vertical-align: middle;
            padding: 4px 3px;
            border: 1px solid #0f172a;
            font-size: 0.68rem;
            text-transform: uppercase;
            white-space: nowrap;
            overflow: hidden;
        }
        .manifest-table td {
            border: 1px solid #475569;
            padding: 2px 3px;
            vertical-align: middle;
            line-height: 1.15;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .manifest-table tr:nth-child(even) td {
            background-color: #f8fafc;
        }

        .sn-col { width: 3.5%; font-weight: bold; text-align: center; }
        .name-col { width: 14%; font-weight: 700; }
        .nat-col { width: 4%; text-align: center; font-weight: 700; }
        .iqama-col { width: 9.5%; text-align: center; font-family: monospace; }
        .mobile-col { width: 9.5%; text-align: center; }
        .tkt-col { width: 5.5%; text-align: center; font-weight: bold; }
        .day-col { width: 5%; text-align: center; }
        .loc-col { width: 22.5%; text-align: center; }
        .loc-sub-col { width: 7.5%; text-align: center; }
        .unp-col { width: 5.5%; text-align: right; color: #dc2626; font-weight: bold; }
        .sar-col { width: 6%; text-align: right; font-weight: bold; }
        .htl-col { width: 8%; text-align: center; }
        .room-col { width: 7%; text-align: center; font-weight: 700; }

        /* Driver Copy specific column widths */
        .driver-sn-col { width: 4.5%; font-weight: bold; text-align: center; }
        .driver-name-col { width: 19%; font-weight: 700; }
        .driver-nat-col { width: 5%; text-align: center; font-weight: 700; }
        .driver-iqama-col { width: 11.5%; text-align: center; font-family: monospace; }
        .driver-mobile-col { width: 11.5%; text-align: center; }
        .driver-day-col { width: 6%; text-align: center; font-weight: 700; }
        .driver-room-col { width: 6.5%; text-align: center; font-weight: 700; }
        .driver-loc-col { width: 36%; text-align: center; }
        .driver-loc-sub-col { width: 12%; text-align: center; }

        .summary-bar {
            background: #e2e8f0;
            border: 1.5px solid #1e293b;
            padding: 6px 10px;
            margin-top: 6px;
            border-radius: 4px;
        }

        .sign-box {
            border: 1px dashed #94a3b8;
            padding: 6px 8px;
            text-align: center;
            border-radius: 4px;
            height: 55px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        @media print {
            @page {
                size: A4 portrait;
                margin: 5mm 5mm 5mm 5mm;
            }
            .no-print {
                display: none !important;
            }
            body {
                background: #ffffff !important;
                padding: 0 !important;
                font-size: 7pt !important;
                color: #000 !important;
            }
            .manifest-paper {
                box-shadow: none !important;
                border: none !important;
                max-width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .driver-box, .meta-box {
                padding: 3px 6px !important;
                border: 1px solid #000 !important;
                background: #fff !important;
            }
            .driver-box table, .meta-box table {
                font-size: 6.8pt !important;
            }
            .driver-box-title, .meta-box-title {
                font-size: 6.6pt !important;
                padding-bottom: 1px !important;
                margin-bottom: 1.5px !important;
            }
            .company-name {
                font-size: 0.9rem !important;
            }
            .manifest-title {
                font-size: 0.78rem !important;
            }
            .route-subtext {
                font-size: 0.68rem !important;
                white-space: normal !important;
            }
            .manifest-table {
                margin-top: 3px !important;
                font-size: 6.9pt !important;
                border-collapse: collapse !important;
                page-break-inside: avoid !important;
            }
            .manifest-table th {
                padding: 2px 2px !important;
                font-size: 6.2pt !important;
                line-height: 1.1 !important;
                background-color: #1e293b !important;
                color: #ffffff !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .manifest-table th span {
                font-size: 5.6pt !important;
            }
            .manifest-table td {
                padding: 1.8px 2.5px !important;
                height: 3.95mm !important;
                line-height: 1.18 !important;
                font-size: 7pt !important;
                border: 0.5px solid #64748b !important;
                white-space: nowrap !important;
                overflow: hidden !important;
                text-overflow: ellipsis !important;
            }
            .manifest-table td.driver-loc-col,
            .manifest-table td.driver-loc-sub-col {
                font-size: 6.3pt !important;
            }
            .manifest-table td.loc-col,
            .manifest-table td.loc-sub-col {
                font-size: 5.9pt !important;
            }
            .summary-bar {
                padding: 3.5px 7px !important;
                margin-top: 3.5px !important;
                border: 1px solid #000 !important;
                background: #f1f5f9 !important;
                page-break-inside: avoid !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .summary-bar span {
                font-size: 6.9pt !important;
            }
            .summary-bar .fs-6 {
                font-size: 7.5pt !important;
            }
            .sign-box {
                height: 33px !important;
                padding: 3px 5px !important;
                border: 0.5px dashed #64748b !important;
                page-break-inside: avoid !important;
            }
            .sign-box strong, .sign-box span {
                font-size: 5.9pt !important;
            }
            .row.g-3, .row.g-2 {
                --bs-gutter-x: 0.4rem !important;
                --bs-gutter-y: 0.2rem !important;
            }
            .mt-3 {
                margin-top: 3px !important;
            }
            .mb-3, .mb-2 {
                margin-bottom: 2px !important;
            }
            .pt-2 {
                padding-top: 1.5px !important;
            }
        }
    </style>
</head>
<body>

    <!-- Sticky Top Action Bar (No-Print) -->
    <div class="action-bar no-print">
        <div class="container-fluid px-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('travel.trips.show', $trip->id) }}" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-arrow-left me-1"></i> {{ __('Back to Seat Layout') }}
                </a>
                <span class="badge bg-primary fs-6">{{ $trip->trip_code }}</span>
                <span class="fw-bold text-dark">{{ $trip->title }}</span>
            </div>

            <div class="d-flex align-items-center gap-2 flex-wrap">
                <!-- Manifest Version Toggle (Office vs Driver Copy) -->
                <div class="btn-group btn-group-sm">
                    <a href="{{ request()->fullUrlWithQuery(['type' => 'office']) }}" class="btn {{ !$isDriver ? 'btn-primary' : 'btn-outline-primary' }}">
                        <i class="fas fa-building me-1"></i> {{ __('Office Copy (نسخة المكتب)') }}
                    </a>
                    <a href="{{ request()->fullUrlWithQuery(['type' => 'driver']) }}" class="btn {{ $isDriver ? 'btn-primary' : 'btn-outline-primary' }}">
                        <i class="fas fa-bus me-1"></i> {{ __('Driver Copy (نسخة السائق)') }}
                    </a>
                </div>

                <!-- Language Toggle -->
                <div class="btn-group btn-group-sm">
                    <a href="{{ request()->fullUrlWithQuery(['lang' => 'ar']) }}" class="btn {{ app()->getLocale() === 'ar' ? 'btn-primary' : 'btn-outline-primary' }}">
                        العربية
                    </a>
                    <a href="{{ request()->fullUrlWithQuery(['lang' => 'en']) }}" class="btn {{ app()->getLocale() === 'en' ? 'btn-primary' : 'btn-outline-primary' }}">
                        English
                    </a>
                </div>

                <!-- Print Sheet -->
                <button onclick="window.print()" class="btn btn-info btn-sm text-white">
                    <i class="fas fa-print me-1"></i> {{ __('Print Sheet') }}
                </button>

                <!-- Download Official PDF -->
                <a href="{{ route('travel.trips.manifest_pdf', ['trip' => $trip->id, 'type' => $manifestType, 'lang' => app()->getLocale(), 'download' => 1]) }}" class="btn btn-danger btn-sm">
                    <i class="fas fa-file-pdf me-1"></i> {{ $isDriver ? __('Download Driver PDF (A4)') : __('Download Office PDF (A4)') }}
                </a>
            </div>
        </div>
    </div>

    <!-- Printable Paper Sheet -->
    <div class="manifest-paper">
        
        <!-- Header Row (Driver on Left, Heading in Center, Meta on Right) -->
        <div class="row g-2 align-items-stretch mb-2">
            <!-- Left: Driver Info Block -->
            <div class="col-4">
                <div class="driver-box">
                    <div class="driver-box-title">{{ __('DRIVER / طاقم السائقين') }}</div>
                    <table class="w-100" style="font-size: 0.78rem;">
                        <tr>
                            <td class="fw-bold" style="width: 14px;">1</td>
                            <td class="fw-bold text-truncate" style="max-width: 100px;">{{ $trip->driver_1_name ?: 'ADNAN KHAN' }}</td>
                            <td class="text-center fw-bold text-primary" style="width: 36px;">{{ $trip->driver_1_nationality ?: 'PAK' }}</td>
                            <td class="text-end font-monospace">{{ $trip->driver_1_phone ?: '2580796130' }}</td>
                        </tr>
                        <tr>
                            <td class="fw-bold" style="width: 14px;">2</td>
                            <td class="fw-bold text-truncate" style="max-width: 100px;">{{ $trip->driver_2_name ?: 'SHOWKAT' }}</td>
                            <td class="text-center fw-bold text-primary" style="width: 36px;">{{ $trip->driver_2_nationality ?: 'PAK' }}</td>
                            <td class="text-end font-monospace">{{ $trip->driver_2_phone ?: '2620061750' }}</td>
                        </tr>
                    </table>
                </div>
            </div>

            <!-- Center: Agency & Trip Headline (Compact - matched to Driver & Meta boxes height) -->
            <div class="col-4 text-center d-flex flex-column justify-content-center">
                <div class="d-flex align-items-center justify-content-center gap-2 mb-1">
                    @if($logoSrc)
                        <img src="{{ $logoSrc }}" alt="{{ $trip->shop?->name ?? 'Company Logo' }}" style="max-height: 24px; max-width: 60px; object-fit: contain;">
                    @endif
                    <h1 class="company-name" style="font-size: 1.05rem; line-height: 1.1; margin: 0;">{{ $trip->shop?->name ?? 'UMRAH TRAVEL AGENCY' }}</h1>
                </div>
                @php
                    $manifestCr = $shop?->cr_number ?: ($setting?->company_cr_no ?? null);
                    $manifestLicense = $shop?->license_number ?: ($setting?->company_license_no ?? null);
                @endphp
                @if($manifestCr || $manifestLicense)
                    <div class="text-muted font-monospace" style="font-size: 0.65rem; line-height: 1.1; margin-bottom: 2px;">
                        @if($manifestCr)<strong>CR:</strong> {{ $manifestCr }}@endif
                        @if($manifestCr && $manifestLicense) &bull; @endif
                        @if($manifestLicense)<strong>{{ __('License') }}:</strong> {{ $manifestLicense }}@endif
                    </div>
                @endif
                <h2 class="manifest-title" style="font-size: 0.88rem; font-weight: 800; margin: 1px 0; line-height: 1.2;">
                    {{ $isDriver ? __('DRIVER TRIP MANIFEST / بيان ركاب الحافلة') : __('TRIP MANIFEST & BUS STATEMENT') }}
                </h2>
                <div class="route-subtext" style="font-size: 0.78rem; font-weight: 700; line-height: 1.2;">
                    {{ $trip->departure_city }} &rarr; {{ $trip->destination_city }} &bull; {{ $trip->duration_days }} {{ __('Days') }} ({{ $trip->trip_code }})
                </div>
            </div>

            <!-- Right: Date, Bus, Time Meta Box -->
            <div class="col-4">
                <div class="meta-box">
                    <div class="meta-box-title">{{ __('TRIP DETAILS / بيانات الرحلة') }}</div>
                    <table class="w-100" style="font-size: 0.78rem;">
                        <tr>
                            <td class="text-muted fw-bold">{{ __('DATE / التاريخ') }}:</td>
                            <td class="text-end fw-bold">
                                {{ $trip->departure_date ? $trip->departure_date->format('d/m/Y') : travel_now()->format('d/m/Y') }}
                            </td>
                        </tr>
                        <tr>
                            <td class="text-muted fw-bold">{{ __('TIME / الوقت') }}:</td>
                            <td class="text-end fw-bold">
                                {{ $trip->departure_date ? $trip->departure_date->format('h:i:s A') : '07:00:00 PM' }}
                            </td>
                        </tr>
                        <tr>
                            <td class="text-muted fw-bold">{{ __('BUS / الحافلة') }}:</td>
                            <td class="text-end fw-bold text-primary">
                                {{ $trip->bus_number ?: '3285VJA' }} ({{ $trip->bus_name }})
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- Manifest Table -->
        <table class="manifest-table">
            <colgroup>
                @if($isDriver)
                    <col style="width: 4.5%;">
                    <col style="width: 19%;">
                    <col style="width: 5%;">
                    <col style="width: 11.5%;">
                    <col style="width: 11.5%;">
                    <col style="width: 6%;">
                    <col style="width: 6.5%;">
                    <col style="width: 12%;">
                    <col style="width: 12%;">
                    <col style="width: 12%;">
                @else
                    <col style="width: 3.5%;">
                    <col style="width: 14%;">
                    <col style="width: 4%;">
                    <col style="width: 9.5%;">
                    <col style="width: 9.5%;">
                    <col style="width: 5.5%;">
                    <col style="width: 5%;">
                    <col style="width: 7.5%;">
                    <col style="width: 7.5%;">
                    <col style="width: 7.5%;">
                    <col style="width: 5.5%;">
                    <col style="width: 6%;">
                    <col style="width: 8%;">
                    <col style="width: 7%;">
                @endif
            </colgroup>
            <thead>
                @if($isDriver)
                    <!-- Driver Copy Columns (Operational only - No Financials or Hotel) -->
                    <tr>
                        <th class="driver-sn-col">{{ __('Seat #') }}<br><span style="font-size: 0.65rem;">{{ __('المقعد') }}</span></th>
                        <th class="driver-name-col">{{ __('Passenger Name') }}<br><span style="font-size: 0.65rem;">{{ __('اسم الراكب') }}</span></th>
                        <th class="driver-nat-col">{{ __('Nationality') }}<br><span style="font-size: 0.65rem;">{{ __('الجنسية') }}</span></th>
                        <th class="driver-iqama-col">{{ __('Iqama / Passport') }}<br><span style="font-size: 0.65rem;">{{ __('رقم الهوية / الجواز') }}</span></th>
                        <th class="driver-mobile-col">{{ __('Mobile Number') }}<br><span style="font-size: 0.65rem;">{{ __('رقم الجوال') }}</span></th>
                        <th class="driver-day-col">{{ __('Type/Dur') }}<br><span style="font-size: 0.65rem;">{{ __('النوع/المدة') }}</span></th>
                        <th class="driver-room-col">{{ __('Room') }}<br><span style="font-size: 0.65rem;">{{ __('الغرفة') }}</span></th>
                        <th class="driver-loc-col" colspan="3">{{ __('Pickup & Drop-off') }}<br><span style="font-size: 0.65rem;">{{ __('الركوب والنزول') }}</span></th>
                    </tr>
                @else
                    <!-- Office Copy Columns (Full Financials, Ticket, Duration & Hotel) -->
                    <tr>
                        <th class="sn-col">{{ __('Seat #') }}<br><span style="font-size: 0.65rem;">{{ __('المقعد') }}</span></th>
                        <th class="name-col">{{ __('Passenger Name') }}<br><span style="font-size: 0.65rem;">{{ __('اسم الراكب') }}</span></th>
                        <th class="nat-col">{{ __('Nationality') }}<br><span style="font-size: 0.65rem;">{{ __('الجنسية') }}</span></th>
                        <th class="iqama-col">{{ __('Iqama / Passport') }}<br><span style="font-size: 0.65rem;">{{ __('رقم الهوية / الجواز') }}</span></th>
                        <th class="mobile-col">{{ __('Mobile Number') }}<br><span style="font-size: 0.65rem;">{{ __('رقم الجوال') }}</span></th>
                        <th class="tkt-col">{{ __('Ticket #') }}<br><span style="font-size: 0.65rem;">{{ __('رقم التذكرة') }}</span></th>
                        <th class="day-col">{{ __('Type/Dur') }}<br><span style="font-size: 0.65rem;">{{ __('النوع/المدة') }}</span></th>
                        <th class="loc-col" colspan="3">{{ __('Pickup & Drop-off') }}<br><span style="font-size: 0.65rem;">{{ __('الركوب والنزول') }}</span></th>
                        <th class="unp-col">{{ __('Unpaid') }}<br><span style="font-size: 0.65rem;">{{ __('المتبقي') }}</span></th>
                        <th class="sar-col">{{ __('Total (SAR)') }}<br><span style="font-size: 0.65rem;">{{ __('المبلغ (ريال)') }}</span></th>
                        <th class="htl-col">{{ __('Hotel') }}<br><span style="font-size: 0.65rem;">{{ __('الفندق') }}</span></th>
                        <th class="room-col">{{ __('Room') }}<br><span style="font-size: 0.65rem;">{{ __('الغرفة') }}</span></th>
                    </tr>
                @endif
            </thead>
            <tbody>
                @php
                    $totalSeats = (int) ($trip->total_seats ?: 49);
                    $bookingsBySeat = $bookings->keyBy('seat_number');
                    $sumTotal = 0;
                    $sumPaid = 0;
                    $sumUnpaid = 0;
                    $bookedCount = 0;
                @endphp

                @for($sn = 1; $sn <= $totalSeats; $sn++)
                    @php
                        $b = $bookingsBySeat->get($sn);
                        if ($b) {
                            $bookedCount++;
                            $sumTotal += (float)$b->total_amount;
                            $sumPaid += (float)$b->paid_amount;
                            $sumUnpaid += (float)$b->balance_due;

                            $nat = strtoupper(trim($b->passenger_nationality ?: 'SAU'));
                            if (strlen($nat) > 4) {
                                $nat = substr($nat, 0, 3);
                            }

                            $dayTag = $b->isOneWay() ? '1-WAY' : ($b->effective_duration_days . 'D');
                            $roomTag = $b->shortRoomTypeLabel();
                            $roomColor = match (true) {
                                $b->package_type !== 'with_hotel' => '#9ca3af',
                                in_array($b->room_type, ['private_room', 'single_private'], true) => '#1d4ed8',
                                $b->room_type === 'bridal_room' => '#b45309',
                                default => '#334155',
                            };
                            $loc = trim($b->pickup_location ?: ($b->shop?->name ?: 'OFFICE'));
                            $drop = trim($b->dropoff_location ?: '');
                            $retDrop = trim($b->return_dropoff_location ?: '');
                            $locCap = $isDriver ? 12 : 9;
                            if (mb_strlen($loc) > $locCap) {
                                $loc = mb_substr($loc, 0, $locCap - 1) . '.';
                            }
                            if (!empty($drop) && mb_strlen($drop) > $locCap) {
                                $drop = mb_substr($drop, 0, $locCap - 1) . '.';
                            }
                            if (!empty($retDrop) && mb_strlen($retDrop) > $locCap) {
                                $retDrop = mb_substr($retDrop, 0, $locCap - 1) . '.';
                            }

                            $tkt = preg_replace('/[^0-9]/', '', $b->booking_reference);
                            $tkt = !empty($tkt) ? substr($tkt, -4) : $b->id;

                            $htl = $b->package_type === 'with_hotel' ? ($b->effective_hotel_name ?: 'HTL') : '--';
                            if (mb_strlen($htl) > 9) {
                                $htl = mb_substr($htl, 0, 8) . '.';
                            }
                        }
                    @endphp
                    @if($isDriver)
                        <!-- Driver Row -->
                        <tr>
                            <td class="driver-sn-col"><strong>{{ $sn }}</strong></td>
                            <td class="driver-name-col" title="{{ $b ? strtoupper($b->passenger_name) : '' }}">
                                @if($b)
                                    {{ strtoupper($b->passenger_name) }}
                                @else
                                    <span class="text-muted fw-normal">-- {{ __('AVAILABLE') }} --</span>
                                @endif
                            </td>
                            <td class="driver-nat-col">{{ $b ? $nat : '' }}</td>
                            <td class="driver-iqama-col">{{ $b ? ($b->passenger_id_number ?: '--') : '' }}</td>
                            <td class="driver-mobile-col" dir="ltr">{{ $b ? ($b->passenger_phone ?: '--') : '' }}</td>
                            <td class="driver-day-col">{{ $b ? $dayTag : '' }}</td>
                            <td class="driver-room-col" style="{{ $b ? 'color: ' . $roomColor . ';' : '' }}">{{ $b ? $roomTag : '' }}</td>
                            <td class="driver-loc-sub-col" style="font-size: 0.66rem;" title="{{ $b ? ($b->pickup_location ?: '') : '' }}">
                                @if($b)
                                    <span class="text-success fw-bold">{{ __('P:') }}</span> {{ $loc }}
                                @endif
                            </td>
                            <td class="driver-loc-sub-col" style="font-size: 0.66rem;" title="{{ $b ? ($b->dropoff_location ?: '') : '' }}">
                                @if($b)
                                    @if(!empty($drop))
                                        <span style="color: #dc2626;" class="fw-bold">{{ __('D:') }}</span> <span style="color: #dc2626;">{{ $drop }}</span>
                                    @else
                                        <span class="text-muted">--</span>
                                    @endif
                                @endif
                            </td>
                            <td class="driver-loc-sub-col" style="font-size: 0.66rem;" title="{{ $b ? ($b->return_dropoff_location ?: '') : '' }}">
                                @if($b)
                                    @if(!empty($retDrop))
                                        <span style="color: #b45309;" class="fw-bold">{{ __('R:') }}</span> <span style="color: #b45309;">{{ $retDrop }}</span>
                                    @else
                                        <span class="text-muted">--</span>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @else
                        <!-- Office Row -->
                        <tr>
                            <td class="sn-col"><strong>{{ $sn }}</strong></td>
                            <td class="name-col" title="{{ $b ? strtoupper($b->passenger_name) : '' }}">
                                @if($b)
                                    {{ strtoupper($b->passenger_name) }}
                                @else
                                    <span class="text-muted fw-normal">-- {{ __('AVAILABLE') }} --</span>
                                @endif
                            </td>
                            <td class="nat-col">{{ $b ? $nat : '' }}</td>
                            <td class="iqama-col">{{ $b ? ($b->passenger_id_number ?: '--') : '' }}</td>
                            <td class="mobile-col" dir="ltr">{{ $b ? ($b->passenger_phone ?: '--') : '' }}</td>
                            <td class="tkt-col">{{ $b ? $tkt : '' }}</td>
                            <td class="day-col">{{ $b ? $dayTag : '' }}</td>
                            <td class="loc-sub-col" style="font-size: 0.63rem;" title="{{ $b ? ($b->pickup_location ?: '') : '' }}">
                                @if($b)
                                    <span class="text-success fw-bold">{{ __('P:') }}</span> {{ $loc }}
                                @endif
                            </td>
                            <td class="loc-sub-col" style="font-size: 0.63rem;" title="{{ $b ? ($b->dropoff_location ?: '') : '' }}">
                                @if($b)
                                    @if(!empty($drop))
                                        <span style="color: #dc2626;" class="fw-bold">{{ __('D:') }}</span> <span style="color: #dc2626;">{{ $drop }}</span>
                                    @else
                                        <span class="text-muted">--</span>
                                    @endif
                                @endif
                            </td>
                            <td class="loc-sub-col" style="font-size: 0.63rem;" title="{{ $b ? ($b->return_dropoff_location ?: '') : '' }}">
                                @if($b)
                                    @if(!empty($retDrop))
                                        <span style="color: #b45309;" class="fw-bold">{{ __('R:') }}</span> <span style="color: #b45309;">{{ $retDrop }}</span>
                                    @else
                                        <span class="text-muted">--</span>
                                    @endif
                                @endif
                            </td>
                            <td class="unp-col">
                                @if($b)
                                    {{ (float)$b->balance_due > 0 ? number_format($b->balance_due, 0) : '0' }}
                                @endif
                            </td>
                            <td class="sar-col">
                                @if($b)
                                    {{ number_format($b->total_amount, 0) }}
                                @endif
                            </td>
                            <td class="htl-col">{{ $b ? $htl : '' }}</td>
                            <td class="room-col" style="{{ $b ? 'color: ' . $roomColor . ';' : '' }}">{{ $b ? $roomTag : '' }}</td>
                        </tr>
                    @endif
                @endfor
            </tbody>
        </table>

        <!-- Summary Totals Bar -->
        <div class="summary-bar">
            @if($isDriver)
                <!-- Driver Operational Summary (No Financials) -->
                <div class="row text-center fw-bold small">
                    <div class="col-4">
                        <span class="text-muted">{{ __('TOTAL BUS SEATS') }}:</span>
                        <span class="text-dark fs-6 ms-1">{{ $totalSeats }}</span>
                    </div>
                    <div class="col-4">
                        <span class="text-muted">{{ __('CONFIRMED PASSENGERS') }}:</span>
                        <span class="text-primary fs-6 ms-1">{{ $bookedCount }}</span>
                    </div>
                    <div class="col-4">
                        <span class="text-muted">{{ __('VACANT SEATS') }}:</span>
                        <span class="text-secondary fs-6 ms-1">{{ $totalSeats - $bookedCount }}</span>
                    </div>
                </div>
            @else
                <!-- Office Financial Summary -->
                <div class="row text-center fw-bold small">
                    <div class="col-3">
                        <span class="text-muted">{{ __('BOOKED SEATS') }}:</span>
                        <span class="text-primary fs-6 ms-1">{{ $bookedCount }} / {{ $totalSeats }}</span>
                    </div>
                    <div class="col-3">
                        <span class="text-muted">{{ __('TOTAL COLLECTED (PAID)') }}:</span>
                        <span class="text-success fs-6 ms-1">SAR {{ number_format($sumPaid, 2) }}</span>
                    </div>
                    <div class="col-3">
                        <span class="text-muted">{{ __('TOTAL UNPAID') }}:</span>
                        <span class="text-danger fs-6 ms-1">SAR {{ number_format($sumUnpaid, 2) }}</span>
                    </div>
                    <div class="col-3">
                        <span class="fw-bold" style="color: #0A6FB7;">{{ __('GROSS TRIP VALUE (SAR)') }}:</span>
                        <span class="fs-6 ms-1 fw-bold" style="color: #0A6FB7;">SAR {{ number_format($sumTotal, 2) }}</span>
                    </div>
                </div>
            @endif
        </div>

        <!-- Signatures & Stamps -->
        <div class="row g-3 mt-3">
            @if($isDriver)
                <!-- Driver Confirmation Signatures -->
                <div class="col-4">
                    <div class="sign-box">
                        <strong class="extra-small text-uppercase">{{ __('Driver 1 Receipt / استلام السائق') }}</strong>
                        <span class="text-muted extra-small">{{ $trip->driver_1_name ?: 'Adnan Khan' }} ____________________</span>
                    </div>
                </div>
                <div class="col-4">
                    <div class="sign-box">
                        <strong class="extra-small text-uppercase">{{ __('Bus Conductor / موجه ومسؤول الحافلة') }}</strong>
                        <span class="text-muted extra-small">________________________________________</span>
                    </div>
                </div>
                <div class="col-4">
                    <div class="sign-box">
                        <strong class="extra-small text-uppercase">{{ __('Departure Station Supervisor / مشرف محطة الانطلاق') }}</strong>
                        <span class="text-muted extra-small">{{ $trip->shop?->name ?? 'Verified Agency Official' }}</span>
                    </div>
                </div>
            @else
                <!-- Office Signatures -->
                <div class="col-4">
                    <div class="sign-box">
                        <strong class="extra-small text-uppercase">{{ __('Driver 1 Signature & Receipt / استلام السائق') }}</strong>
                        <span class="text-muted extra-small">{{ $trip->driver_1_name ?: 'Adnan Khan' }} ____________________</span>
                    </div>
                </div>
                <div class="col-4">
                    <div class="sign-box">
                        <strong class="extra-small text-uppercase">{{ __('Bus Conductor / موجه ومسؤول الحافلة') }}</strong>
                        <span class="text-muted extra-small">________________________________________</span>
                    </div>
                </div>
                <div class="col-4">
                    <div class="sign-box">
                        <strong class="extra-small text-uppercase">{{ __('Agency Stamp / ختم المنشأة المعتمد') }}</strong>
                        <span class="text-muted extra-small">{{ $trip->shop?->name ?? 'Verified Agency Official' }}</span>
                    </div>
                </div>
            @endif
        </div>

        <!-- Generated Timestamp -->
        <div class="text-center text-muted extra-small mt-3 pt-2 border-top">
            {{ __('Official Bus Trip Manifest & Passenger Statement Sheet') }} &bull; {{ __('Generated on:') }} {{ travel_now()->format('d M Y - h:i A') }} &bull; {{ __('Trip Code:') }} {{ $trip->trip_code }}
        </div>

    </div>

</body>
</html>
