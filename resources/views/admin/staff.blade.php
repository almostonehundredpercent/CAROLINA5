@extends('layouts.admin')

@section('pageTitle')
Staff accounts
@endsection
@section('documentTitle')
Staff accounts · Carolina
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin-staff-view.css') }}?v={{ filemtime(public_path('css/admin-staff-view.css')) }}">
    <script src="{{ asset('js/staff-role-picker.js') }}?v={{ filemtime(public_path('js/staff-role-picker.js')) }}" defer></script>
@endpush

@section('content')
        <x-admin.page-header class="admin-topbar"><div>
            <h1>Staff accounts</h1>
            <p class="admin-subtitle">Give each team member only the tools they need.</p>
        </div></x-admin.page-header>
        @include('admin.partials.flash')

        <section class="panel" aria-labelledby="create-staff-heading">
            <h2 id="create-staff-heading">Create a staff account</h2>
            <p class="role-help" id="staff-password-help">Use at least 12 characters for the initial password. Share it privately with the staff member so they can sign in.</p>
            <form class="staff-create-form" method="POST" action="{{ route('admin.staff.store') }}">
                @csrf
                <label class="field">Full name
                    <input class="input" name="name" value="{{ old('name') }}" autocomplete="off" maxlength="255" required>
                </label>
                <label class="field">Email
                    <input class="input" type="email" name="email" value="{{ old('email') }}" autocomplete="off" maxlength="255" required>
                </label>
                <label class="field">Staff role
                    <select class="select" name="staff_role" required>
                        <option value="">Choose a role</option>
                        @foreach ($staffRoles as $value => $label)
                            <option value="{{ $value }}" @selected(old('staff_role') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="field">Initial password
                    <input class="input" type="password" name="password" autocomplete="new-password" aria-describedby="staff-password-help" minlength="12" maxlength="72" required>
                </label>
                <label class="field">Confirm password
                    <input class="input" type="password" name="password_confirmation" autocomplete="new-password" minlength="12" maxlength="72" required>
                </label>
                <button class="btn btn-primary" type="submit">Create account</button>
            </form>
        </section>
        <section class="panel">
            <p class="role-help"><b>Organization Admin</b> manages the organization, including operations and staff access. <b>Front desk</b> handles bookings and guest service. <b>Cleaner</b> uses the room operations tools.</p>
            <div class="admin-table-wrap"><table class="staff-access-table">
                <thead><tr><th>Account</th><th>Email</th><th>Role</th><th>Save</th><th>Password</th></tr></thead>
                <tbody>
                @forelse ($staff as $member)
                    @php
                        $memberRole = \App\Support\AdminPermissions::role($member);
                        $roleLabels = ['organization_admin' => 'Organization Admin'] + $staffRoles;
                        $memberRoleLabel = $roleLabels[$memberRole] ?? 'Access revoked — choose a role';
                    @endphp
                    <tr>
                        <td data-label="Staff member"><b>{{ $member->name }}</b></td><td data-label="Email">{{ $member->email }}</td>
                        @if ($member->isAdmin())
                            <td data-label="Role" class="staff-role-static">{{ $memberRoleLabel }}</td><td data-label="Save">—</td>
                        @else
                            <td data-label="Role"><form id="staff-{{ $member->id }}" class="staff-role-form" method="POST" action="{{ route('admin.staff.role', $member) }}">
                                @csrf @method('PATCH')
                                <div class="staff-role-picker" data-staff-role-picker>
                                    <select name="staff_role" required aria-label="Role for {{ $member->name }}">
                                        @unless(isset($roleLabels[$memberRole]))
                                            <option value="" selected disabled>Choose a role</option>
                                        @endunless
                                        @foreach ($staffRoles as $value => $label)
                                            <option value="{{ $value }}" @selected($memberRole === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <button type="button" class="staff-role-trigger" data-staff-role-trigger aria-haspopup="listbox" aria-expanded="false" aria-label="Change role for {{ $member->name }}">
                                        <span data-staff-role-label>{{ $memberRoleLabel }}</span>
                                        <span aria-hidden="true">⌄</span>
                                    </button>
                                    <div class="staff-role-options" data-staff-role-options role="listbox" aria-label="Choose a staff role" hidden>
                                        @foreach ($staffRoles as $value => $label)
                                            <button type="button" class="staff-role-option" role="option" data-value="{{ $value }}" aria-selected="{{ $memberRole === $value ? 'true' : 'false' }}">{{ $label }}</button>
                                        @endforeach
                                    </div>
                                </div>
                            </form></td>
                            <td data-label="Save"><button class="staff-role-save" type="submit" form="staff-{{ $member->id }}">Save</button></td>
                        @endif
                        <td data-label="Password">
                            @if(isset($staffRoles[$memberRole]))
                                <form method="POST" action="{{ route('admin.staff.password-reset', $member) }}" data-admin-confirm data-confirm-title="Send a password reset link?" data-confirm-message="Email a reset link to {{ $member->email }}. The current password stays unchanged until they set a new one." data-confirm-action="Send reset link">
                                    @csrf
                                    <button class="btn btn-secondary" type="submit" aria-label="Send reset link to {{ $member->name }}">Send reset link</button>
                                </form>
                            @else
                                —
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="no-bookings">No staff accounts are configured yet.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </section>
@endsection

@push('scripts')
    @include('admin.partials.confirmation-dialog')
@endpush
