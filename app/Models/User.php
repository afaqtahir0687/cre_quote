<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'username',
        'phone',
        'password',
        'role',
        'shop_id',
        'permissions',
    ];

    /**
     * The shop this user belongs to.
     */
    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    /**
     * Employee record linked to this user (if any).
     */
    public function employee()
    {
        return $this->hasOne(Employee::class);
    }

    /**
     * Role checks.
     */
    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function hasRole($roles): bool
    {
        if (is_array($roles)) {
            return in_array($this->role, $roles, true);
        }
        return $this->role === $roles;
    }

    public function isEmployee(): bool
    {
        return $this->role === 'employee' || $this->role === 'supervisor';
    }

    public function isSupervisor(): bool
    {
        if ($this->role === 'supervisor') {
            return true;
        }

        $emp = $this->employee;
        if ($emp && !empty($emp->designation)) {
            $des = mb_strtolower(trim($emp->designation));
            if (str_contains($des, 'supervisor') || str_contains($des, 'مشرف')) {
                return true;
            }
        }

        return false;
    }

    public function isTravelAdminOrSupervisor(): bool
    {
        return $this->isSuperAdmin() || $this->isAdmin() || $this->isSupervisor();
    }

    /**
     * Can user manage the given shop or general administration?
     */
    public function canManageShop($shopId = null): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if ($this->isAdmin()) {
            return $shopId ? ((int)$this->shop_id === (int)$shopId) : true;
        }

        return false;
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'permissions' => 'array',
        ];
    }

    /**
     * All available system permissions list with grouped metadata.
     */
    public static function availablePermissions(): array
    {
        return [
            'travel' => [
                'label' => __('Umrah & Travel Agency / وكالة العمرة والسفر'),
                'icon' => 'fas fa-bus-alt',
                'color' => '#0284c7',
                'permissions' => [
                    'travel_trips_view' => [
                        'label' => __('View Trips & Schedules / عرض الرحلات'),
                        'description' => __('Can view coach trips list, schedules, bus details, and available seats.'),
                        'icon' => 'fas fa-bus-alt',
                        'badge' => __('Trips View'),
                        'badge_class' => 'bg-info-subtle text-info',
                    ],
                    'travel_trips_manage' => [
                        'label' => __('Schedule & Edit Trips / إدارة وجدولة الرحلات'),
                        'description' => __('Can create new bus trips, modify departure dates/times, and delete trips with 0 bookings.'),
                        'icon' => 'fas fa-calendar-check',
                        'badge' => __('Supervisor'),
                        'badge_class' => 'bg-primary-subtle text-primary',
                    ],
                    'travel_bookings_view_all' => [
                        'label' => __('View All Bookings / عرض كافة الحجوزات'),
                        'description' => __('Can view passenger bookings and stats across all staff counters and branches (if disabled, sees only own bookings).'),
                        'icon' => 'fas fa-layer-group',
                        'badge' => __('All Staff'),
                        'badge_class' => 'bg-warning-subtle text-dark',
                    ],
                    'travel_bookings_create' => [
                        'label' => __('Book Passenger Seats / حجز مقاعد'),
                        'description' => __('Can select seats and book new tickets for pilgrims.'),
                        'icon' => 'fas fa-ticket-alt',
                        'badge' => __('Core Action'),
                        'badge_class' => 'bg-success-subtle text-success',
                    ],
                    'travel_bookings_edit' => [
                        'label' => __('Edit Bookings / تعديل بيانات الحجز'),
                        'description' => __('Can edit passenger names, phone, package, hotel, and financial balances.'),
                        'icon' => 'fas fa-edit',
                        'badge' => __('Modify'),
                        'badge_class' => 'bg-info-subtle text-info',
                    ],
                    'travel_bookings_cancel' => [
                        'label' => __('Cancel Bookings / إلغاء الحجز'),
                        'description' => __('Can cancel confirmed bookings and release seats back to inventory.'),
                        'icon' => 'fas fa-ban',
                        'badge' => __('Supervisor Only'),
                        'badge_class' => 'bg-danger-subtle text-danger',
                    ],
                    'travel_bookings_delete' => [
                        'label' => __('Delete Bookings / حذف الحجز'),
                        'description' => __('Can permanently delete booking records from the system.'),
                        'icon' => 'fas fa-trash-alt',
                        'badge' => __('High Risk'),
                        'badge_class' => 'bg-danger text-white',
                    ],
                    'travel_bookings_change_pickup' => [
                        'label' => __('Change Boarding Location / تغيير محطة الركوب'),
                        'description' => __('Can unlock and change the departure pickup/boarding station on bookings.'),
                        'icon' => 'fas fa-map-marker-alt',
                        'badge' => __('Boarding Office'),
                        'badge_class' => 'bg-secondary-subtle text-dark',
                    ],
                    'travel_bookings_assign_salesman' => [
                        'label' => __('Assign Agent / Salesman / تحديد مسؤول الحجز'),
                        'description' => __('Can assign tickets to other staff members or central office.'),
                        'icon' => 'fas fa-user-tag',
                        'badge' => __('Sales Staff'),
                        'badge_class' => 'bg-primary-subtle text-primary',
                    ],
                    'travel_daily_report_all' => [
                        'label' => __('View All Staff Closing Report / تقرير الإغلاق العام'),
                        'description' => __('Can view full daily sales, expenses, and collections statement for all staff (if disabled, sees only own daily sales).'),
                        'icon' => 'fas fa-chart-line',
                        'badge' => __('Financial'),
                        'badge_class' => 'bg-success-subtle text-success',
                    ],
                ],
            ],
            'management' => [
                'label' => __('Staff & Team Management / إدارة الموظفين والصلاحيات'),
                'icon' => 'fas fa-users-cog',
                'color' => '#8b5cf6',
                'permissions' => [
                    'manage_employees' => [
                        'label' => __('Manage Staff & Permissions / إدارة الموظفين والصلاحيات'),
                        'description' => __('Can add new employees/supervisors, edit profiles, and enable/disable individual permissions.'),
                        'icon' => 'fas fa-user-shield',
                        'badge' => __('Team Admin'),
                        'badge_class' => 'bg-primary text-white',
                    ],
                ],
            ],
        ];
    }

    /**
     * Default permissions granted to a Supervisor when not explicitly set.
     */
    public static function defaultSupervisorPermissions(): array
    {
        return [
            'travel_trips_view',
            'travel_trips_manage',
            'travel_bookings_view_all',
            'travel_bookings_create',
            'travel_bookings_edit',
            'travel_bookings_cancel',
            'travel_bookings_delete',
            'travel_bookings_change_pickup',
            'travel_bookings_assign_salesman',
            'travel_daily_report_all',
            'manage_employees',
        ];
    }

    /**
     * Default permissions granted to a standard Operator / Employee when not explicitly set.
     */
    public static function defaultEmployeePermissions(): array
    {
        return [
            'travel_trips_view',
            'travel_bookings_create',
            'travel_bookings_edit',
        ];
    }

    /**
     * Check if user has specific permission.
     */
    public function hasPermission(string $permission): bool
    {
        // 1. Super Admin and Shop Admin always have all permissions
        if ($this->isSuperAdmin() || $this->isAdmin()) {
            return true;
        }

        // 2. If permissions array is explicitly stored in DB, strictly respect it
        if (is_array($this->permissions)) {
            return in_array($permission, $this->permissions);
        }

        // 3. Fallback defaults when permissions column is null (not yet explicitly saved)
        if ($this->isSupervisor()) {
            return in_array($permission, static::defaultSupervisorPermissions());
        }

        return in_array($permission, static::defaultEmployeePermissions());
    }

    protected static function booted()
    {
        static::saved(function ($user) {
            if (!empty($user->name)) {
                \App\Services\TranslationService::warmCache($user->name);
            }
        });
    }
}
