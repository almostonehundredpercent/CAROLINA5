@props(['tag' => 'nav'])

<{{ $tag }} {{ $attributes->class('admin-folder-tabs') }}>
    {{ $slot }}
</{{ $tag }}>
