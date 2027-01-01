@props(['name', 'id' => null])
@error($name)
    <p @if ($id) id="{{ $id }}" @endif class="field-error" role="alert">{{ $message }}</p>
@enderror
