{{-- Phone version of the results table: one card per option with the names behind each answer --}}
@php
    use App\Modules\Polls\Enums\Answer;
    use App\Support\DisplayTime;
    $finalId = $poll->final_option_id;
    $groups = [
        ['answer' => Answer::Yes, 'label' => __('Ja'), 'glyph' => 'check', 'cell' => 'cell-yes'],
        ['answer' => Answer::Maybe, 'label' => __('Wenn nötig'), 'glyph' => 'tilde', 'cell' => 'cell-maybe'],
        ['answer' => Answer::No, 'label' => __('Nein'), 'glyph' => 'x', 'cell' => 'cell-no'],
        ['answer' => null, 'label' => __('Noch keine Antwort'), 'glyph' => null, 'cell' => 'cell-no'],
    ];
@endphp
<ul class="mt-4 space-y-3 sm:hidden" data-results-list>
    @foreach ($poll->options as $option)
        @php
            $isFinal = $finalId === $option->id;
            $isBest = ! $finalId && $results->isBest($option);
        @endphp
        <li @class(['card p-4', 'ring-2 ring-ink/70' => $isFinal || $isBest])>
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <h3 class="text-lg leading-tight font-semibold">{{ DisplayTime::weekday($option->starts_at) }}, {{ DisplayTime::date($option->starts_at) }}</h3>
                    <p class="mt-0.5 text-sm text-zinc-600 dark:text-zinc-400">{{ $option->timeLabel() }}</p>
                </div>
                @if ($isFinal || $isBest)
                    <span class="inline-flex shrink-0 items-center gap-1 rounded-full bg-night px-2.5 py-1 text-xs font-semibold text-white"><x-glyph :name="$isFinal ? 'check' : 'star'" class="size-3.5" />{{ $isFinal ? __('Steht fest') : ($results->hasTie() ? __('Gleichstand') : __('Meiste Stimmen')) }}</span>
                @endif
            </div>
            <ul class="mt-3 space-y-2">
                @foreach ($groups as $group)
                    @php
                        $people = $poll->participants->filter(fn ($p) => $results->answer($p->id, $option->id) === $group['answer']);
                    @endphp
                    @if ($people->isNotEmpty())
                        <li class="flex items-start gap-3">
                            <span class="{{ $group['cell'] }} grid size-7 shrink-0 place-items-center rounded-lg" aria-hidden="true">@if ($group['glyph'])<x-glyph :name="$group['glyph']" class="size-4" />@else–@endif</span>
                            <div class="min-w-0 flex-1 pt-0.5">
                                <p class="text-sm font-semibold">{{ $people->count() }} {{ $group['label'] }}</p>
                                <p class="text-sm break-words text-zinc-600 dark:text-zinc-400">{{ $people->map(fn ($p) => $me && $me->id === $p->id ? $p->name.' ('.__('du').')' : $p->name)->implode(', ') }}</p>
                            </div>
                        </li>
                    @endif
                @endforeach
            </ul>
        </li>
    @endforeach
</ul>
