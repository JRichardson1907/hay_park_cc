<?php

namespace App\Service;

use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Serializer\Encoder\DecoderInterface;

final readonly class MatchCentreService
{
    public function __construct(
        private DecoderInterface $decoder,
        private ClockInterface $clock,
        #[Autowire('%kernel.project_dir%/data/fixtures.json')]
        private string $file,
    ) {
    }

    public function getDraw(): array
    {
        $draw = $this->decoder->decode(file_get_contents($this->file), 'json');
        $now = $this->clock->now()->setTimezone(new \DateTimeZone('Australia/Perth'));
        foreach ($draw['matches'] as &$match) {
            $pending = 'UPCOMING' === $match['status'] && new \DateTimeImmutable($match['start']) < $now;
            if ($pending) {
                $match['status'] = 'RESULT PENDING';
            }
            $match['id'] = explode('/', $match['url'])[4];
            $match['group'] = 'UPCOMING' === $match['status'] ? 'Fixtures' : 'Results';
        }
        unset($match);

        usort($draw['matches'], static function (array $a, array $b): int {
            if ($a['group'] !== $b['group']) {
                return $a['group'] <=> $b['group'];
            }

            return 'Fixtures' === $a['group'] ? $a['start'] <=> $b['start'] : $b['start'] <=> $a['start'];
        });

        $draw['weekend'] = $this->nextWeekend($draw['matches'], $now);

        return $draw;
    }

    private function nextWeekend(array $matches, \DateTimeImmutable $now): array
    {
        $week = null;
        $days = [];
        foreach ($matches as $match) {
            if ('Fixtures' !== $match['group']) {
                break;
            }

            $start = (new \DateTimeImmutable($match['start']))->setTimezone($now->getTimezone());
            if ($start->format('N') < 5) {
                continue;
            }

            $week ??= $start->format('o-W');
            if ($week !== $start->format('o-W')) {
                break;
            }

            $home = $match['team'] === $match['sides'][0]['name'];
            $match['home'] = $home;
            $match['opponent'] = $match['sides'][$home ? 1 : 0]['name'];
            $days[$start->format('Y-m-d')][] = $match;
        }

        return ['current' => $week === $now->format('o-W'), 'days' => $days];
    }
}
