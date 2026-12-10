@php
    $manifestType = $manifestType ?? request('type', 'office');
    $isDriver = $manifestType === 'driver';

    $isAr = app()->getLocale() === 'ar';
    $dir = $isAr ? 'rtl' : 'ltr';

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
<html lang="{{ app()->getLocale() }}" dir="{{ $dir }}">
<head>
    <meta charset="UTF-8">
    <title>{{ $isDriver ? __('Driver Manifest') : __('Trip Manifest') }} - {{ $trip->trip_code }}</title>
    <style>
        body {
            font-family: 'dejavusans', 'amiri', sans-serif;
            font-size: 7.5pt;
            color: #111827;
            margin: 0;
            padding: 0;
            direction: {{ $dir }};
            line-height: 1.25;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }

        /* Header block */
        .header-table td {
            vertical-align: top;
            padding: 3px 4px;
        }
        .driver-cell {
            border: 1px solid #1f2937;
            background-color: #f9fafb;
            padding: 4px 5px;
            font-size: 7pt;
        }
        .meta-cell {
            border: 1px solid #1f2937;
            background-color: #f9fafb;
            padding: 4px 5px;
            font-size: 7pt;
        }
        .center-cell {
            text-align: center;
            vertical-align: middle;
        }

        /* Manifest Main Grid Table */
        .manifest-table {
            margin-top: 5px;
            table-layout: fixed;
            width: 100%;
        }
        .manifest-table th {
            background-color: #1f2937;
            color: #ffffff;
            font-weight: bold;
            text-align: center;
            padding: 3px 2px;
            border: 0.5px solid #111827;
            font-size: 6.6pt;
            line-height: 1.15;
        }
        .manifest-table td {
            border: 0.5px solid #4b5563;
            padding: 2.55px 2.5px;
            font-size: 7.2pt;
            line-height: 1.22;
            white-space: nowrap;
        }

        .sn-col { width: 3.5%; font-weight: bold; text-align: center; }
        .name-col { width: 14%; font-weight: bold; }
        .nat-col { width: 4%; text-align: center; font-weight: bold; }
        .iqama-col { width: 9.5%; text-align: center; }
        .mobile-col { width: 9.5%; text-align: center; }
        .tkt-col { width: 5.5%; text-align: center; font-weight: bold; }
        .day-col { width: 5%; text-align: center; }
        .loc-col { width: 22.5%; text-align: center; }
        .loc-sub-col { width: 7.5%; text-align: center; }
        .unp-col { width: 5.5%; text-align: right; color: #dc2626; font-weight: bold; }
        .sar-col { width: 6%; text-align: right; font-weight: bold; }
        .htl-col { width: 8%; text-align: center; }
        .room-col { width: 7%; text-align: center; font-weight: bold; }

        /* Driver Copy specific columns */
        .driver-sn-col { width: 4.5%; font-weight: bold; text-align: center; }
        .driver-name-col { width: 19%; font-weight: bold; }
        .driver-nat-col { width: 5%; text-align: center; font-weight: bold; }
        .driver-iqama-col { width: 11.5%; text-align: center; }
        .driver-mobile-col { width: 11.5%; text-align: center; }
        .driver-day-col { width: 6%; text-align: center; font-weight: bold; }
        .driver-room-col { width: 6.5%; text-align: center; font-weight: bold; }
        .driver-loc-col { width: 36%; text-align: center; }
        .driver-loc-sub-col { width: 12%; text-align: center; }

        /* Summary Footer */
        .summary-table {
            margin-top: 5px;
            font-size: 7.4pt;
        }
        .summary-table td {
            border: 1px solid #1f2937;
            padding: 3.5px 5px;
            text-align: center;
            font-weight: bold;
            background-color: #e5e7eb;
        }

        .signatures-table {
            margin-top: 6px;
            font-size: 7pt;
        }
        .signatures-table td {
            border: 0.5px dashed #9ca3af;
            padding: 3px 4px;
            text-align: center;
            vertical-align: bottom;
            height: 31px;
        }
    </style>
</head>
<body>

    <!-- Top Header (Driver - Center Title - Trip Details) -->
    <table class="header-table">
        <tr>
            <!-- Driver Details -->
            <td style="width: 33%;" class="driver-cell">
                <div style="font-weight: bold; font-size: 8pt; margin-bottom: 2px;">{{ __('DRIVER / طاقم السائقين') }}</div>
                <div><strong>1.</strong> {{ $trip->driver_1_name ?: 'ADNAN KHAN' }} &bull; <strong>{{ $trip->driver_1_nationality ?: 'PAK' }}</strong> &bull; {{ $trip->driver_1_phone ?: '2580796130' }}</div>
                <div style="margin-top: 2px;"><strong>2.</strong> {{ $trip->driver_2_name ?: 'SHOWKAT' }} &bull; <strong>{{ $trip->driver_2_nationality ?: 'PAK' }}</strong> &bull; {{ $trip->driver_2_phone ?: '2620061750' }}</div>
            </td>

            <!-- Center Heading (Compact) -->
            <td style="width: 34%;" class="center-cell">
                <table style="width: 100%; border-collapse: collapse; margin-bottom: 2px;">
                    <tr>
                        <td style="text-align: center; vertical-align: middle; padding: 0;">
                            @if($logoSrc)
                                <img src="{{ $logoSrc }}" style="max-height: 22px; max-width: 50px; vertical-align: middle; margin-right: 4px;" alt="Logo">
                            @endif
                            <span style="font-size: 9.5pt; font-weight: bold; color: #0A6FB7; vertical-align: middle;">{{ $trip->shop?->name ?? 'UMRAH TRAVEL AGENCY' }}</span>
                        </td>
                    </tr>
                </table>
                @php
                    $manifestCr = $shop?->cr_number ?: ($setting?->company_cr_no ?? null);
                    $manifestLicense = $shop?->license_number ?: ($setting?->company_license_no ?? null);
                @endphp
                @if($manifestCr || $manifestLicense)
                    <div style="font-size: 6.2pt; color: #4b5563; margin-top: 1px;">
                        @if($manifestCr)<strong>CR:</strong> {{ $manifestCr }}@endif
                        @if($manifestCr && $manifestLicense) &bull; @endif
                        @if($manifestLicense)<strong>{{ __('License') }}:</strong> {{ $manifestLicense }}@endif
                    </div>
                @endif
                <div style="font-size: 8pt; font-weight: bold; margin-top: 1px;">
                    {{ $isDriver ? __('DRIVER TRIP MANIFEST / بيان ركاب الحافلة') : __('TRIP MANIFEST & BUS STATEMENT') }}
                </div>
                <div style="font-size: 7.2pt; font-weight: bold; color: #FA7436;">
                    {{ $trip->departure_city }} &rarr; {{ $trip->destination_city }} ({{ $trip->duration_days }} {{ __('Days') }}) &bull; {{ $trip->trip_code }}
                </div>
            </td>

            <!-- Trip Meta -->
            <td style="width: 33%;" class="meta-cell">
                <div style="font-weight: bold; font-size: 8pt; text-align: right; margin-bottom: 2px;">{{ __('TRIP DETAILS / بيانات الرحلة') }}</div>
                <div style="text-align: right;"><strong>{{ __('DATE / التاريخ') }}:</strong> {{ $trip->departure_date ? $trip->departure_date->format('d/m/Y') : travel_now()->format('d/m/Y') }}</div>
                <div style="text-align: right; margin-top: 2px;"><strong>{{ __('TIME / الوقت') }}:</strong> {{ $trip->departure_date ? $trip->departure_date->format('h:i:s A') : '07:00:00 PM' }}</div>
                <div style="text-align: right; margin-top: 2px;"><strong>{{ __('BUS / الحافلة') }}:</strong> <span style="color: #0A6FB7; font-weight: bold;">{{ $trip->bus_number ?: '3285VJA' }}</span> ({{ $trip->bus_name }})</div>
            </td>
        </tr>
    </table>

    <!-- Passenger Manifest Table -->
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
                <!-- Driver Copy Columns (No Financials or Hotel) -->
                <tr>
                    <th class="driver-sn-col">{{ __('Seat #') }}<br><span style="font-size: 5.5pt; font-weight: normal;">{{ __('المقعد') }}</span></th>
                    <th class="driver-name-col">{{ __('Passenger Name') }}<br><span style="font-size: 5.5pt; font-weight: normal;">{{ __('اسم الراكب') }}</span></th>
                    <th class="driver-nat-col">{{ __('Nationality') }}<br><span style="font-size: 5.5pt; font-weight: normal;">{{ __('الجنسية') }}</span></th>
                    <th class="driver-iqama-col">{{ __('Iqama / Passport') }}<br><span style="font-size: 5.5pt; font-weight: normal;">{{ __('رقم الهوية / الجواز') }}</span></th>
                    <th class="driver-mobile-col">{{ __('Mobile Number') }}<br><span style="font-size: 5.5pt; font-weight: normal;">{{ __('رقم الجوال') }}</span></th>
                    <th class="driver-day-col">{{ __('Type/Dur') }}<br><span style="font-size: 5.5pt; font-weight: normal;">{{ __('النوع/المدة') }}</span></th>
                    <th class="driver-room-col">{{ __('Room') }}<br><span style="font-size: 5.5pt; font-weight: normal;">{{ __('الغرفة') }}</span></th>
                    <th class="driver-loc-col" colspan="3">{{ __('Pickup & Drop-off') }}<br><span style="font-size: 5.5pt; font-weight: normal;">{{ __('الركوب والنزول') }}</span></th>
                </tr>
            @else
                <!-- Office Copy Columns (Full Financials, Ticket, Duration & Hotel) -->
                <tr>
                    <th class="sn-col">{{ __('Seat #') }}<br><span style="font-size: 5.5pt; font-weight: normal;">{{ __('المقعد') }}</span></th>
                    <th class="name-col">{{ __('Passenger Name') }}<br><span style="font-size: 5.5pt; font-weight: normal;">{{ __('اسم الراكب') }}</span></th>
                    <th class="nat-col">{{ __('Nationality') }}<br><span style="font-size: 5.5pt; font-weight: normal;">{{ __('الجنسية') }}</span></th>
                    <th class="iqama-col">{{ __('Iqama / Passport') }}<br><span style="font-size: 5.5pt; font-weight: normal;">{{ __('رقم الهوية / الجواز') }}</span></th>
                    <th class="mobile-col">{{ __('Mobile Number') }}<br><span style="font-size: 5.5pt; font-weight: normal;">{{ __('رقم الجوال') }}</span></th>
                    <th class="tkt-col">{{ __('Ticket #') }}<br><span style="font-size: 5.5pt; font-weight: normal;">{{ __('رقم التذكرة') }}</span></th>
                    <th class="day-col">{{ __('Type/Dur') }}<br><span style="font-size: 5.5pt; font-weight: normal;">{{ __('النوع/المدة') }}</span></th>
                    <th class="loc-col" colspan="3">{{ __('Pickup & Drop-off') }}<br><span style="font-size: 5.5pt; font-weight: normal;">{{ __('الركوب والنزول') }}</span></th>
                    <th class="unp-col">{{ __('Unpaid') }}<br><span style="font-size: 5.5pt; font-weight: normal;">{{ __('المتبقي') }}</span></th>
                    <th class="sar-col">{{ __('Total (SAR)') }}<br><span style="font-size: 5.5pt; font-weight: normal;">{{ __('المبلغ (ريال)') }}</span></th>
                    <th class="htl-col">{{ __('Hotel') }}<br><span style="font-size: 5.5pt; font-weight: normal;">{{ __('الفندق') }}</span></th>
                    <th class="room-col">{{ __('Room') }}<br><span style="font-size: 5.5pt; font-weight: normal;">{{ __('الغرفة') }}</span></th>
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

                        $pName = mb_strtoupper(trim($b->passenger_name));
                        $nameCap = $isDriver ? 20 : 15;
                        if (mb_strlen($pName) > $nameCap) {
                            $pName = mb_substr($pName, 0, $nameCap - 1) . '.';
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
                        $locCap = $isDriver ? 11 : 8;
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
                        if (mb_strlen($htl) > 8) {
                            $htl = mb_substr($htl, 0, 7) . '.';
                        }
                    }
                @endphp
                @if($isDriver)
                    <!-- Driver Row -->
                    <tr>
                        <td class="driver-sn-col"><strong>{{ $sn }}</strong></td>
                        <td class="driver-name-col">
                            @if($b)
                                {{ $pName }}
                            @else
                                <span style="color: #9ca3af; font-weight: normal;">-- {{ __('AVAILABLE') }} --</span>
                            @endif
                        </td>
                        <td class="driver-nat-col">{{ $b ? $nat : '' }}</td>
                        <td class="driver-iqama-col">{{ $b ? ($b->passenger_id_number ?: '--') : '' }}</td>
                        <td class="driver-mobile-col" dir="ltr">{{ $b ? ($b->passenger_phone ?: '--') : '' }}</td>
                        <td class="driver-day-col">{{ $b ? $dayTag : '' }}</td>
                        <td class="driver-room-col" style="{{ $b ? 'color: ' . $roomColor . ';' : '' }}">{{ $b ? $roomTag : '' }}</td>
                        <td class="driver-loc-sub-col" style="font-size: 6.2pt;">
                            @if($b)
                                <span style="color: #16a34a; font-weight: bold;">{{ __('P:') }}</span> {{ $loc }}
                            @endif
                        </td>
                        <td class="driver-loc-sub-col" style="font-size: 6.2pt;">
                            @if($b)
                                @if(!empty($drop))
                                    <span style="color: #dc2626; font-weight: bold;">{{ __('D:') }}</span> <span style="color: #dc2626;">{{ $drop }}</span>
                                @else
                                    <span style="color: #9ca3af;">--</span>
                                @endif
                            @endif
                        </td>
                        <td class="driver-loc-sub-col" style="font-size: 6.2pt;">
                            @if($b)
                                @if(!empty($retDrop))
                                    <span style="color: #b45309; font-weight: bold;">{{ __('R:') }}</span> <span style="color: #b45309;">{{ $retDrop }}</span>
                                @else
                                    <span style="color: #9ca3af;">--</span>
                                @endif
                            @endif
                        </td>
                    </tr>
                @else
                    <!-- Office Row -->
                    <tr>
                        <td class="sn-col"><strong>{{ $sn }}</strong></td>
                        <td class="name-col">
                            @if($b)
                                {{ $pName }}
                            @else
                                <span style="color: #9ca3af; font-weight: normal;">-- {{ __('AVAILABLE') }} --</span>
                            @endif
                        </td>
                        <td class="nat-col">{{ $b ? $nat : '' }}</td>
                        <td class="iqama-col">{{ $b ? ($b->passenger_id_number ?: '--') : '' }}</td>
                        <td class="mobile-col" dir="ltr">{{ $b ? ($b->passenger_phone ?: '--') : '' }}</td>
                        <td class="tkt-col">{{ $b ? $tkt : '' }}</td>
                        <td class="day-col">{{ $b ? $dayTag : '' }}</td>
                        <td class="loc-sub-col" style="font-size: 5.7pt;">
                            @if($b)
                                <span style="color: #16a34a; font-weight: bold;">{{ __('P:') }}</span> {{ $loc }}
                            @endif
                        </td>
                        <td class="loc-sub-col" style="font-size: 5.7pt;">
                            @if($b)
                                @if(!empty($drop))
                                    <span style="color: #dc2626; font-weight: bold;">{{ __('D:') }}</span> <span style="color: #dc2626;">{{ $drop }}</span>
                                @else
                                    <span style="color: #9ca3af;">--</span>
                                @endif
                            @endif
                        </td>
                        <td class="loc-sub-col" style="font-size: 5.7pt;">
                            @if($b)
                                @if(!empty($retDrop))
                                    <span style="color: #b45309; font-weight: bold;">{{ __('R:') }}</span> <span style="color: #b45309;">{{ $retDrop }}</span>
                                @else
                                    <span style="color: #9ca3af;">--</span>
                                @endif
                            @endif
                        </td>
                        <td class="unp-col">{{ $b ? ((float)$b->balance_due > 0 ? number_format($b->balance_due, 0) : '0') : '' }}</td>
                        <td class="sar-col">{{ $b ? number_format($b->total_amount, 0) : '' }}</td>
                        <td class="htl-col">{{ $b ? $htl : '' }}</td>
                        <td class="room-col" style="{{ $b ? 'color: ' . $roomColor . ';' : '' }}">{{ $b ? $roomTag : '' }}</td>
                    </tr>
                @endif
            @endfor
        </tbody>
    </table>

    <!-- Totals Summary Bar -->
    <table class="summary-table">
        @if($isDriver)
            <!-- Driver Operational Summary (No Financials) -->
            <tr>
                <td style="width: 33.3%;">{{ __('TOTAL BUS SEATS') }}: <span style="color: #0A6FB7;">{{ $totalSeats }}</span></td>
                <td style="width: 33.3%;">{{ __('CONFIRMED PASSENGERS') }}: <span style="color: #059669;">{{ $bookedCount }}</span></td>
                <td style="width: 33.4%;">{{ __('VACANT SEATS') }}: <span style="color: #6b7280;">{{ $totalSeats - $bookedCount }}</span></td>
            </tr>
        @else
            <!-- Office Financial Summary -->
            <tr>
                <td style="width: 25%;">{{ __('BOOKED SEATS') }}: <span style="color: #0A6FB7;">{{ $bookedCount }} / {{ $totalSeats }}</span></td>
                <td style="width: 25%;">{{ __('TOTAL COLLECTED (PAID)') }}: <span style="color: #059669;">SAR {{ number_format($sumPaid, 2) }}</span></td>
                <td style="width: 25%; color: #dc2626;">{{ __('TOTAL UNPAID') }}: SAR {{ number_format($sumUnpaid, 2) }}</td>
                <td style="width: 25%; color: #0A6FB7;">{{ __('GROSS TRIP VALUE (SAR)') }}: SAR {{ number_format($sumTotal, 2) }}</td>
            </tr>
        @endif
    </table>

    <!-- Signatures -->
    <table class="signatures-table">
        @if($isDriver)
            <tr>
                <td style="width: 33%;">
                    <div style="font-weight: bold; margin-bottom: 10px;">{{ __('Driver 1 Receipt / توقيع واستلام السائق') }}</div>
                    <div style="color: #6b7280; font-size: 6pt;">{{ $trip->driver_1_name ?: 'Adnan Khan' }} ____________________</div>
                </td>
                <td style="width: 34%;">
                    <div style="font-weight: bold; margin-bottom: 10px;">{{ __('Bus Conductor / موجه ومسؤول الحافلة') }}</div>
                    <div style="color: #6b7280; font-size: 6pt;">________________________________________</div>
                </td>
                <td style="width: 33%;">
                    <div style="font-weight: bold; margin-bottom: 10px;">{{ __('Station Supervisor / مشرف محطة الانطلاق') }}</div>
                    <div style="color: #6b7280; font-size: 6pt;">{{ $trip->shop?->name ?? 'Verified Agency Official' }}</div>
                </td>
            </tr>
        @else
            <tr>
                <td style="width: 33%;">
                    <div style="font-weight: bold; margin-bottom: 10px;">{{ __('Driver 1 Signature / توقيع واستلام السائق') }}</div>
                    <div style="color: #6b7280; font-size: 6pt;">{{ $trip->driver_1_name ?: 'Adnan Khan' }} ____________________</div>
                </td>
                <td style="width: 34%;">
                    <div style="font-weight: bold; margin-bottom: 10px;">{{ __('Bus Conductor / موجه ومسؤول الحافلة') }}</div>
                    <div style="color: #6b7280; font-size: 6pt;">________________________________________</div>
                </td>
                <td style="width: 33%;">
                    <div style="font-weight: bold; margin-bottom: 10px;">{{ __('Agency Stamp / ختم وتوقيع المنشأة') }}</div>
                    <div style="color: #6b7280; font-size: 6pt;">{{ $trip->shop?->name ?? 'Verified Agency Official' }}</div>
                </td>
            </tr>
        @endif
    </table>

    <div style="text-align: center; font-size: 6pt; color: #6b7280; margin-top: 3px;">
        {{ __('Official Bus Trip Manifest & Passenger Statement Sheet') }} &bull; {{ __('Generated on:') }} {{ travel_now()->format('d M Y - h:i A') }} &bull; {{ __('Trip Code:') }} {{ $trip->trip_code }}
    </div>

</body>
</html>
