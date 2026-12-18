@props(['name'])
@error($name)<div class="invalid-feedback d-block" id="{{ $name }}-error">{{ $message }}</div>@enderror
