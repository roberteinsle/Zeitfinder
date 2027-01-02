<?php

use Illuminate\Support\Facades\File;

it('gives every submit button with a visible text a loading text', function () {
    $missing = collect(File::allFiles(resource_path('views')))
        ->reject(fn ($file) => str_starts_with($file->getRelativePathname(), 'vendor'))
        ->flatMap(function ($file) {
            preg_match_all('/<button\b[^>]*>.*?<\/button>/s', $file->getContents(), $buttons);

            return collect($buttons[0])
                ->reject(fn (string $button) => str_contains($button, 'type="button"') && ! preg_match('/data-passkey-(login|register|confirm)/', $button))
                ->reject(fn (string $button) => str_contains($button, 'sr-only') || str_contains($button, "__('Abbrechen')"))
                ->reject(fn (string $button) => str_contains($button, 'data-busy="'))
                ->map(fn (string $button) => $file->getRelativePathname().': '.$button);
        });

    expect($missing->all())->toBe([]);
});

it('renders the loading text on the vote button', function () {
    [$poll] = createPoll();

    $this->get(route('polls.show', $poll))->assertOk()->assertSee('data-busy="Wird gesendet …"', false);
});
