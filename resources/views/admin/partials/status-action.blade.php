@once('admin-status-assets')
    @vite(['resources/css/status-badge.css', 'resources/js/components/ui/demo.tsx'])
@endonce
<a class="admin-status-action" href="{{ $href }}" aria-label="{{ $action }}: {{ $label }}">
    <span data-react-status="{{ $variant }}">{{ $label }}</span>
    <span aria-hidden="true">→</span>
</a>
