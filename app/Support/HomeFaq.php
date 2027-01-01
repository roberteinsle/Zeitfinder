<?php

namespace App\Support;

use App\Enums\RegistrationMode;

/**
 * Questions and answers on the home page. The page and its structured data (FAQPage) both read
 * them from here, because search engines require the two to be identical. Plain text only.
 */
final class HomeFaq
{
    /**
     * @return list<array{question: string, answer: string}>
     */
    public static function entries(): array
    {
        $account = match (Registration::mode()) {
            RegistrationMode::Open => __('Nein, du brauchst weder zum Erstellen noch zum Abstimmen ein Konto. Mit einem Konto findest du deine Umfragen aber jederzeit wieder.'),
            RegistrationMode::Invite => __('Zum Abstimmen nicht, dafür reicht der Link. Zum Erstellen von Umfragen brauchst du ein Konto. Das bekommst du mit einer Einladung, die du auf dieser Website anfragen kannst.'),
            RegistrationMode::Closed => __('Zum Abstimmen nicht, dafür reicht der Link. Zum Erstellen von Umfragen brauchst du ein Konto. Neue Konten gibt es zurzeit nicht.'),
        };

        return [
            [
                'question' => __('Was kostet Zeitfinder?'),
                'answer' => __('Zeitfinder ist kostenlos. Es gibt auch keine Werbung und keine Bezahlversion.'),
            ],
            [
                'question' => __('Brauche ich ein Konto?'),
                'answer' => $account,
            ],
            [
                'question' => __('Wie erstelle ich eine Terminumfrage?'),
                'answer' => __('Gib einen Titel ein, schlage bis zu :options Tage oder Zeitfenster vor und teile den Link per Messenger oder E-Mail. Sobald genug Antworten da sind, legst du den Termin fest.', ['options' => (int) config('zeitfinder.max_options_per_poll')]),
            ],
            [
                'question' => __('Wer sieht meine E-Mail-Adresse?'),
                'answer' => __('Weder die Organisierenden noch andere Teilnehmende sehen deine E-Mail-Adresse. Wir nutzen sie, damit jede Adresse nur einmal abstimmt und du Ergebnis und Termin per E-Mail bekommst.'),
            ],
            [
                'question' => __('Wann werden die Daten gelöscht?'),
                'answer' => __('Umfragen werden automatisch :months Monate nach dem letzten vorgeschlagenen Termin gelöscht. Wer die Umfrage erstellt hat, kann sie jederzeit selbst löschen.', ['months' => (int) config('zeitfinder.retention_months')]),
            ],
        ];
    }
}
