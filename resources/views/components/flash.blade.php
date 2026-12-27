{{-- $status / $problems: show only one of the two, for pages that place them separately --}}
@props(['status' => true, 'problems' => true])
@if ($status && session('status'))
    <div class="alert-success mb-6 flex items-start gap-2.5" role="status"><x-glyph name="check" class="mt-0.5 size-4 shrink-0" /><span>{{ session('status') }}</span></div>
@endif
@if ($problems && $errors->has('poll'))
    <div class="alert-error mb-6" role="alert">{{ $errors->first('poll') }}</div>
@endif
