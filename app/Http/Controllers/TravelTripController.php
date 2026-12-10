<?php

namespace App\Http\Controllers;

use App\Models\TravelTrip;
use App\Models\TravelBooking;
use Illuminate\Http\Request;

class TravelTripController extends Controller
{
    /**
     * Check if user is authorized to manage or schedule trips.
     */
    private function canManageTrips(): bool
    {
        $user = auth()->user();
        return $user && $user->hasPermission('travel_trips_manage');
    }
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('shop.module:travel_tourism');
    }

    /**
     * Display a listing of trips for the current shop.
     */
    public function index(Request $request)
    {
        $query = TravelTrip::forCurrentShop()
            ->with(['employee'])
            ->withCount('confirmedBookings');

        // Status / Date filtering & chronological ordering:
        // Default (empty status) displays active upcoming trips ordered earliest first (today by time, then tomorrow, etc.).
        $statusFilter = $request->query('status');
        if ($statusFilter === 'past') {
            $query->pastTrips()
                ->orderByRaw("CASE WHEN departure_date IS NULL THEN 1 ELSE 0 END, departure_date DESC, id DESC");
        } elseif ($statusFilter === 'all') {
            $todayStartStr = travel_now()->startOfDay()->format('Y-m-d H:i:s');
            $query->orderByRaw("CASE WHEN departure_date IS NULL THEN 2 WHEN departure_date >= ? THEN 0 ELSE 1 END ASC", [$todayStartStr])
                ->orderByRaw("CASE WHEN departure_date >= ? THEN departure_date ELSE '9999-12-31 23:59:59' END ASC", [$todayStartStr])
                ->orderByRaw("departure_date DESC, id DESC");
        } elseif ($statusFilter === 'upcoming') {
            $query->activeUpcoming()->where('status', 'upcoming')
                ->orderByRaw("CASE WHEN departure_date IS NULL THEN 1 ELSE 0 END, departure_date ASC, id ASC");
        } elseif (in_array($statusFilter, ['ongoing', 'completed', 'cancelled'], true)) {
            $query->where('status', $statusFilter);
            if ($statusFilter === 'ongoing') {
                $query->orderByRaw("CASE WHEN departure_date IS NULL THEN 1 ELSE 0 END, departure_date ASC, id ASC");
            } else {
                $query->orderByRaw("CASE WHEN departure_date IS NULL THEN 1 ELSE 0 END, departure_date DESC, id DESC");
            }
        } else {
            // Default: Active & upcoming departures sorted earliest date & time first (today first, then upcoming days)
            $query->activeUpcoming()
                ->orderByRaw("CASE WHEN departure_date IS NULL THEN 1 ELSE 0 END, departure_date ASC, id ASC");
        }

        if ($request->filled('employee_id')) {
            if ($request->employee_id === 'admin') {
                $query->whereNull('employee_id');
            } else {
                $query->where('employee_id', $request->employee_id);
            }
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('trip_code', 'like', "%{$search}%")
                  ->orWhere('bus_name', 'like', "%{$search}%")
                  ->orWhere('bus_number', 'like', "%{$search}%")
                  ->orWhere('departure_city', 'like', "%{$search}%")
                  ->orWhere('destination_city', 'like', "%{$search}%")
                  ->orWhereHas('employee', function ($eq) use ($search) {
                      $eq->where('name', 'like', "%{$search}%");
                  });
            });
        }

        $trips = $query->paginate(12)->withQueryString();

        $isEmployee = !$this->canManageTrips();
        $canViewAllBookings = auth()->user()->hasPermission('travel_bookings_view_all');
        $currentEmp = \App\Models\Employee::where('user_id', auth()->id())->first();
        $employees = \App\Models\Employee::orderBy('name')->get();

        $bookingsCountQuery = TravelBooking::forCurrentShop()->where('booking_status', 'confirmed');
        if (!$canViewAllBookings) {
            $userId = auth()->id();
            $empId = $currentEmp?->id;
            $bookingsCountQuery->where(function ($q) use ($userId, $empId) {
                $q->where('created_by', $userId);
                if ($empId) {
                    $q->orWhere('employee_id', $empId);
                }
            });
        }

        $stats = [
            'total_trips' => TravelTrip::forCurrentShop()->count(),
            'upcoming_trips' => TravelTrip::forCurrentShop()->activeUpcoming()->count(),
            'total_bookings' => $bookingsCountQuery->count(),
            'total_revenue' => ($isEmployee || !$canViewAllBookings) ? 0 : TravelBooking::forCurrentShop()->where('booking_status', 'confirmed')->sum('total_amount'),
            'available_seats' => TravelTrip::forCurrentShop()->activeUpcoming()->get()->sum(function ($t) { return $t->availableSeatsCount(); }),
        ];

        return view('travel.trips.index', compact('trips', 'stats', 'employees', 'isEmployee', 'canViewAllBookings'));
    }

    /**
     * Show the form for creating a new trip.
     */
    public function create()
    {
        if (!$this->canManageTrips()) {
            return redirect()->route('travel.trips.index')
                ->with('error', __('Unauthorized action. Only Admin or Supervisor can create new trips or bus schedules.'));
        }

        $shopId = current_shop_id() ?? auth()->user()->shop_id ?? 1;
        $tripCode = TravelTrip::generateTripCode($shopId);

        $departureCities = TravelTrip::dynamicDepartureCities();
        $destinationCities = TravelTrip::dynamicDestinationCities();
        $durations = TravelTrip::dynamicDurations();
        $employees = \App\Models\Employee::orderBy('name')->get();
        $currentEmployee = \App\Models\Employee::where('user_id', auth()->id())->first();

        return view('travel.trips.create', compact('tripCode', 'departureCities', 'destinationCities', 'durations', 'employees', 'currentEmployee'));
    }

    /**
     * Store a newly created trip.
     */
    public function store(Request $request)
    {
        if (!$this->canManageTrips()) {
            return redirect()->route('travel.trips.index')
                ->with('error', __('Unauthorized action. Only Admin or Supervisor can create new trips or bus schedules.'));
        }

        $shopId = current_shop_id() ?? auth()->user()->shop_id;
        if (!$shopId) {
            return redirect()->back()->with('error', __('Please switch to an active shop before creating a trip.'));
        }

        $validated = $request->validate([
            'trip_code' => 'required|string|max:50',
            'title' => 'required|string|max:255',
            'employee_id' => 'nullable|exists:employees,id',
            'bus_name' => 'required|string|max:100',
            'bus_number' => 'nullable|string|max:50',
            'driver_1_name' => 'nullable|string|max:150',
            'driver_1_nationality' => 'nullable|string|max:50',
            'driver_1_phone' => 'nullable|string|max:50',
            'driver_2_name' => 'nullable|string|max:150',
            'driver_2_nationality' => 'nullable|string|max:50',
            'driver_2_phone' => 'nullable|string|max:50',
            'total_seats' => 'required|integer|min:10|max:100',
            'vip_seats_count' => 'nullable|integer|min:0',
            'business_seats_count' => 'nullable|integer|min:0',
            'economy_seats_count' => 'nullable|integer|min:0',
            'departure_city' => 'required|string|max:100',
            'destination_city' => 'required|string|max:100',
            'departure_date' => 'required|date',
            'return_date' => 'nullable|date|after_or_equal:departure_date',
            'duration_days' => 'required|integer|min:1|max:90',
            'price_without_hotel' => 'required|numeric|min:0',
            'one_way_price' => 'nullable|numeric|min:0',
            'price_with_hotel' => 'nullable|numeric|min:0',
            'vip_price' => 'nullable|numeric|min:0',
            'business_price' => 'nullable|numeric|min:0',
            'economy_price' => 'nullable|numeric|min:0',
            'hotel_name' => 'nullable|string|max:255',
            'hotel_address' => 'nullable|string|max:255',
            'hotel_rating' => 'nullable|string|max:50',
            'status' => 'required|in:upcoming,ongoing,completed,cancelled',
            'description' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        $validated['price_with_hotel'] = (float) ($validated['price_with_hotel'] ?? 0);
        $validated['shop_id'] = $shopId;
        $validated['created_by'] = auth()->id();
        $validated['total_seats'] = (int) $validated['total_seats'];
        $validated['vip_seats_count'] = 0;
        $validated['business_seats_count'] = 0;
        $validated['economy_seats_count'] = $validated['total_seats'];

        if (empty($validated['employee_id']) && auth()->user()->role === 'employee') {
            $employee = \App\Models\Employee::where('user_id', auth()->id())->first();
            $validated['employee_id'] = $employee ? $employee->id : null;
        }

        if ((empty($validated['one_way_price']) || (float)$validated['one_way_price'] <= 0 || ((float)$validated['price_without_hotel'] > 0 && (float)$validated['one_way_price'] >= (float)$validated['price_without_hotel']))) {
            $validated['one_way_price'] = round((float)$validated['price_without_hotel'] * 0.5, 2);
        }

        if (empty($validated['return_date']) && !empty($validated['departure_date']) && !empty($validated['duration_days'])) {
            $dep = \Carbon\Carbon::parse($validated['departure_date']);
            $addDays = max(0, ((int)$validated['duration_days']) - 1);
            $validated['return_date'] = $dep->copy()->addDays($addDays);
        }

        $trip = TravelTrip::create($validated);

        return redirect()->route('travel.trips.show', $trip->id)
            ->with('success', __('Trip created successfully! You can now book passenger seats.'));
    }

    /**
     * Check if a booking belongs to the currently authenticated employee.
     */
    private function isOwnBooking(?TravelBooking $booking, ?int $userId, ?int $empId): bool
    {
        if (!$booking || !$userId) {
            return false;
        }
        return ((int) $booking->created_by === $userId) || ($empId && (int) $booking->employee_id === $empId);
    }

    /**
     * Display the specified trip with its interactive 49-bus seat layout.
     */
    public function show($id)
    {
        $trip = TravelTrip::forCurrentShop()
            ->with(['confirmedBookings.customer', 'confirmedBookings.shop', 'creator', 'shop', 'employee'])
            ->findOrFail($id);

        $userId = auth()->id();
        $currentEmp = \App\Models\Employee::where('user_id', $userId)->first();
        $empId = $currentEmp?->id;
        $canViewAllBookings = auth()->user()->hasPermission('travel_bookings_view_all');

        $bookingsBySeat = $trip->confirmedBookings->keyBy('seat_number');
        $bookedSeats = $trip->bookedSeatNumbers();
        $visibleBookings = $canViewAllBookings
            ? $trip->confirmedBookings
            : $trip->confirmedBookings->filter(fn($b) => $this->isOwnBooking($b, $userId, $empId));
        $myBookingIds = $visibleBookings->pluck('id')->all();

        $branchBreakdown = $canViewAllBookings ? $trip->branchBreakdown() : collect();
        $isEmployee = !$this->canManageTrips();

        return view('travel.trips.show', compact(
            'trip',
            'bookingsBySeat',
            'bookedSeats',
            'visibleBookings',
            'myBookingIds',
            'canViewAllBookings',
            'branchBreakdown',
            'isEmployee'
        ));
    }

    /**
     * Show the form for editing the specified trip.
     */
    public function edit($id)
    {
        if (!$this->canManageTrips()) {
            return redirect()->route('travel.trips.index')
                ->with('error', __('Unauthorized action. Only Admin or Supervisor can edit trip configurations.'));
        }

        $trip = TravelTrip::forCurrentShop()->findOrFail($id);

        if ($trip->isPastTrip()) {
            return redirect()->route('travel.trips.show', $trip->id)
                ->with('error', __('This trip has already departed or completed on :date and is locked. Editing is not permitted. / لقد غادرت هذه الرحلة أو انتهى موعدها بتاريخ :date وهي مقفلة ولا يمكن تعديلها.', [
                    'date' => $trip->departure_date ? $trip->departure_date->format('d M Y') : ''
                ]));
        }

        $departureCities = TravelTrip::dynamicDepartureCities();
        $destinationCities = TravelTrip::dynamicDestinationCities();
        $durations = TravelTrip::dynamicDurations();
        $employees = \App\Models\Employee::orderBy('name')->get();

        return view('travel.trips.edit', compact('trip', 'departureCities', 'destinationCities', 'durations', 'employees'));
    }

    /**
     * Update the specified trip.
     */
    public function update(Request $request, $id)
    {
        if (!$this->canManageTrips()) {
            return redirect()->route('travel.trips.index')
                ->with('error', __('Unauthorized action. Only Admin or Supervisor can edit trip configurations.'));
        }

        $trip = TravelTrip::forCurrentShop()->findOrFail($id);

        if ($trip->isPastTrip()) {
            return redirect()->route('travel.trips.show', $trip->id)
                ->with('error', __('Cannot update trip (:code). This trip has already departed or ended and records are locked. / لا يمكن تحديث الرحلة لأنها غادرت أو انتهت وسجلاتها مقفلة.', [
                    'code' => $trip->trip_code,
                ]));
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'employee_id' => 'nullable|exists:employees,id',
            'bus_name' => 'required|string|max:100',
            'bus_number' => 'nullable|string|max:50',
            'driver_1_name' => 'nullable|string|max:150',
            'driver_1_nationality' => 'nullable|string|max:50',
            'driver_1_phone' => 'nullable|string|max:50',
            'driver_2_name' => 'nullable|string|max:150',
            'driver_2_nationality' => 'nullable|string|max:50',
            'driver_2_phone' => 'nullable|string|max:50',
            'total_seats' => 'required|integer|min:' . max(10, $trip->bookedSeatsCount()),
            'vip_seats_count' => 'nullable|integer|min:0',
            'business_seats_count' => 'nullable|integer|min:0',
            'economy_seats_count' => 'nullable|integer|min:0',
            'departure_city' => 'required|string|max:100',
            'destination_city' => 'required|string|max:100',
            'departure_date' => 'required|date',
            'return_date' => 'nullable|date|after_or_equal:departure_date',
            'duration_days' => 'required|integer|min:1|max:90',
            'price_without_hotel' => 'required|numeric|min:0',
            'one_way_price' => 'nullable|numeric|min:0',
            'price_with_hotel' => 'nullable|numeric|min:0',
            'vip_price' => 'nullable|numeric|min:0',
            'business_price' => 'nullable|numeric|min:0',
            'economy_price' => 'nullable|numeric|min:0',
            'hotel_name' => 'nullable|string|max:255',
            'hotel_address' => 'nullable|string|max:255',
            'hotel_rating' => 'nullable|string|max:50',
            'status' => 'required|in:upcoming,ongoing,completed,cancelled',
            'description' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        $validated['price_with_hotel'] = (float) ($validated['price_with_hotel'] ?? 0);
        $validated['total_seats'] = (int) $validated['total_seats'];
        $validated['vip_seats_count'] = 0;
        $validated['business_seats_count'] = 0;
        $validated['economy_seats_count'] = $validated['total_seats'];

        if ((empty($validated['one_way_price']) || (float)$validated['one_way_price'] <= 0 || ((float)$validated['price_without_hotel'] > 0 && (float)$validated['one_way_price'] >= (float)$validated['price_without_hotel']))) {
            $validated['one_way_price'] = round((float)$validated['price_without_hotel'] * 0.5, 2);
        }

        if (empty($validated['return_date']) && !empty($validated['departure_date']) && !empty($validated['duration_days'])) {
            $dep = \Carbon\Carbon::parse($validated['departure_date']);
            $addDays = max(0, ((int)$validated['duration_days']) - 1);
            $validated['return_date'] = $dep->copy()->addDays($addDays);
        }

        $trip->update($validated);

        return redirect()->route('travel.trips.show', $trip->id)
            ->with('success', __('Trip details updated successfully!'));
    }

    /**
     * Quick assign an employee to the trip (matching Quotes & Job Orders).
     */
    public function assignEmployee(Request $request, $id)
    {
        $trip = TravelTrip::forCurrentShop()->findOrFail($id);

        if ($trip->isPastTrip()) {
            return redirect()->route('travel.trips.show', $trip->id)
                ->with('error', __('Cannot update trip (:code). This trip has already departed or ended and records are locked. / لا يمكن تحديث الرحلة لأنها غادرت أو انتهت وسجلاتها مقفلة.', [
                    'code' => $trip->trip_code,
                ]));
        }
        $validated = $request->validate([
            'employee_id' => 'nullable|exists:employees,id',
        ]);

        $empId = $validated['employee_id'] ?: null;
        $trip->update(['employee_id' => $empId]);

        if ($empId) {
            $emp = \App\Models\Employee::find($empId);
            return back()->with('success', __("Trip :code assigned to :name successfully.", ['code' => $trip->trip_code, 'name' => $emp->name]));
        }

        return back()->with('success', __("Trip :code assigned back to Admin successfully.", ['code' => $trip->trip_code]));
    }

    /**
     * Remove the trip.
     */
    public function destroy($id)
    {
        if (!$this->canManageTrips()) {
            return redirect()->route('travel.trips.index')
                ->with('error', __('Unauthorized action. Only Admin or Supervisor can delete trips.'));
        }

        $trip = TravelTrip::forCurrentShop()->findOrFail($id);

        if ($trip->isPastTrip()) {
            return redirect()->route('travel.trips.show', $trip->id)
                ->with('error', __('Cannot update trip (:code). This trip has already departed or ended and records are locked. / لا يمكن تحديث الرحلة لأنها غادرت أو انتهت وسجلاتها مقفلة.', [
                    'code' => $trip->trip_code,
                ]));
        }

        if ($trip->bookedSeatsCount() > 0) {
            return redirect()->back()->with('error', __('Cannot delete trip because it has confirmed passenger bookings. Please cancel bookings first.'));
        }

        $trip->delete();

        return redirect()->route('travel.trips.index')
            ->with('success', __('Trip removed successfully.'));
    }

    /**
     * Return JSON data of seats for AJAX interactive visual updates.
     */
    public function seatsJson($id)
    {
        if ($id instanceof TravelTrip) {
            $trip = $id;
        } else {
            $trip = TravelTrip::forCurrentShop()->find($id) ?: TravelTrip::findOrFail($id);
        }
        $bookings = $trip->confirmedBookings->keyBy('seat_number');

        $user = auth()->user();
        $userId = $user?->id;
        $currentEmp = $userId ? \App\Models\Employee::where('user_id', $userId)->first() : null;
        $empId = $currentEmp?->id;
        $canViewAllBookings = $user && $user->hasPermission('travel_bookings_view_all');

        $seats = [];
        $totalSeats = (int) $trip->total_seats;

        for ($i = 1; $i <= $totalSeats; $i++) {
            $booking = $bookings->get($i);
            $isBooked = $booking !== null;
            $isMine = $isBooked && $this->isOwnBooking($booking, $userId, $empId);
            $canSeeDetails = $canViewAllBookings || $isMine;

            $seats[] = [
                'seat_number' => $i,
                'seat_class' => 'standard',
                'seat_fare' => (float) $trip->price_without_hotel,
                'is_booked' => $isBooked,
                'is_mine' => $isMine,
                'passenger_name' => $canSeeDetails ? $booking?->passenger_name : null,
                'passenger_phone' => $canSeeDetails ? $booking?->passenger_phone : null,
                'package_type' => $canSeeDetails ? $booking?->package_type : null,
                'payment_status' => $canSeeDetails ? $booking?->payment_status : null,
                'booking_ref' => $canSeeDetails ? $booking?->booking_reference : null,
                'booking_id' => $canSeeDetails ? $booking?->id : null,
            ];
        }

        return response()->json([
            'trip_id' => $trip->id,
            'title' => $trip->title,
            'bus_name' => $trip->bus_name,
            'total_seats' => $totalSeats,
            'booked_count' => count($bookings),
            'available_count' => $totalSeats - count($bookings),
            'price_without_hotel' => (float)$trip->price_without_hotel,
            'one_way_price' => (float)($trip->one_way_price ?: round($trip->price_without_hotel / 2, 2)),
            'price_with_hotel' => (float)$trip->price_with_hotel,
            'departure_city' => $trip->departure_city,
            'destination_city' => $trip->destination_city,
            'duration_days' => (int) ($trip->duration_days ?: 3),
            'departure_date_ymd' => $trip->departure_date ? $trip->departure_date->format('Y-m-d') : null,
            'return_date_ymd' => $trip->return_date ? $trip->return_date->format('Y-m-d') : null,
            'departure_date_formatted' => $trip->formattedDepartureWithDay(true),
            'return_date_formatted' => $trip->formattedReturnWithDay(true),
            'hotel_name' => $trip->hotel_name,
            'hotel_address' => $trip->hotel_address,
            'is_past' => $trip->isPastTrip(),
            'can_edit' => $trip->canBeEdited(),
            'effective_status' => $trip->effectiveStatus(),
            'seats' => $seats,
        ]);
    }

    /**
     * Display the official Trip Passenger Manifest / Bus Statement sheet (HTML printable view).
     */
    public function manifest($id)
    {
        if (request()->has('lang') && in_array(request('lang'), ['ar', 'en'])) {
            app()->setLocale(request('lang'));
        }

        $trip = TravelTrip::forCurrentShop()
            ->with(['confirmedBookings.shop', 'confirmedBookings.customer', 'creator', 'shop.setting'])
            ->findOrFail($id);

        $user = auth()->user();
        $canViewAllBookings = $user && $user->hasPermission('travel_bookings_view_all');
        $currentEmp = $user ? \App\Models\Employee::where('user_id', $user->id)->first() : null;

        $bookings = $trip->confirmedBookings->sortBy('seat_number');
        if (!$canViewAllBookings) {
            $bookings = $bookings->filter(fn($b) => $this->isOwnBooking($b, $user?->id, $currentEmp?->id));
        }
        $manifestType = request('type') === 'driver' ? 'driver' : 'office';

        return view('travel.trips.manifest', compact('trip', 'bookings', 'manifestType'));
    }

    /**
     * Download or stream the official Trip Passenger Manifest / Bus Statement PDF.
     */
    public function manifestPdf($id)
    {
        if (request()->has('lang') && in_array(request('lang'), ['ar', 'en'])) {
            app()->setLocale(request('lang'));
        }

        $trip = TravelTrip::forCurrentShop()
            ->with(['confirmedBookings.shop', 'confirmedBookings.customer', 'creator', 'shop.setting'])
            ->findOrFail($id);

        $user = auth()->user();
        $canViewAllBookings = $user && $user->hasPermission('travel_bookings_view_all');
        $currentEmp = $user ? \App\Models\Employee::where('user_id', $user->id)->first() : null;

        $bookings = $trip->confirmedBookings->sortBy('seat_number');
        if (!$canViewAllBookings) {
            $bookings = $bookings->filter(fn($b) => $this->isOwnBooking($b, $user?->id, $currentEmp?->id));
        }
        $manifestType = request('type') === 'driver' ? 'driver' : 'office';

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'orientation' => 'P',
            'margin_left' => 5,
            'margin_right' => 5,
            'margin_top' => 5,
            'margin_bottom' => 5,
            'default_font' => 'dejavusans',
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
        ]);

        if (app()->getLocale() === 'ar') {
            $mpdf->SetDirectionality('rtl');
        }

        $html = view('travel.trips.manifest_pdf', compact('trip', 'bookings', 'manifestType'))->render();
        $mpdf->WriteHTML($html);

        $prefix = $manifestType === 'driver' ? 'Driver-Manifest-' : 'Office-Manifest-';
        $filename = $prefix . $trip->trip_code . '-' . travel_now()->format('Ymd') . '.pdf';
        $disposition = request()->has('download') ? 'attachment' : 'inline';

        return response($mpdf->Output('', 'S'))
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', $disposition . '; filename="' . $filename . '"');
    }
}
