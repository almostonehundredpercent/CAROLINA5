@extends('layouts.admin')

@section('pageTitle')
Activity log
@endsection
@section('documentTitle')
Activity log · Carolina
@endsection

@section('content')
<x-admin.page-header class="admin-topbar"><div><p class="admin-kicker">AUDIT TRAIL</p><h1>System activity</h1><p class="admin-subtitle">Important operational changes are recorded with the responsible account and time.</p></div></x-admin.page-header><section class="panel"><div class="admin-table-wrap"><table><thead><tr><th>When</th><th>Action</th><th>Record</th><th>Performed by</th><th>Details</th></tr></thead><tbody>@forelse($logs as $log)<tr><td>{{ $log->created_at->copy()->setTimezone('Asia/Manila')->format('M j, Y g:i A') }}</td><td><b>{{ str_replace('_', ' ', ucfirst($log->event)) }}</b></td><td>{{ $log->booking?->reference ?? class_basename($log->subject_type ?? 'System') . ($log->subject_id ? ' #' . $log->subject_id : '') }}</td><td>{{ $log->user?->name ?? 'Guest / system' }}</td><td>{{ $log->description }}</td></tr>@empty<tr><td colspan="5" class="no-bookings">No operational activity has been recorded yet.</td></tr>@endforelse</tbody></table></div>{{ $logs->links() }}</section>
@endsection
