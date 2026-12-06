<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Staff access · Carolina</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
<link rel="stylesheet" href="{{ asset('css/admin-staff-view.css') }}?v={{ filemtime(public_path('css/admin-staff-view.css')) }}">
    <script src="{{ asset('js/staff-role-picker.js') }}?v={{ filemtime(public_path('js/staff-role-picker.js')) }}" defer></script>
</head>
<body><div class="admin-shell">
    @include('admin.partials.sidebar')
    <main class="admin-main">
        <header class="admin-topbar"><div>
            <p class="admin-kicker">ACCESS CONTROL</p><h1>Staff roles</h1>
            <p class="admin-subtitle">Give each team member only the tools they need.</p>
        </div></header>
        @include('admin.partials.flash')
        <section class="panel">
            <p class="role-help"><b>Organization Admin</b> manages the organization, including operations and staff access. <b>Front desk</b> handles bookings and guest service. <b>Housekeeping</b> manages room tasks. <b>Viewer</b> has read-only access. @if (config('auth.staff_mfa_enabled')) Every staff role requires an authenticator at sign-in. @else Staff sign in with a password only. @endif</p>
            <div class="admin-table-wrap"><table class="staff-access-table">
                <thead><tr><th>Staff member</th><th>Email</th><th>Role</th><th>Save</th></tr></thead>
                <tbody>
                @forelse ($staff as $member)
                    @php
                        $memberRole = \App\Support\AdminPermissions::role($member);
                        $roleLabels = ['organization_admin' => 'Organization Admin', 'front_desk' => 'Front desk', 'housekeeping' => 'Housekeeping', 'viewer' => 'Viewer', 'guest' => 'Guest'];
                        $availableRoles = ['organization_admin' => $roleLabels['organization_admin'], 'front_desk' => $roleLabels['front_desk'], 'housekeeping' => $roleLabels['housekeeping'], 'viewer' => $roleLabels['viewer'], 'guest' => $roleLabels['guest']];
                        $memberRoleLabel = $roleLabels[$memberRole] ?? 'Guest';
                    @endphp
                    <tr>
                        <td data-label="Staff member"><b>{{ $member->name }}</b></td><td data-label="Email">{{ $member->email }}</td>
                        @if ($member->id === auth()->id())
                            <td data-label="Role" class="staff-role-static">{{ $memberRoleLabel }}</td><td data-label="Save">—</td>
                        @else
                            <td data-label="Role"><form id="staff-{{ $member->id }}" class="staff-role-form" method="POST" action="{{ route('admin.staff.role', $member) }}">
                                @csrf @method('PATCH')
                                <div class="staff-role-picker" data-staff-role-picker>
                                    <select name="staff_role" aria-label="Role for {{ $member->name }}">
                                        @foreach ($availableRoles as $value => $label)
                                            <option value="{{ $value }}" @selected($memberRole === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <button type="button" class="staff-role-trigger" data-staff-role-trigger aria-haspopup="listbox" aria-expanded="false" aria-label="Change role for {{ $member->name }}">
                                        <span data-staff-role-label>{{ $memberRoleLabel }}</span>
                                        <span aria-hidden="true">⌄</span>
                                    </button>
                                    <div class="staff-role-options" data-staff-role-options role="listbox" aria-label="Choose a staff role" hidden>
                                        @foreach ($availableRoles as $value => $label)
                                            <button type="button" class="staff-role-option" role="option" data-value="{{ $value }}" aria-selected="{{ $memberRole === $value ? 'true' : 'false' }}">{{ $label }}</button>
                                        @endforeach
                                    </div>
                                </div>
                            </form></td>
                            <td data-label="Save"><button class="staff-role-save" type="submit" form="staff-{{ $member->id }}">Save</button></td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="4" class="no-bookings">No staff accounts are configured yet.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </section>
    </main>
</div></body></html>
