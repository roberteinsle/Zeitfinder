{{-- The field points to this text with aria-describedby="<name>-error" (dots become dashes). --}}
@props(['name', 'id' => null])
@error($name)
    <p id="{{ $id ?? str_replace('.', '-', $name).'-error' }}" class="field-error" role="alert">{{ $message }}</p>
@enderror
