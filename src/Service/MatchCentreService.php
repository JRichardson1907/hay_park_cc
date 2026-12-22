<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Serializer\Encoder\DecoderInterface;

final readonly class MatchCentreService
{
    public function __construct(
        private DecoderInterface $decoder,
        #[Autowire('%kernel.project_dir%/data/fixtures.json')]
        private string $file,
    ) {
    }

    public function getDraw(): array
    {
        $draw = $this->decoder->decode(file_get_contents($this->file), 'json');
        $now = gmdate('Y-m-d\TH:i:s');
        foreach ($draw['matches'] as &$match) {
            $pending = 'UPCOMING' === $match['status'] && $match['start'] < $now;
            if ($pending) {
                $match['status'] = 'RESULT PENDING';
            }
            $match['group'] = 'UPCOMING' === $match['status'] ? 'Fixtures' : 'Results';
        }
        unset($match);

        usort($draw['matches'], static function (array $a, array $b): int {
            if ($a['group'] !== $b['group']) {
                return $a['group'] <=> $b['group'];
            }

            return 'Fixtures' === $a['group'] ? $a['start'] <=> $b['start'] : $b['start'] <=> $a['start'];
        });

        return $draw;
    }
}
