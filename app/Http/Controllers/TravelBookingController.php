<?php

namespace App\Http\Controllers;

use App\Models\TravelTrip;
use App\Models\TravelBooking;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TravelBookingController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('shop.module:travel_tourism');
    }

    /**
     * Check if current user has permission to view all bookings.
     */
    private function canViewAllBookings(): bool
    {
        $user = auth()->user();
        return $user && $user->hasPermission('travel_bookings_view_all');
    }

    /**
     * Scope travel bookings query to the current employee if user cannot view all bookings.
     */
    private function applyEmployeeScope($query)
    {
        if ($this->canViewAllBookings()) {
            return $query;
        }

        $user = auth()->user();
        $currentEmp = \App\Models\Employee::where('user_id', $user->id)->first();

        return $query->where(function ($q) use ($user, $currentEmp) {
            $q->where('created_by', $user->id);
            if ($currentEmp) {
                $q->orWhere('employee_id', $currentEmp->id);
            }
        });
    }

    /**
     * Display a listing of bookings.
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        $canViewAll = $this->canViewAllBookings();
        $isAdmin = $canViewAll;
        $isEmployee = !$canViewAll;
        $currentEmp = \App\Models\Employee::where('user_id', $user->id)->first();

        $query = TravelBooking::forCurrentShop()
            ->with(['trip', 'customer', 'shop', 'employee'])
            ->latest('id');

        // Employees only see their own bookings unless granted view_all permission
        $query = $this->applyEmployeeScope($query);

        if ($request->filled('trip_id')) {
            $query->where('travel_trip_id', $request->trip_id);
        }

        if ($isAdmin && $request->filled('employee_id')) {
            if ($request->employee_id === 'admin') {
                $query->whereNull('employee_id');
            } else {
                $empId = (int) $request->employee_id;
                $empUserId = \App\Models\Employee::withoutGlobalScope(\App\Scopes\ShopScope::class)
                    ->where('id', $empId)
                    ->value('user_id');
                $query->where(function ($q) use ($empId, $empUserId) {
                    $q->where('employee_id', $empId);
                    if ($empUserId) {
                        $q->orWhere(function ($sub) use ($empUserId) {
                            $sub->whereNull('employee_id')->where('created_by', $empUserId);
                        });
                    }
                });
            }
        }

        if ($isAdmin && $request->filled('branch_id')) {
            $query->where('shop_id', $request->branch_id);
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        if ($request->filled('package_type')) {
            $query->where('package_type', $request->package_type);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('passenger_name', 'like', "%{$search}%")
                    ->orWhere('booking_reference', 'like', "%{$search}%")
                    ->orWhere('passenger_phone', 'like', "%{$search}%")
                    ->orWhere('passenger_id_number', 'like', "%{$search}%");
            });
        }

        $bookings = $query->paginate(15)->withQueryString();
        $trips = TravelTrip::forCurrentShop()->latest('id')->get();
        $currentShop = current_shop();
        $branches = ($isAdmin && $currentShop && !$currentShop->parent_shop_id) ? $currentShop->branches : collect();
        if ($isAdmin && $currentShop && !$currentShop->parent_shop_id) {
            $employees = \App\Models\Employee::withoutGlobalScope(\App\Scopes\ShopScope::class)
                ->whereIn('shop_id', $currentShop->allBranchAndParentShopIds())
                ->orderBy('name')
                ->get();
        } else {
            $employees = $isAdmin ? \App\Models\Employee::orderBy('name')->get() : collect();
        }

        // Stats calculation: admins see overall stats, employees see ONLY their own stats
        $statsBase = TravelBooking::forCurrentShop();
        $statsBase = $this->applyEmployeeScope($statsBase);

        $stats = [
            'total_bookings' => (clone $statsBase)->count(),
            'confirmed_bookings' => (clone $statsBase)->where('booking_status', 'confirmed')->count(),
            'paid_amount' => (clone $statsBase)->where('booking_status', 'confirmed')->sum('paid_amount'),
            'balance_due' => (clone $statsBase)->where('booking_status', 'confirmed')->sum('balance_due'),
        ];

        return view('travel.bookings.index', compact('bookings', 'trips', 'stats', 'branches', 'employees', 'isEmployee', 'isAdmin', 'currentEmp'));
    }

    /**
     * Show form for booking a seat.
     */
    public function create(Request $request)
    {
        // Only load active upcoming trips (past / departed trips are removed from booking dropdown)
        // Ordered chronologically: today's earliest departure time first, then upcoming days in order
        $trips = TravelTrip::forCurrentShop()
            ->activeUpcoming()
            ->orderByRaw("CASE WHEN departure_date IS NULL THEN 1 ELSE 0 END, departure_date ASC, id ASC")
            ->get();

        $selectedTrip = null;
        if ($request->filled('trip_id')) {
            $candidate = TravelTrip::forCurrentShop()->find($request->trip_id);
            if ($candidate && $candidate->isPastTrip()) {
                session()->flash('error', __('Notice: Trip :code has already departed on :date. Booking new seats is locked. Please select an active upcoming trip. / تنبيه: الرحلة :code غادرت بتاريخ :date وتم إغلاق الحجز. يرجى اختيار رحلة قادمة.', [
                    'code' => $candidate->trip_code,
                    'date' => $candidate->departure_date ? $candidate->departure_date->format('d M Y') : ''
                ]));
                $selectedTrip = null;
            } else {
                $selectedTrip = $candidate;
            }
        }

        if (!$selectedTrip && $trips->count() > 0) {
            // Default to the newest active upcoming trip
            $selectedTrip = $trips->first();
        }

        $selectedSeat = $request->filled('seat') ? (int) $request->seat : null;

        $customers = (current_shop_id() ? Customer::where('shop_id', current_shop_id()) : Customer::query())->orderBy('name')->get();
        $employees = \App\Models\Employee::orderBy('name')->get();
        $currentEmployee = \App\Models\Employee::where('user_id', auth()->id())->first();
        $canChangePickup = auth()->user()->hasPermission('travel_bookings_change_pickup');
        $canAssignSalesman = auth()->user()->hasPermission('travel_bookings_assign_salesman');
        $isAdmin = $canChangePickup || $canAssignSalesman;

        return view('travel.bookings.create', compact('trips', 'selectedTrip', 'selectedSeat', 'customers', 'employees', 'currentEmployee', 'isAdmin', 'canChangePickup', 'canAssignSalesman'));
    }

    /**
     * Resolve stay_days, extra_days, and custom_return_date consistently for store & update.
     */
    private function resolveStayDuration(array $validated, ?TravelTrip $trip): array
    {
        if (($validated['journey_type'] ?? 'round_trip') === 'one_way') {
            return [
                'stay_days' => null,
                'extra_days' => 0,
                'custom_return_date' => null,
            ];
        }

        $tripDays = (int) ($trip?->duration_days ?: 3);
        $rawStay = isset($validated['stay_days']) && $validated['stay_days'] !== '' ? (int) $validated['stay_days'] : null;
        $rawExtra = isset($validated['extra_days']) && $validated['extra_days'] !== '' ? max(0, (int) $validated['extra_days']) : 0;

        if ($rawStay !== null && $rawStay > 0) {
            $stayDays = $rawStay;
            $extraDays = max(0, $stayDays - $tripDays);
        } elseif ($rawExtra > 0) {
            $extraDays = $rawExtra;
            $stayDays = $tripDays + $extraDays;
        } else {
            $stayDays = $tripDays;
            $extraDays = 0;
        }

        $customRet = !empty($validated['custom_return_date']) ? $validated['custom_return_date'] : null;
        if (!$customRet && $stayDays !== $tripDays && $trip && $trip->departure_date) {
            $customRet = $trip->departure_date->copy()->addDays(max(0, $stayDays - 1))->format('Y-m-d');
        }

        return [
            'stay_days' => $stayDays,
            'extra_days' => $extraDays,
            'custom_return_date' => $customRet,
        ];
    }

    /**
     * Store a newly created passenger booking.
     */
    public function store(Request $request)
    {
        $shopId = current_shop_id() ?? auth()->user()->shop_id;
        $shopId = current_shop_id();
        if (!$shopId) {
            return redirect()->back()->with('error', __('Active shop context not found.'));
        }

        // Support both multiple seats (seat_numbers) and single seat (seat_number)
        $rawSeats = $request->input('seat_numbers') ?: $request->input('seat_number');
        $seatNumbers = [];
        if (is_array($rawSeats)) {
            $seatNumbers = array_filter(array_map('intval', $rawSeats));
        } elseif (is_string($rawSeats)) {
            $seatNumbers = array_filter(array_map('intval', explode(',', $rawSeats)));
        } elseif (is_numeric($rawSeats)) {
            $seatNumbers = [(int) $rawSeats];
        }

        $seatNumbers = array_values(array_unique($seatNumbers));
        sort($seatNumbers);

        if (empty($seatNumbers)) {
            return redirect()->back()
                ->withInput()
                ->with('error', __('Please select at least one available seat on the bus.'));
        }

        $validated = $request->validate([
            'travel_trip_id' => 'required|exists:travel_trips,id',
            'passenger_name' => 'required|string|max:255',
            'passenger_phone' => 'required|string|max:50',
            'passenger_id_number' => 'nullable|string|max:50',
            'passenger_gender' => 'required|in:male,female',
            'passenger_nationality' => 'nullable|string|max:50',
            'pickup_location' => 'nullable|string|max:150',
            'dropoff_location' => 'nullable|string|max:150',
            'return_dropoff_location' => 'nullable|string|max:150',
            'journey_type' => 'required|in:round_trip,one_way',
            'one_way_direction' => 'nullable|in:outbound,return',
            'stay_days' => 'nullable|integer|min:1|max:90',
            'extra_days' => 'nullable|integer|min:0|max:90',
            'custom_return_date' => 'nullable|date',
            'employee_id' => 'nullable|exists:employees,id',
            'salesman_name' => 'nullable|string|max:100',
            'salesman_phone' => 'nullable|string|max:50',
            'package_type' => 'required|in:with_hotel,without_hotel',
            'hotel_name' => 'nullable|string|max:255',
            'hotel_address' => 'nullable|string|max:255',
            'hotel_city' => 'nullable|string|max:100',
            'room_type' => 'nullable|string|max:50',
            'nights_count' => 'nullable|integer|min:0',
            'makkah_nights' => 'nullable|integer|min:0',
            'madinah_nights' => 'nullable|integer|min:0',
            'travel_fare' => 'required|numeric|min:0',
            'hotel_expense' => 'nullable|numeric|min:0',
            'extra_charges' => 'nullable|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'tax_amount' => 'nullable|numeric|min:0',
            'paid_amount' => 'nullable|numeric|min:0',
            'payment_method' => 'required|string|max:50',
            'customer_id' => 'nullable|exists:customers,id',
            'generate_invoice' => 'nullable|boolean',
            'notes' => 'nullable|string',
        ]);

        // Security check: salesman assignment & pickup location permissions
        $canAssignSalesman = auth()->user()->hasPermission('travel_bookings_assign_salesman');
        $canChangePickup = auth()->user()->hasPermission('travel_bookings_change_pickup');
        $isAdmin = auth()->user()->isSuperAdmin() || auth()->user()->isAdmin() || $canChangePickup;
        $currentEmp = \App\Models\Employee::where('user_id', auth()->id())->first();

        if (!$canAssignSalesman) {
            $validated['employee_id'] = $currentEmp?->id;
            $validated['salesman_name'] = $currentEmp?->name ?: auth()->user()->name;
            $validated['salesman_phone'] = $currentEmp?->phone ?: (auth()->user()?->phone ?: null);
        } else {
            if (!empty($validated['employee_id'])) {
                $assignedEmp = \App\Models\Employee::with('user')->find($validated['employee_id']);
                if ($assignedEmp) {
                    $validated['salesman_name'] = !empty($validated['salesman_name']) ? $validated['salesman_name'] : $assignedEmp->name;
                    $validated['salesman_phone'] = !empty($validated['salesman_phone'])
                        ? $validated['salesman_phone']
                        : ($assignedEmp->phone ?: ($assignedEmp->user?->phone ?: null));
                }
            } else {
                $validated['employee_id'] = null;
                $validated['salesman_name'] = !empty($validated['salesman_name']) ? $validated['salesman_name'] : auth()->user()->name;
                $validated['salesman_phone'] = !empty($validated['salesman_phone'])
                    ? $validated['salesman_phone']
                    : ($currentEmp?->phone ?: (auth()->user()?->phone ?: null));
            }
        }

        if (!$canChangePickup) {
            $defaultPickupLoc = $currentEmp?->name ?: (auth()->user()?->name ?: (current_shop()?->name ?? 'Office'));
            $validated['pickup_location'] = $defaultPickupLoc;
        }

        $trip = TravelTrip::forCurrentShop()->findOrFail($validated['travel_trip_id']);

        if ($trip->isPastTrip()) {
            return redirect()->back()
                ->withInput()
                ->with('error', __('Cannot book seats on trip :code because it has already departed or ended on :date. Booking is locked. / لا يمكن حجز مقاعد لأن الرحلة :code غادرت بتاريخ :date وتم إغلاق الحجز.', [
                    'code' => $trip->trip_code,
                    'date' => $trip->departure_date ? $trip->departure_date->format('d M Y') : '',
                ]));
        }

        $stayData = $this->resolveStayDuration($validated, $trip);
        $validated['stay_days'] = $stayData['stay_days'];
        $validated['extra_days'] = $stayData['extra_days'];
        $validated['custom_return_date'] = $stayData['custom_return_date'];

        // 1. Strict anti-collision check: prevent double booking of ANY selected seat on this trip
        $collisions = TravelBooking::where('travel_trip_id', $trip->id)
            ->whereIn('seat_number', $seatNumbers)
            ->where('booking_status', 'confirmed')
            ->get();

        if ($collisions->isNotEmpty()) {
            $taken = $collisions->map(fn($c) => "#{$c->seat_number} ({$c->passenger_name})")->join(', ');
            return redirect()->back()
                ->withInput()
                ->with('error', __("Selected seats (:seats) are already booked. Please choose other seats.", [
                    'seats' => $taken,
                ]));
        }

        // 2. Calculate Financial Totals
        $seatsCount = count($seatNumbers);
        $totalTravelFare = (float) $validated['travel_fare'];
        $totalHotelExpense = $validated['package_type'] === 'with_hotel' ? (float) ($validated['hotel_expense'] ?? 0) : 0.00;
        $totalExtraCharges = (float) ($validated['extra_charges'] ?? 0);
        $totalDiscount = (float) ($validated['discount'] ?? 0);
        $totalTaxAmount = (float) ($validated['tax_amount'] ?? 0);

        $totalAmount = max(0, ($totalTravelFare + $totalHotelExpense + $totalExtraCharges - $totalDiscount + $totalTaxAmount));
        $paidAmount = min($totalAmount, (float) ($validated['paid_amount'] ?? 0));
        $balanceDue = max(0, $totalAmount - $paidAmount);

        $paymentStatus = 'unpaid';
        if ($balanceDue == 0 && $totalAmount > 0) {
            $paymentStatus = 'paid';
        } elseif ($paidAmount > 0) {
            $paymentStatus = 'partial';
        }

        $passengersInput = $request->input('passengers', []);

        try {
            $firstBooking = DB::transaction(function () use ($validated, $trip, $seatNumbers, $seatsCount, $shopId, $totalTravelFare, $totalHotelExpense, $totalExtraCharges, $totalDiscount, $totalTaxAmount, $totalAmount, $paidAmount, $balanceDue, $paymentStatus, $request, $passengersInput, $isAdmin) {
                // Strict concurrency anti-collision check inside transaction with lockForUpdate to prevent race condition across counters
                $collision = TravelBooking::where('travel_trip_id', $trip->id)
                    ->whereIn('seat_number', $seatNumbers)
                    ->where('booking_status', 'confirmed')
                    ->lockForUpdate()
                    ->get();

                if ($collision->isNotEmpty()) {
                    $taken = $collision->map(fn($c) => "#{$c->seat_number} ({$c->passenger_name})")->join(', ');
                    throw new \Exception(__("Selected seat(s) (:seats) were just booked by another counter/office. Please choose available seats.", [
                        'seats' => $taken,
                    ]));
                }

                // Auto-create Customer in CRM if not found
                $customerId = $validated['customer_id'] ?? null;
                if (!$customerId) {
                    $existingCust = Customer::where('shop_id', $shopId)
                        ->where(function ($q) use ($validated) {
                            $q->where('phone', $validated['passenger_phone']);
                            if (!empty($validated['passenger_id_number'])) {
                                $q->orWhere('tax_id', $validated['passenger_id_number']);
                            }
                        })->first();

                    if ($existingCust) {
                        $customerId = $existingCust->id;
                    } else {
                        $newCust = Customer::create([
                            'shop_id' => $shopId,
                            'name' => $validated['passenger_name'],
                            'phone' => $validated['passenger_phone'],
                            'tax_id' => $validated['passenger_id_number'] ?? null,
                            'city' => $trip->departure_city,
                            'country' => 'Saudi Arabia',
                            'is_active' => true,
                        ]);
                        $customerId = $newCust->id;
                    }
                }

                // Shared unique Booking Reference for this entire group reservation
                $sharedBookingRef = TravelBooking::generateReference($shopId);
                $invoiceId = null;

                // Optional: Generate ONE official consolidated invoice for all selected seats
                if ($request->boolean('generate_invoice') && shop_has_module('invoices')) {
                    $shop = $trip->shop;
                    $invPrefix = $shop->invoice_prefix ?: 'INV-';
                    $invNumber = $invPrefix . travel_now()->format('Ymd') . '-' . substr(md5(uniqid()), 0, 5);

                    $invoice = Invoice::create([
                        'shop_id' => $shopId,
                        'customer_id' => $customerId,
                        'invoice_number' => $invNumber,
                        'invoice_date' => travel_now(),
                        'due_date' => $trip->departure_date,
                        'sub_total' => $totalTravelFare + $totalHotelExpense + $totalExtraCharges,
                        'discount' => $totalDiscount,
                        'tax_amount' => $totalTaxAmount,
                        'grand_total' => $totalAmount,
                        'paid_amount' => $paidAmount,
                        'balance_due' => $balanceDue,
                        'status' => $paymentStatus === 'paid' ? 'Paid' : ($paidAmount > 0 ? 'Partially Paid' : 'Unpaid'),
                        'payment_method' => $validated['payment_method'],
                        'notes' => "Umrah Bus Ticket - Seats: #" . implode(', #', $seatNumbers) . " ({$trip->title})",
                    ]);

                    // Item lines for each seat with specific passenger name if provided
                    $perSeatFare = round($totalTravelFare / $seatsCount, 2);
                    foreach ($seatNumbers as $idx => $sNum) {
                        $sPass = $passengersInput[$sNum] ?? [];
                        $sName = !empty($sPass['name']) ? trim($sPass['name']) : ($idx === 0 ? $validated['passenger_name'] : $validated['passenger_name'] . ' (' . __('Seat') . ' #' . $sNum . ')');
                        InvoiceItem::create([
                            'invoice_id' => $invoice->id,
                            'description' => "Seat #{$sNum} - {$sName} - {$trip->bus_name} ({$trip->departure_city} to {$trip->destination_city})",
                            'quantity' => 1,
                            'unit_price' => $perSeatFare,
                            'total' => $perSeatFare,
                        ]);
                    }

                    // Item: Hotel Accommodation (if applicable)
                    if ($totalHotelExpense > 0) {
                        $roomLabel = TravelBooking::roomTypes()[$validated['room_type'] ?? 'quad_sharing']['label'] ?? ucfirst(str_replace('_', ' ', $validated['room_type'] ?? 'quad_sharing'));
                        InvoiceItem::create([
                            'invoice_id' => $invoice->id,
                            'description' => "Hotel Accommodation: " . ($validated['hotel_name'] ?: ($trip->hotel_name ?: 'Designated Hotel')) . " (" . $roomLabel . ")",
                            'quantity' => 1,
                            'unit_price' => $totalHotelExpense,
                            'total' => $totalHotelExpense,
                        ]);
                    }

                    if ($totalExtraCharges > 0) {
                        InvoiceItem::create([
                            'invoice_id' => $invoice->id,
                            'description' => "Extra Charges & Service Fees",
                            'quantity' => 1,
                            'unit_price' => $totalExtraCharges,
                            'total' => $totalExtraCharges,
                        ]);
                    }

                    $invoiceId = $invoice->id;
                }

                // Create individual confirmed TravelBooking records for each seat
                // Distribute financial totals cleanly across seats so sums equal totals exactly
                $createdBookings = [];
                $accumFare = 0;
                $accumHotel = 0;
                $accumExtra = 0;
                $accumDisc = 0;
                $accumTax = 0;
                $accumTotal = 0;
                $accumPaid = 0;
                $accumBal = 0;

                $mkNights = isset($validated['makkah_nights']) ? (int) $validated['makkah_nights'] : 0;
                $mdNights = isset($validated['madinah_nights']) ? (int) $validated['madinah_nights'] : 0;
                $totNights = isset($validated['nights_count']) ? (int) $validated['nights_count'] : 0;
                if ($mkNights > 0 || $mdNights > 0) {
                    $totNights = max($totNights, ($mkNights + $mdNights));
                }
                $hCity = $validated['hotel_city'] ?? null;
                if ($mkNights > 0 && $mdNights > 0) {
                    $hCity = 'Makkah & Madinah';
                } elseif ($mdNights > 0 && $mkNights === 0) {
                    $hCity = 'Madinah';
                } elseif ($mkNights > 0 && $mdNights === 0) {
                    $hCity = 'Makkah';
                } else {
                    $hCity = $hCity ?: 'Makkah';
                }

                foreach ($seatNumbers as $idx => $sNum) {
                    $isLast = ($idx === $seatsCount - 1);

                    $sFare = $isLast ? ($totalTravelFare - $accumFare) : round($totalTravelFare / $seatsCount, 2);
                    $sHotel = $isLast ? ($totalHotelExpense - $accumHotel) : round($totalHotelExpense / $seatsCount, 2);
                    $sExtra = $isLast ? ($totalExtraCharges - $accumExtra) : round($totalExtraCharges / $seatsCount, 2);
                    $sDisc = $isLast ? ($totalDiscount - $accumDisc) : round($totalDiscount / $seatsCount, 2);
                    $sTax = $isLast ? ($totalTaxAmount - $accumTax) : round($totalTaxAmount / $seatsCount, 2);
                    $sTotal = $isLast ? ($totalAmount - $accumTotal) : round($totalAmount / $seatsCount, 2);
                    $sPaid = $isLast ? ($paidAmount - $accumPaid) : round($paidAmount / $seatsCount, 2);
                    $sBal = $isLast ? ($balanceDue - $accumBal) : round($balanceDue / $seatsCount, 2);

                    $accumFare += $sFare;
                    $accumHotel += $sHotel;
                    $accumExtra += $sExtra;
                    $accumDisc += $sDisc;
                    $accumTax += $sTax;
                    $accumTotal += $sTotal;
                    $accumPaid += $sPaid;
                    $accumBal += $sBal;

                    // Seat specific passenger details
                    $seatPassenger = $passengersInput[$sNum] ?? [];
                    $pDrop = !empty($seatPassenger['dropoff_location']) ? trim($seatPassenger['dropoff_location']) : ($validated['dropoff_location'] ?? null);
                    $pRetDrop = !empty($seatPassenger['return_dropoff_location']) ? trim($seatPassenger['return_dropoff_location']) : ($validated['return_dropoff_location'] ?? null);
                    if (!$isAdmin) {
                        $pLoc = $validated['pickup_location'];
                    } else {
                        $pLoc = !empty($seatPassenger['pickup_location']) ? trim($seatPassenger['pickup_location']) : ($validated['pickup_location'] ?? null);
                    }
                    if ($idx === 0) {
                        $pName = !empty($seatPassenger['name']) ? trim($seatPassenger['name']) : $validated['passenger_name'];
                        $pGender = !empty($seatPassenger['gender']) ? $seatPassenger['gender'] : $validated['passenger_gender'];
                        $pIdNum = !empty($seatPassenger['id_number']) ? trim($seatPassenger['id_number']) : ($validated['passenger_id_number'] ?? null);
                        $pNat = !empty($seatPassenger['nationality']) ? trim($seatPassenger['nationality']) : ($validated['passenger_nationality'] ?? null);
                    } else {
                        $pName = !empty($seatPassenger['name']) ? trim($seatPassenger['name']) : ($validated['passenger_name'] . ' (' . __('Seat') . ' #' . $sNum . ')');
                        $pGender = !empty($seatPassenger['gender']) ? $seatPassenger['gender'] : $validated['passenger_gender'];
                        $pIdNum = !empty($seatPassenger['id_number']) ? trim($seatPassenger['id_number']) : null;
                        $pNat = !empty($seatPassenger['nationality']) ? trim($seatPassenger['nationality']) : ($validated['passenger_nationality'] ?? null);
                    }

                    $createdBookings[] = TravelBooking::create([
                        'shop_id' => $shopId,
                        'travel_trip_id' => $trip->id,
                        'customer_id' => $customerId,
                        'booking_reference' => $sharedBookingRef,
                        'passenger_name' => $pName,
                        'passenger_phone' => $validated['passenger_phone'],
                        'passenger_id_number' => $pIdNum,
                        'passenger_gender' => $pGender,
                        'passenger_nationality' => $pNat,
                        'pickup_location' => $pLoc,
                        'dropoff_location' => $pDrop,
                        'return_dropoff_location' => $pRetDrop,
                        'journey_type' => $validated['journey_type'] ?? 'round_trip',
                        'one_way_direction' => ($validated['journey_type'] ?? 'round_trip') === 'one_way' ? ($validated['one_way_direction'] ?? 'outbound') : null,
                        'stay_days' => $validated['stay_days'],
                        'extra_days' => $validated['extra_days'],
                        'custom_return_date' => $validated['custom_return_date'],
                        'employee_id' => $validated['employee_id'] ?? null,
                        'salesman_name' => $validated['salesman_name'] ?? null,
                        'salesman_phone' => $validated['salesman_phone'] ?? null,
                        'seat_number' => $sNum,
                        'seat_class' => $trip->getSeatClass((int) $sNum),
                        'package_type' => $validated['package_type'],
                        'hotel_name' => $validated['package_type'] === 'with_hotel' ? (($validated['hotel_name'] ?? null) ?: $trip->hotel_name) : null,
                        'hotel_address' => $validated['package_type'] === 'with_hotel' ? (($validated['hotel_address'] ?? null) ?: $trip->hotel_address) : null,
                        'hotel_city' => $validated['package_type'] === 'with_hotel' ? $hCity : null,
                        'room_type' => $validated['package_type'] === 'with_hotel' ? (($validated['room_type'] ?? null) ?: 'share_room') : null,
                        'nights_count' => $validated['package_type'] === 'with_hotel' ? $totNights : null,
                        'makkah_nights' => $validated['package_type'] === 'with_hotel' ? $mkNights : null,
                        'madinah_nights' => $validated['package_type'] === 'with_hotel' ? $mdNights : null,
                        'travel_fare' => $sFare,
                        'hotel_expense' => $sHotel,
                        'extra_charges' => $sExtra,
                        'discount' => $sDisc,
                        'tax_amount' => $sTax,
                        'total_amount' => $sTotal,
                        'paid_amount' => $sPaid,
                        'balance_due' => $sBal,
                        'payment_status' => $paymentStatus,
                        'payment_method' => $validated['payment_method'],
                        'booking_status' => 'confirmed',
                        'invoice_id' => $invoiceId,
                        'notes' => $validated['notes'] ?? null,
                        'created_by' => auth()->id(),
                    ]);
                }

                return $createdBookings[0];
            });
        } catch (\Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', $e->getMessage());
        }

        $seatsList = implode(', #', $seatNumbers);
        return redirect()->route('travel.bookings.voucher', $firstBooking->id)
            ->with('success', __('Seats (:seats) successfully booked under reference :ref!', [
                'seats' => $seatsList,
                'ref' => $firstBooking->booking_reference,
            ]));
    }

    /**
     * Display the specified booking voucher.
     */
    public function show($id)
    {
        $booking = $this->applyEmployeeScope(TravelBooking::forCurrentShop()->with(['trip', 'customer', 'invoice']))
            ->findOrFail($id);

        $groupBookings = TravelBooking::where('booking_reference', $booking->booking_reference)
            ->where('travel_trip_id', $booking->travel_trip_id)
            ->where('booking_status', 'confirmed')
            ->orderBy('seat_number')
            ->get();

        return view('travel.bookings.show', compact('booking', 'groupBookings'));
    }

    /**
     * Printable Boarding Pass / Ticket Voucher.
     */
    public function printVoucher($id)
    {
        if (request()->has('lang') && in_array(request('lang'), ['ar', 'en'])) {
            app()->setLocale(request('lang'));
        }

        $booking = $this->applyEmployeeScope(TravelBooking::forCurrentShop()->with(['trip', 'customer', 'shop.setting', 'invoice', 'employee.user', 'creator.employee']))
            ->findOrFail($id);

        $groupBookings = TravelBooking::where('booking_reference', $booking->booking_reference)
            ->where('travel_trip_id', $booking->travel_trip_id)
            ->where('booking_status', 'confirmed')
            ->orderBy('seat_number')
            ->get();

        return view('travel.bookings.voucher', compact('booking', 'groupBookings'));
    }

    /**
     * Download A5 PDF Boarding Pass / Ticket Invoice.
     */
    public function downloadPdf($id)
    {
        if (request()->has('lang') && in_array(request('lang'), ['ar', 'en'])) {
            app()->setLocale(request('lang'));
        }

        $booking = $this->applyEmployeeScope(TravelBooking::forCurrentShop()->with(['trip', 'customer', 'shop.setting', 'invoice', 'employee.user', 'creator.employee']))
            ->findOrFail($id);

        $groupBookings = TravelBooking::where('booking_reference', $booking->booking_reference)
            ->where('travel_trip_id', $booking->travel_trip_id)
            ->where('booking_status', 'confirmed')
            ->orderBy('seat_number')
            ->get();

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4', // A4 Portrait (1 ticket at top of A4 sheet)
            'margin_left' => 6,
            'margin_right' => 6,
            'margin_top' => 14,
            'margin_bottom' => 5,
            'default_font' => 'amiri',
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'useSubstitutions' => false,
            'tempDir' => storage_path('temp'),
        ]);

        if (app()->getLocale() === 'ar') {
            $mpdf->SetDirectionality('rtl');
        }

        $html = view('travel.bookings.pdf', compact('booking', 'groupBookings'))->render();
        $mpdf->WriteHTML($html);

        $filename = 'Ticket_' . $booking->booking_reference . '.pdf';
        return response($mpdf->Output('', 'S'))
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="' . $filename . '"');
    }

    /**
     * Compute normalized paid amount, balance due, and payment status.
     */
    private function computePaymentMetrics(float $totalAmount, float $paidAmount): array
    {
        $total = max(0.0, round($totalAmount, 2));
        $paid = min($total, max(0.0, round($paidAmount, 2)));
        $due = max(0.0, round($total - $paid, 2));

        $status = 'unpaid';
        if ($due <= 0.009 && $total > 0) {
            $status = 'paid';
            $due = 0.0;
        } elseif ($paid > 0) {
            $status = 'partial';
        }

        return [
            'total_amount' => $total,
            'paid_amount' => $paid,
            'balance_due' => $due,
            'payment_status' => $status,
        ];
    }

    /**
     * Sync linked Invoice totals and payment status across all confirmed seats sharing it.
     */
    private function syncLinkedInvoice(?int $invoiceId, string $paymentMethod): void
    {
        if (!$invoiceId) {
            return;
        }
        $invoice = Invoice::find($invoiceId);
        if (!$invoice) {
            return;
        }

        $linkedBookings = TravelBooking::where('invoice_id', $invoiceId)
            ->where('booking_status', 'confirmed')
            ->get();

        if ($linkedBookings->isEmpty()) {
            return;
        }

        $total = (float) $linkedBookings->sum('total_amount');
        $paid = (float) $linkedBookings->sum('paid_amount');
        $due = max(0.0, round($total - $paid, 2));
        $invStatus = $due <= 0.009 && $total > 0 ? 'Paid' : ($paid > 0 ? 'Partially Paid' : 'Unpaid');

        $invoice->update([
            'grand_total' => $total,
            'amount_paid' => $paid,
            'balance_due' => $due,
            'status' => $invStatus,
        ]);
    }

    /**
     * Show form for editing passenger booking (payment-only mode when trip has departed).
     */
    public function edit($id)
    {
        $booking = $this->applyEmployeeScope(TravelBooking::forCurrentShop()->with('trip'))->findOrFail($id);
        $isPastTrip = (bool) ($booking->trip && $booking->trip->isPastTrip());

        $trips = TravelTrip::forCurrentShop()
            ->activeUpcoming()
            ->orderByRaw("CASE WHEN departure_date IS NULL THEN 1 ELSE 0 END, departure_date ASC, id ASC")
            ->get();

        if ($booking->trip && !$trips->contains('id', $booking->trip->id)) {
            $trips->prepend($booking->trip);
        }
        $employees = \App\Models\Employee::orderBy('name')->get();

        $canChangePickup = auth()->user()->hasPermission('travel_bookings_change_pickup');
        $canAssignSalesman = auth()->user()->hasPermission('travel_bookings_assign_salesman');
        $isAdmin = $canChangePickup || $canAssignSalesman;

        return view('travel.bookings.edit', compact('booking', 'trips', 'employees', 'isAdmin', 'canChangePickup', 'canAssignSalesman', 'isPastTrip'));
    }

    /**
     * Update passenger booking (for departed trips, strictly allow payment & notes updates only).
     */
    public function update(Request $request, $id)
    {
        $booking = $this->applyEmployeeScope(TravelBooking::forCurrentShop()->with('trip'))->findOrFail($id);

        if ($booking->trip && $booking->trip->isPastTrip()) {
            $payValidated = $request->validate([
                'paid_amount' => 'required|numeric|min:0',
                'payment_method' => 'required|string|max:50',
                'notes' => 'nullable|string',
            ]);

            $metrics = $this->computePaymentMetrics((float) $booking->total_amount, (float) $payValidated['paid_amount']);
            $booking->update([
                'paid_amount' => $metrics['paid_amount'],
                'balance_due' => $metrics['balance_due'],
                'payment_status' => $metrics['payment_status'],
                'payment_method' => $payValidated['payment_method'],
                'notes' => array_key_exists('notes', $payValidated) ? $payValidated['notes'] : $booking->notes,
            ]);

            $this->syncLinkedInvoice($booking->invoice_id, $payValidated['payment_method']);

            return redirect()->route('travel.bookings.show', $booking->id)
                ->with('success', __('Payment updated successfully! Remaining balance: :due', [
                    'due' => format_currency($metrics['balance_due']),
                ]));
        }

        $validated = $request->validate([
            'seat_number' => 'required|integer|min:1|max:100',
            'passenger_name' => 'required|string|max:255',
            'passenger_phone' => 'required|string|max:50',
            'passenger_id_number' => 'nullable|string|max:50',
            'passenger_gender' => 'required|in:male,female',
            'passenger_nationality' => 'nullable|string|max:50',
            'pickup_location' => 'nullable|string|max:150',
            'dropoff_location' => 'nullable|string|max:150',
            'return_dropoff_location' => 'nullable|string|max:150',
            'journey_type' => 'required|in:round_trip,one_way',
            'one_way_direction' => 'nullable|in:outbound,return',
            'stay_days' => 'nullable|integer|min:1|max:90',
            'extra_days' => 'nullable|integer|min:0|max:90',
            'custom_return_date' => 'nullable|date',
            'employee_id' => 'nullable|exists:employees,id',
            'salesman_name' => 'nullable|string|max:100',
            'salesman_phone' => 'nullable|string|max:50',
            'package_type' => 'required|in:with_hotel,without_hotel',
            'hotel_name' => 'nullable|string|max:255',
            'hotel_address' => 'nullable|string|max:255',
            'hotel_city' => 'nullable|string|max:100',
            'room_type' => 'nullable|string|max:50',
            'nights_count' => 'nullable|integer|min:0',
            'makkah_nights' => 'nullable|integer|min:0',
            'madinah_nights' => 'nullable|integer|min:0',
            'travel_fare' => 'required|numeric|min:0',
            'hotel_expense' => 'nullable|numeric|min:0',
            'extra_charges' => 'nullable|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'tax_amount' => 'nullable|numeric|min:0',
            'paid_amount' => 'nullable|numeric|min:0',
            'payment_method' => 'required|string|max:50',
            'booking_status' => 'required|in:confirmed,cancelled',
            'notes' => 'nullable|string',
        ]);

        $canAssignSalesman = auth()->user()->hasPermission('travel_bookings_assign_salesman');
        $canChangePickup = auth()->user()->hasPermission('travel_bookings_change_pickup');

        if (!$canAssignSalesman) {
            $validated['employee_id'] = $booking->employee_id;
            $validated['salesman_name'] = $booking->salesman_name;
            $validated['salesman_phone'] = $booking->salesman_phone ?: ($booking->employee?->phone ?: ($booking->employee?->user?->phone ?: (auth()->user()?->phone ?: null)));
        } else {
            if (!empty($validated['employee_id'])) {
                $assignedEmp = \App\Models\Employee::with('user')->find($validated['employee_id']);
                if ($assignedEmp) {
                    $validated['salesman_name'] = !empty($validated['salesman_name']) ? $validated['salesman_name'] : $assignedEmp->name;
                    $validated['salesman_phone'] = !empty($validated['salesman_phone'])
                        ? $validated['salesman_phone']
                        : ($assignedEmp->phone ?: ($assignedEmp->user?->phone ?: null));
                }
            } else {
                $validated['employee_id'] = null;
                $validated['salesman_name'] = !empty($validated['salesman_name']) ? $validated['salesman_name'] : auth()->user()->name;
                $validated['salesman_phone'] = !empty($validated['salesman_phone']) ? $validated['salesman_phone'] : (auth()->user()?->phone ?: null);
            }
        }

        if (!$canChangePickup) {
            $validated['pickup_location'] = $booking->pickup_location;
        }

        // Security check: Only Supervisor or Admin can cancel a confirmed booking
        if ($booking->booking_status === 'confirmed' && $validated['booking_status'] === 'cancelled' && !auth()->user()->hasPermission('travel_bookings_cancel')) {
            $validated['booking_status'] = 'confirmed';
        }

        $newSeat = (int) $validated['seat_number'];

        // If seat changed, ensure target seat is free
        if ($newSeat !== (int) $booking->seat_number && $validated['booking_status'] === 'confirmed') {
            $conflict = TravelBooking::where('travel_trip_id', $booking->travel_trip_id)
                ->where('seat_number', $newSeat)
                ->where('booking_status', 'confirmed')
                ->where('id', '!=', $booking->id)
                ->first();

            if ($conflict) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', __("Seat #:seat is already booked by :name! Please choose another seat.", [
                        'seat' => $newSeat,
                        'name' => $conflict->passenger_name,
                    ]));
            }
        }

        $travelFare = (float) $validated['travel_fare'];
        $hotelExpense = $validated['package_type'] === 'with_hotel' ? (float) ($validated['hotel_expense'] ?? 0) : 0.00;
        $extraCharges = (float) ($validated['extra_charges'] ?? 0);
        $discount = (float) ($validated['discount'] ?? 0);
        $taxAmount = (float) ($validated['tax_amount'] ?? 0);

        $totalAmount = max(0, ($travelFare + $hotelExpense + $extraCharges - $discount + $taxAmount));
        $paidAmount = min($totalAmount, (float) ($validated['paid_amount'] ?? 0));
        $balanceDue = max(0, $totalAmount - $paidAmount);

        $paymentStatus = 'unpaid';
        if ($balanceDue == 0 && $totalAmount > 0) {
            $paymentStatus = 'paid';
        } elseif ($paidAmount > 0) {
            $paymentStatus = 'partial';
        }

        $validated['hotel_expense'] = $hotelExpense;
        $validated['total_amount'] = $totalAmount;
        $validated['paid_amount'] = $paidAmount;
        $validated['balance_due'] = $balanceDue;
        $validated['payment_status'] = $paymentStatus;

        if ($validated['package_type'] === 'with_hotel') {
            $mkNights = isset($validated['makkah_nights']) ? (int) $validated['makkah_nights'] : ($booking->makkah_nights ?? 0);
            $mdNights = isset($validated['madinah_nights']) ? (int) $validated['madinah_nights'] : ($booking->madinah_nights ?? 0);
            $totNights = isset($validated['nights_count']) ? (int) $validated['nights_count'] : ($booking->nights_count ?? 0);
            if ($mkNights > 0 || $mdNights > 0) {
                $totNights = max($totNights, ($mkNights + $mdNights));
            }
            $hCity = $validated['hotel_city'] ?? $booking->hotel_city ?? null;
            if ($mkNights > 0 && $mdNights > 0) {
                $hCity = 'Makkah & Madinah';
            } elseif ($mdNights > 0 && $mkNights === 0) {
                $hCity = 'Madinah';
            } elseif ($mkNights > 0 && $mdNights === 0) {
                $hCity = 'Makkah';
            } else {
                $hCity = $hCity ?: 'Makkah';
            }
            $validated['nights_count'] = $totNights;
            $validated['makkah_nights'] = $mkNights;
            $validated['madinah_nights'] = $mdNights;
            $validated['hotel_city'] = $hCity;
            $validated['hotel_address'] = $validated['hotel_address'] ?? $booking->hotel_address ?? $booking->trip?->hotel_address;
            $validated['room_type'] = $validated['room_type'] ?? $booking->room_type ?? 'share_room';
        } else {
            $validated['nights_count'] = null;
            $validated['makkah_nights'] = null;
            $validated['madinah_nights'] = null;
            $validated['hotel_name'] = null;
            $validated['hotel_address'] = null;
            $validated['hotel_city'] = null;
            $validated['room_type'] = null;
        }

        $stayData = $this->resolveStayDuration($validated, $booking->trip);
        $validated['stay_days'] = $stayData['stay_days'];
        $validated['extra_days'] = $stayData['extra_days'];
        $validated['custom_return_date'] = $stayData['custom_return_date'];
        if (($validated['journey_type'] ?? 'round_trip') !== 'one_way') {
            $validated['one_way_direction'] = null;
        }

        $booking->update($validated);

        $this->syncLinkedInvoice($booking->invoice_id, $validated['payment_method']);

        return redirect()->route('travel.bookings.show', $booking->id)
            ->with('success', __('Booking updated successfully!'));
    }

    /**
     * Collect pending balance payment on an active or departed trip booking.
     */
    public function collectPayment(Request $request, $id)
    {
        $booking = $this->applyEmployeeScope(TravelBooking::forCurrentShop()->with('trip'))->findOrFail($id);

        if ($booking->booking_status !== 'confirmed') {
            return redirect()->back()->with('error', __('Cannot collect payment for a cancelled booking.'));
        }

        $validated = $request->validate([
            'receive_amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|string|max:50',
        ]);

        $groupBookings = $this->applyEmployeeScope(
            TravelBooking::forCurrentShop()
                ->where('booking_reference', $booking->booking_reference)
                ->where('travel_trip_id', $booking->travel_trip_id)
                ->where('booking_status', 'confirmed')
                ->orderByRaw('CASE WHEN id = ? THEN 0 ELSE 1 END, id ASC', [$booking->id])
        )->get();

        if ($groupBookings->isEmpty()) {
            $groupBookings = collect([$booking]);
        }

        $remainingToApply = (float) $validated['receive_amount'];
        $appliedTotal = 0.0;
        $invoiceIds = [];

        DB::transaction(function () use ($groupBookings, &$remainingToApply, &$appliedTotal, &$invoiceIds, $validated) {
            foreach ($groupBookings as $seatBooking) {
                if ($remainingToApply <= 0.009) {
                    break;
                }
                $seatDue = max(0.0, (float) $seatBooking->balance_due);
                if ($seatDue <= 0.009) {
                    continue;
                }

                $applyHere = min($seatDue, $remainingToApply);
                $newPaid = (float) $seatBooking->paid_amount + $applyHere;
                $metrics = $this->computePaymentMetrics((float) $seatBooking->total_amount, $newPaid);

                $seatBooking->update([
                    'paid_amount' => $metrics['paid_amount'],
                    'balance_due' => $metrics['balance_due'],
                    'payment_status' => $metrics['payment_status'],
                    'payment_method' => $validated['payment_method'],
                ]);

                if ($seatBooking->invoice_id) {
                    $invoiceIds[$seatBooking->invoice_id] = true;
                }

                $remainingToApply -= $applyHere;
                $appliedTotal += $applyHere;
            }

            foreach (array_keys($invoiceIds) as $invId) {
                $this->syncLinkedInvoice((int) $invId, $validated['payment_method']);
            }
        });

        if ($appliedTotal <= 0) {
            return redirect()->route('travel.bookings.show', $booking->id)
                ->with('info', __('No pending balance remaining on this booking.'));
        }

        $newRemaining = (float) $groupBookings->fresh()->sum('balance_due');

        return redirect()->route('travel.bookings.show', $booking->id)
            ->with('success', __('Payment of :paid collected successfully! Remaining balance: :due', [
                'paid' => format_currency($appliedTotal),
                'due' => format_currency($newRemaining),
            ]));
    }

    /**
     * Cancel booking and release seat.
     */
    public function cancel($id)
    {
        if (!auth()->user()->hasPermission('travel_bookings_cancel')) {
            $msg = __('Unauthorized action. Ticket cancellation is strictly restricted to Supervisor and Admin. / غير مصرح. إلغاء التذاكر محصور بالمشرف والإدارة فقط.');
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 403);
            }
            return redirect()->back()->with('error', $msg);
        }

        $booking = $this->applyEmployeeScope(TravelBooking::forCurrentShop()->with('trip'))->findOrFail($id);

        if ($booking->trip && $booking->trip->isPastTrip()) {
            $msg = __('Cannot cancel booking (:ref). The trip has already departed and records are locked. / لا يمكن إلغاء الحجز :ref لأن الرحلة غادرت وسجلاتها مقفلة.', [
                'ref' => $booking->booking_reference,
            ]);
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return redirect()->back()->with('error', $msg);
        }

        $booking->update(['booking_status' => 'cancelled']);

        $msg = __('Booking :ref cancelled. Seat #:seat is now available for other passengers.', [
            'ref' => $booking->booking_reference,
            'seat' => $booking->seat_number,
        ]);

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
            ]);
        }

        return redirect()->back()->with('success', $msg);
    }

    /**
     * Delete booking.
     */
    public function destroy($id)
    {
        if (!auth()->user()->hasPermission('travel_bookings_delete')) {
            return redirect()->back()->with('error', __('Unauthorized action. You do not have permission to delete bookings.'));
        }

        $booking = $this->applyEmployeeScope(TravelBooking::forCurrentShop()->with('trip'))->findOrFail($id);

        if ($booking->trip && $booking->trip->isPastTrip()) {
            return redirect()->back()->with('error', __('Cannot delete booking (:ref). The trip has already departed and records are archived. / لا يمكن حذف الحجز :ref لأن الرحلة قد غادرت وسجلاتها مؤرشفة.', [
                'ref' => $booking->booking_reference,
            ]));
        }
        $booking->delete();

        return redirect()->route('travel.bookings.index')
            ->with('success', __('Booking record deleted successfully.'));
    }
}
