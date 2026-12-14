<small id="work-error-{{ $field }}" class="work-order-error" @unless($errors->has($field)) hidden @endunless>
    @error($field)<span aria-hidden="true">⚠</span> {{ $message }}@enderror
</small>
