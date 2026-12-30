<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_STAFF = 'staff';

    public const ROLE_USER = 'user';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'is_admin',
        'role',
        'phone',
        'designation',
        'permissions',
        'is_active',
    ];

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
            'is_admin' => 'boolean',
            'permissions' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Complete catalog of admin panel modules and sensitive actions.
     *
     * @return array<string, array{label: string, desc: string, group: string}>
     */
    public static function availablePermissions(): array
    {
        return [
            'analytics' => ['label' => 'Website Analytics', 'desc' => 'Read anonymous website reports.', 'group' => 'modules'],
            'properties' => [
                'label' => 'Properties Manager',
                'desc' => 'View, add, edit, toggle featured/live status, and manage gallery photos.',
                'group' => 'modules',
            ],
            'cities' => [
                'label' => 'Cities Manager',
                'desc' => 'Add and update real estate cities and city cover images.',
                'group' => 'modules',
            ],
            'inquiries' => [
                'label' => 'Leads & Inquiries CRM',
                'desc' => 'View customer leads, filter inquiries, and update follow-up status/notes.',
                'group' => 'modules',
            ],
            'subscribers' => [
                'label' => 'Newsletter Subscribers',
                'desc' => 'View VIP email and WhatsApp newsletter subscribers.',
                'group' => 'modules',
            ],
            'careers' => [
                'label' => 'Careers & Job Applications',
                'desc' => 'Add/edit open job positions and review candidate job applications & resumes.',
                'group' => 'modules',
            ],
            'posts' => [
                'label' => 'Blog Articles',
                'desc' => 'Create, edit, and publish market insight blog articles.',
                'group' => 'modules',
            ],
            'pages' => [
                'label' => 'Company Pages',
                'desc' => 'Edit Our Story, Due Diligence, Careers, and Knowledge Centre pages.',
                'group' => 'modules',
            ],
            'settings' => [
                'label' => 'Site Settings',
                'desc' => 'Edit WhatsApp number, calling phone, office addresses, logos, and hero banner.',
                'group' => 'modules',
            ],
            'staff' => [
                'label' => 'Admin & Staff Permissions',
                'desc' => 'Create/edit team members, toggle account status, and assign permissions.',
                'group' => 'modules',
            ],
            'can_delete' => [
                'label' => 'Delete Records',
                'desc' => 'Allow permanently deleting properties, cities, leads, subscribers, posts, or staff.',
                'group' => 'actions',
            ],
            'can_export' => [
                'label' => 'Export CSV Reports',
                'desc' => 'Allow downloading CSV exports for Leads / Inquiries and Subscribers.',
                'group' => 'actions',
            ],
        ];
    }

    public function isSuperAdmin(): bool
    {
        if ($this->is_active === false) {
            return false;
        }

        return $this->role === self::ROLE_ADMIN || ($this->is_admin && $this->role !== self::ROLE_STAFF);
    }

    public function isStaffMember(): bool
    {
        return $this->is_active !== false && $this->role === self::ROLE_STAFF;
    }

    public function canAccessAdminPanel(): bool
    {
        if ($this->is_active === false) {
            return false;
        }

        return $this->isSuperAdmin() || $this->role === self::ROLE_STAFF;
    }

    public function hasPermission(string $permission): bool
    {
        if (! $this->canAccessAdminPanel()) {
            return false;
        }

        if ($this->isSuperAdmin()) {
            return true;
        }

        return in_array($permission, $this->permissions ?? [], true);
    }

    public function hasAnyPermission(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->hasPermission($permission)) {
                return true;
            }
        }

        return false;
    }

    public function roleLabel(): string
    {
        if ($this->isSuperAdmin()) {
            return 'Admin';
        }

        return $this->role === self::ROLE_STAFF ? 'Staff' : 'Member';
    }

    public function properties(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Property::class, 'user_id')->orderByDesc('id');
    }

    public function propertyInquiries(): \Illuminate\Database\Eloquent\Relations\HasManyThrough
    {
        return $this->hasManyThrough(Inquiry::class, Property::class, 'user_id', 'property_id');
    }
}
