<?php

namespace App\Support;

use App\Models\User;

/**
 * The single source of truth for staff access. Keep route checks, navigation,
 * and controller decisions aligned by asking this class rather than checking a
 * role string in individual screens.
 */
final class AdminPermissions
{
    public const STAFF_ACCOUNT_ROLES = [
        'front_desk' => 'Front desk',
        'housekeeping' => 'Cleaner',
        'repair' => 'Repair',
    ];

    private const ABILITIES = [
        'dashboard' => ['organization_admin', 'viewer'],
        'frontdesk' => ['organization_admin', 'front_desk'],
        'bookings' => ['organization_admin', 'front_desk'],
        'guests' => ['organization_admin', 'front_desk'],
        'payments' => ['organization_admin', 'front_desk'],
        'reviews' => ['organization_admin', 'front_desk'],
        'rooms' => ['organization_admin', 'front_desk', 'housekeeping', 'repair', 'viewer'],
        // Front desk needs to mark a room ready, cleaning, or under
        // maintenance as part of an arrival/departure workflow. They cannot
        // edit the room catalogue or staff accounts.
        'room_operations' => ['organization_admin', 'front_desk', 'housekeeping', 'repair'],
        'reports' => ['organization_admin'],
        'inventory' => ['organization_admin'],
        'promos' => ['organization_admin'],
        'decision_support' => ['organization_admin'],
        'activity' => ['organization_admin'],
        'staff' => ['organization_admin'],
        'account' => ['organization_admin', 'front_desk', 'housekeeping', 'repair', 'viewer'],
        'rate_approval_settings' => ['organization_admin'],
        'elevate_staff' => ['organization_admin'],
        'exports' => ['organization_admin', 'front_desk'],
    ];

    public static function role(User $user): string
    {
        if ($user->isAdmin()) {
            return 'organization_admin';
        }

        return isset(self::STAFF_ACCOUNT_ROLES[$user->staff_role]) || $user->staff_role === 'viewer'
            ? $user->staff_role
            : 'guest';
    }

    public static function allows(User $user, string $ability): bool
    {
        return in_array(self::role($user), self::ABILITIES[$ability] ?? [], true);
    }

    public static function landingRoute(User $user): string
    {
        return match (self::role($user)) {
            'organization_admin' => 'admin.dashboard',
            'front_desk' => 'admin.frontdesk',
            'viewer' => 'admin.dashboard',
            'housekeeping', 'repair' => 'admin.rooms',
            default => 'profile.show',
        };
    }

    public static function navigation(User $user): array
    {
        return [
            ['label' => 'Overview', 'route' => 'admin.dashboard', 'icon' => '▦', 'ability' => 'dashboard', 'group' => 'primary'],
            ['label' => 'Today', 'route' => 'admin.frontdesk', 'icon' => '◷', 'ability' => 'frontdesk', 'group' => 'primary'],
            ['label' => 'Bookings', 'route' => 'admin.bookings', 'icon' => '▤', 'ability' => 'bookings', 'group' => 'primary'],
            ['label' => 'Reports', 'route' => 'admin.reports', 'icon' => '⌁', 'ability' => 'reports', 'group' => 'more'],
            ['label' => 'Calendar', 'route' => 'admin.calendar', 'icon' => '▦', 'ability' => 'bookings', 'group' => 'primary'],
            ['label' => 'Rooms', 'route' => 'admin.rooms', 'icon' => '⌂', 'ability' => 'rooms', 'group' => 'primary'],
            ['label' => 'Room operations', 'route' => 'admin.room-operations', 'icon' => '✓', 'ability' => 'room_operations', 'group' => 'more'],
            ['label' => 'Inventory', 'route' => 'admin.inventory', 'icon' => '▤', 'ability' => 'inventory', 'group' => 'more'],
            ['label' => 'CAROL · Decision support', 'route' => 'admin.decision-support', 'icon' => '◈', 'ability' => 'decision_support', 'group' => 'more'],
            ['label' => 'Promo codes', 'route' => 'admin.promos', 'icon' => '%', 'ability' => 'promos', 'group' => 'more'],
            ['label' => 'Guests', 'route' => 'admin.guests', 'icon' => '♙', 'ability' => 'guests', 'group' => 'primary'],
            ['label' => 'Guest reviews', 'route' => 'admin.reviews', 'icon' => '★', 'ability' => 'reviews', 'group' => 'primary'],
            ['label' => 'Activity log', 'route' => 'admin.activity', 'icon' => '◷', 'ability' => 'activity', 'group' => 'more'],
            ['label' => 'Staff accounts', 'route' => 'admin.staff', 'icon' => '♙', 'ability' => 'staff', 'group' => 'more'],
            ['label' => 'Account settings', 'route' => 'admin.account', 'icon' => '⚙', 'ability' => 'account', 'group' => 'more'],
        ];
    }
}
