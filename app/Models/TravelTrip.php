<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TravelTrip extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'shop_id',
        'employee_id',
        'trip_code',
        'title',
        'description',
        'bus_name',
        'bus_number',
        'driver_1_name',
        'driver_1_nationality',
        'driver_1_phone',
        'driver_2_name',
        'driver_2_nationality',
        'driver_2_phone',
        'total_seats',
        'vip_seats_count',
        'business_seats_count',
        'economy_seats_count',
        'vip_seat_numbers',
        'business_seat_numbers',
        'economy_seat_numbers',
        'departure_city',
        'destination_city',
        'departure_date',
        'return_date',
        'duration_days',
        'price_without_hotel',
        'one_way_price',
        'price_with_hotel',
        'vip_price',
        'business_price',
        'economy_price',
        'hotel_name',
        'hotel_address',
        'hotel_rating',
        'status',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'departure_date' => 'datetime',
        'return_date' => 'datetime',
        'duration_days' => 'integer',
        'total_seats' => 'integer',
        'vip_seats_count' => 'integer',
        'business_seats_count' => 'integer',
        'economy_seats_count' => 'integer',
        'vip_seat_numbers' => 'array',
        'business_seat_numbers' => 'array',
        'economy_seat_numbers' => 'array',
        'price_without_hotel' => 'decimal:2',
        'one_way_price' => 'decimal:2',
        'price_with_hotel' => 'decimal:2',
        'vip_price' => 'decimal:2',
        'business_price' => 'decimal:2',
        'economy_price' => 'decimal:2',
    ];

    /**
     * Standard Arabic & English terms and conditions for Umrah travel trips.
     */
    public static function defaultConditions(): string
    {
        return "الشروط:
١- المكتب غير مسؤول عن الأغراض التي تُنسى في الحافلة.

Conditions:
1. The office is not responsible for items left behind on the bus.";
    }

    /**
     * Parse terms & conditions into RTL (Arabic) and LTR (English/other) blocks
     * so they render with the correct text direction and alignment.
     *
     * @param string|null $text
     * @return array<int, array{type: string, lines: array<int, string>}>
     */
    public static function parseConditionsBlocks(?string $text): array
    {
        if (empty($text)) {
            return [];
        }

        $lines = preg_split('/\r\n|\r|\n/', $text);
        $blocks = [];
        $currentBlock = null;

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '') {
                if ($currentBlock !== null) {
                    $blocks[] = $currentBlock;
                    $currentBlock = null;
                }
                continue;
            }

            $isArabic = (bool) preg_match('/\p{Arabic}/u', $trimmed);
            $type = $isArabic ? 'rtl' : 'ltr';

            if ($currentBlock === null) {
                $currentBlock = ['type' => $type, 'lines' => [$trimmed]];
            } elseif ($currentBlock['type'] === $type) {
                $currentBlock['lines'][] = $trimmed;
            } else {
                $blocks[] = $currentBlock;
                $currentBlock = ['type' => $type, 'lines' => [$trimmed]];
            }
        }

        if ($currentBlock !== null) {
            $blocks[] = $currentBlock;
        }

        return $blocks;
    }

    /**
     * Shop this trip belongs to.
     */
    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    /**
     * Assigned Employee for this trip.
     */
    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * User who created this trip.
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * All passenger bookings for this trip.
     */
    public function bookings()
    {
        return $this->hasMany(TravelBooking::class);
    }

    /**
     * Confirmed passenger bookings.
     */
    public function confirmedBookings()
    {
        return $this->hasMany(TravelBooking::class)->where('booking_status', 'confirmed');
    }

    /**
     * Array of all booked seat numbers for this trip.
     */
    public function bookedSeatNumbers(): array
    {
        return $this->confirmedBookings()->pluck('seat_number')->map(fn($s) => (int)$s)->all();
    }

    /**
     * Check if a specific seat is already booked.
     */
    public function isSeatBooked(int $seatNumber): bool
    {
        return in_array($seatNumber, $this->bookedSeatNumbers(), true);
    }

    /**
     * Get booking for a specific seat number.
     */
    public function getBookingForSeat(int $seatNumber): ?TravelBooking
    {
        return $this->confirmedBookings()->where('seat_number', $seatNumber)->first();
    }

    /**
     * Total booked seats count.
     */
    public function bookedSeatsCount(): int
    {
        return $this->confirmedBookings()->count();
    }

    /**
     * Total available seats remaining.
     */
    public function availableSeatsCount(): int
    {
        return max(0, (int)$this->total_seats - $this->bookedSeatsCount());
    }

    /**
     * Get the seat class for a specific seat number.
     */
    public function getSeatClass(int $seatNumber): string
    {
        return 'standard';
    }

    /**
     * Get the specific seat fare for a given seat number.
     */
    public function getSeatFare(int $seatNumber): float
    {
        return (float) ($this->price_without_hotel ?: 0);
    }

    /**
     * Get formatted seat class display label.
     */
    public static function seatClassLabel(string $class): string
    {
        return __('Standard Seat (مقعد عادي)');
    }

    /**
     * Format a date with day name (e.g. "Sunday, 29 Nov 2026 (03:00 AM)").
     */
    public static function formatWithDay($date, bool $withTime = true, bool $bilingual = false): string
    {
        if (!$date) return '';
        $carbon = $date instanceof \Carbon\Carbon ? $date : \Carbon\Carbon::parse($date);
        
        $dayEn = $carbon->format('l');
        $daysAr = [
            'Sunday' => 'الأحد',
            'Monday' => 'الاثنين',
            'Tuesday' => 'الثلاثاء',
            'Wednesday' => 'الأربعاء',
            'Thursday' => 'الخميس',
            'Friday' => 'الجمعة',
            'Saturday' => 'السبت',
        ];
        $dayAr = $daysAr[$dayEn] ?? '';

        $dayDisplay = $bilingual && $dayAr ? "{$dayEn} ({$dayAr})" : (app()->getLocale() === 'ar' && $dayAr ? $dayAr : $dayEn);
        $dateStr = $carbon->format('d M Y');
        
        if ($withTime) {
            $timeStr = $carbon->format('h:i A');
            return "{$dayDisplay}, {$dateStr} ({$timeStr})";
        }

        return "{$dayDisplay}, {$dateStr}";
    }

    /**
     * Formatted departure datetime with day of week.
     */
    public function formattedDepartureWithDay(bool $bilingual = false): string
    {
        return self::formatWithDay($this->departure_date, true, $bilingual);
    }

    /**
     * Formatted return datetime with day of week.
     */
    public function formattedReturnWithDay(bool $bilingual = false): string
    {
        return self::formatWithDay($this->return_date, true, $bilingual);
    }

    /**
     * Check if bus is completely sold out.
     */
    public function isSoldOut(): bool
    {
        return $this->availableSeatsCount() <= 0;
    }

    /**
     * Check if the trip has departed or completed (past trip).
     * A trip stays active for its entire departure calendar day until 12:00 AM midnight.
     */
    public function isPastTrip(): bool
    {
        if (in_array($this->status, ['completed', 'cancelled'], true)) {
            return true;
        }
        if ($this->departure_date && $this->departure_date->format('Y-m-d') < travel_now()->format('Y-m-d')) {
            return true;
        }
        return false;
    }

    /**
     * Determine if trip can be modified/edited.
     */
    public function canBeEdited(): bool
    {
        return !$this->isPastTrip();
    }

    /**
     * Effective status accounting for departed date.
     */
    public function effectiveStatus(): string
    {
        if ($this->status === 'cancelled') {
            return 'cancelled';
        }
        if ($this->status === 'completed') {
            return 'completed';
        }
        if ($this->departure_date && $this->departure_date->format('Y-m-d') < travel_now()->format('Y-m-d')) {
            return 'departed';
        }
        return $this->status ?: 'upcoming';
    }

    /**
     * Effective status badge metadata for UI.
     */
    public function effectiveStatusBadge(): array
    {
        $status = $this->effectiveStatus();
        switch ($status) {
            case 'cancelled':
                return [
                    'key' => 'cancelled',
                    'label' => __('Cancelled / ملغية'),
                    'class' => 'bg-danger text-white',
                    'badge_soft' => 'badge-soft-danger',
                    'icon' => 'fas fa-ban',
                ];
            case 'completed':
                return [
                    'key' => 'completed',
                    'label' => __('Completed / منتهية'),
                    'class' => 'bg-secondary text-white',
                    'badge_soft' => 'badge-soft-secondary',
                    'icon' => 'fas fa-flag-checkered',
                ];
            case 'departed':
                return [
                    'key' => 'departed',
                    'label' => __('Departed / غادرت الرحلة'),
                    'class' => 'bg-secondary text-white',
                    'badge_soft' => 'badge-soft-secondary',
                    'icon' => 'fas fa-history',
                ];
            case 'ongoing':
                return [
                    'key' => 'ongoing',
                    'label' => __('Ongoing / في الطريق'),
                    'class' => 'bg-warning text-dark',
                    'badge_soft' => 'badge-soft-warning',
                    'icon' => 'fas fa-route',
                ];
            case 'upcoming':
            default:
                return [
                    'key' => 'upcoming',
                    'label' => __('Upcoming / قادمة'),
                    'class' => 'bg-success text-white',
                    'badge_soft' => 'badge-soft-info',
                    'icon' => 'fas fa-clock',
                ];
        }
    }

    /**
     * Total revenue collected for this trip.
     */
    public function totalRevenue(): float
    {
        return (float) $this->confirmedBookings()->sum('total_amount');
    }

    /**
     * Get booking summary breakdown grouped by branch/shop.
     */
    public function branchBreakdown()
    {
        return $this->confirmedBookings()
            ->with('shop')
            ->select('shop_id', \Illuminate\Support\Facades\DB::raw('count(*) as total_seats'), \Illuminate\Support\Facades\DB::raw('sum(total_amount) as total_revenue'), \Illuminate\Support\Facades\DB::raw('sum(paid_amount) as total_paid'), \Illuminate\Support\Facades\DB::raw('sum(balance_due) as total_due'))
            ->groupBy('shop_id')
            ->get();
    }

    /**
     * Scope trips by active shop and sister branches of the same organization.
     */
    public function scopeForCurrentShop($query)
    {
        $shop = current_shop();
        if ($shop) {
            $ids = $shop->allBranchAndParentShopIds();
            return $query->whereIn('shop_id', $ids);
        }
        $shopId = current_shop_id();
        if ($shopId) {
            return $query->where('shop_id', $shopId);
        }
        return $query;
    }

    /**
     * Scope trips that are active and upcoming (departure date >= start of today and not completed/cancelled).
     * Trips for today remain active until midnight (12:00 AM).
     */
    public function scopeActiveUpcoming($query)
    {
        $todayStartStr = travel_now()->startOfDay()->format('Y-m-d H:i:s');
        return $query->where(function ($q) use ($todayStartStr) {
            $q->whereNull('departure_date')
              ->orWhere('departure_date', '>=', $todayStartStr);
        })->whereNotIn('status', ['completed', 'cancelled']);
    }

    /**
     * Scope trips that are past (departure date strictly before today or completed/cancelled).
     */
    public function scopePastTrips($query)
    {
        $todayStartStr = travel_now()->startOfDay()->format('Y-m-d H:i:s');
        return $query->where(function ($q) use ($todayStartStr) {
            $q->where(function ($sub) use ($todayStartStr) {
                $sub->whereNotNull('departure_date')
                    ->where('departure_date', '<', $todayStartStr);
            })->orWhereIn('status', ['completed', 'cancelled']);
        });
    }

    /**
     * Generate unique trip code.
     */
    public static function generateTripCode(int $shopId): string
    {
        $count = self::where('shop_id', $shopId)->count() + 1;
        return 'TRIP-' . travel_now()->format('Y') . '-' . str_pad($count, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Standard list of Saudi Arabian cities with Riyadh strictly first.
     */
    public static function saudiCities(): array
    {
        return [
            'Riyadh' => 'Riyadh (الرياض)',
            'Jeddah' => 'Jeddah (جدة)',
            'Makkah' => 'Makkah Al-Mukarramah (مكة المكرمة)',
            'Madinah' => 'Madinah Al-Munawwarah (المدينة المنورة)',
            'Dammam' => 'Dammam (الدمام)',
            'Al-Khobar' => 'Al-Khobar (الخبر)',
            'Dhahran' => 'Dhahran (الظهران)',
            'Al-Ahsa' => 'Al-Ahsa / Hofuf (الأحساء / الهفوف)',
            'Taif' => 'Taif (الطائف)',
            'Tabuk' => 'Tabuk (تبوك)',
            'Buraydah' => 'Buraydah (بريدة)',
            'Unaizah' => 'Unaizah (عنيزة)',
            'Abha' => 'Abha (أبها)',
            'Khamis Mushait' => 'Khamis Mushait (خميس مشيط)',
            'Al-Jubail' => 'Al-Jubail (الجبيل)',
            'Yanbu' => 'Yanbu (ينبع)',
            'Hail' => 'Hail (حائل)',
            'Hafar Al-Batin' => 'Hafar Al-Batin (حفر الباطن)',
            'Najran' => 'Najran (نجران)',
            'Jizan' => 'Jizan (جازان)',
            'Al-Qatif' => 'Al-Qatif (القطيف)',
            'Sakaka' => 'Sakaka (سكاكا)',
            'Arar' => 'Arar (عرعر)',
            'Bisha' => 'Bisha (بيشة)',
            'Al-Bahah' => 'Al-Bahah (الباحة)',
        ];
    }

    /**
     * Primary destination cities for Umrah and Bus Trips.
     */
    public static function destinationCities(): array
    {
        return [
            'Makkah' => 'Makkah Al-Mukarramah (مكة المكرمة)',
            'Madinah' => 'Madinah Al-Munawwarah (المدينة المنورة)',
            'Makkah & Madinah' => 'Makkah & Madinah (مكة والمدينة)',
            'Jeddah' => 'Jeddah (جدة)',
            'Riyadh' => 'Riyadh (الرياض)',
            'Taif' => 'Taif (الطائف)',
            'Yanbu' => 'Yanbu (ينبع)',
            'Al-Ula' => 'Al-Ula (العلا)',
            'Dammam' => 'Dammam (الدمام)',
            'Tabuk' => 'Tabuk (تبوك)',
            'Abha' => 'Abha (أبها)',
        ];
    }

    /**
     * Standard trip duration packages in days.
     */
    public static function commonDurations(): array
    {
        return [
            1 => '1 Day (رحلة يوم واحد)',
            2 => '2 Days (يومان)',
            3 => '3 Days (3 أيام)',
            4 => '4 Days (4 أيام)',
            5 => '5 Days (5 أيام)',
            7 => '7 Days (أسبوع واحد)',
            10 => '10 Days (10 أيام)',
            14 => '14 Days (أسبوعان)',
            15 => '15 Days (15 يوماً)',
            20 => '20 Days (20 يوماً)',
            21 => '21 Days (3 أسابيع)',
            25 => '25 Days (25 يوماً)',
            28 => '28 Days (4 أسابيع)',
            30 => '30 Days (شهر كامل)',
            40 => '40 Days (40 يوماً)',
        ];
    }

    /**
     * Dynamic departure cities (merges preset cities with any existing past values).
     */
    public static function dynamicDepartureCities(): array
    {
        $cities = self::saudiCities();
        try {
            $existing = self::distinct()->whereNotNull('departure_city')->pluck('departure_city')->all();
            foreach ($existing as $c) {
                $trimmed = trim($c);
                if (!empty($trimmed) && !isset($cities[$trimmed])) {
                    $cities[$trimmed] = $trimmed;
                }
            }
        } catch (\Throwable $e) {
            // Graceful fallback
        }
        return $cities;
    }

    /**
     * Dynamic destination cities (merges preset destinations with any existing past values).
     */
    public static function dynamicDestinationCities(): array
    {
        $cities = self::destinationCities();
        try {
            $existing = self::distinct()->whereNotNull('destination_city')->pluck('destination_city')->all();
            foreach ($existing as $c) {
                $trimmed = trim($c);
                if (!empty($trimmed) && !isset($cities[$trimmed])) {
                    $cities[$trimmed] = $trimmed;
                }
            }
        } catch (\Throwable $e) {
            // Graceful fallback
        }
        return $cities;
    }

    /**
     * Dynamic durations (merges preset common durations with any existing database durations).
     */
    public static function dynamicDurations(): array
    {
        $durations = self::commonDurations();
        try {
            $existing = self::distinct()->whereNotNull('duration_days')->pluck('duration_days')->all();
            foreach ($existing as $d) {
                $d = (int) $d;
                if ($d > 0 && !isset($durations[$d])) {
                    $durations[$d] = "{$d} Days ({$d} يوماً)";
                }
            }
            ksort($durations);
        } catch (\Throwable $e) {
            // Graceful fallback
        }
        return $durations;
    }
}
