@props(['untuk'])
@error($untuk)
    <p id="{{ $untuk }}-galat" class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
@enderror
