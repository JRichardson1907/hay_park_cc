<?php

namespace App\Service;

final readonly class MatchCalendar
{
    public function __construct(private MatchCentreService $matchCentre)
    {
    }

    public function event(string $id): ?string
    {
        $draw = $this->matchCentre->getDraw();
        $match = array_find($draw['matches'], static fn (array $match): bool => $id === $match['id']);
        if (!$match) {
            return null;
        }

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Hay Park Cricket Club//Fixtures//EN',
            'BEGIN:VEVENT',
            'UID:'.$id.'@play.cricket.com.au',
            'DTSTAMP:'.$this->utc($draw['updated']),
            'DTSTART:'.$this->utc($match['start']),
            'SUMMARY:'.$this->escape(implode(' vs ', array_column($match['sides'], 'name'))),
            'LOCATION:'.$this->escape($match['venue'].', Western Australia'),
            'URL:'.$match['url'],
            'END:VEVENT',
            'END:VCALENDAR',
        ];

        // iCalendar content lines fold at 75 octets, including continuation spaces.
        $event = '';
        foreach ($lines as $line) {
            while (strlen($line) > 75) {
                $length = 75;
                while (0x80 === (ord($line[$length]) & 0xc0)) {
                    --$length;
                }
                $event .= substr($line, 0, $length)."\r\n";
                $line = ' '.substr($line, $length);
            }
            $event .= $line."\r\n";
        }

        return $event;
    }

    private function utc(string $date): string
    {
        return (new \DateTimeImmutable($date))->setTimezone(new \DateTimeZone('UTC'))->format('Ymd\THis\Z');
    }

    private function escape(string $text): string
    {
        return strtr($text, ['\\' => '\\\\', ',' => '\\,', ';' => '\\;', "\r\n" => '\\n', "\n" => '\\n', "\r" => '\\n']);
    }
}
