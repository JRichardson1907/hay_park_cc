<?php

namespace App\Tests\Controller;

use App\Service\MatchCentreService;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Serializer\Encoder\DecoderInterface;

final class WeekendTest extends WebTestCase
{
    private ?string $fixtures = null;

    protected function tearDown(): void
    {
        if ($this->fixtures) {
            unlink($this->fixtures);
        }

        parent::tearDown();
    }

    public function testWeekendGuideAndCalendar(): void
    {
        $client = static::createClient();
        $client->disableReboot();
        $clock = new MockClock('2027-01-25 08:00 Australia/Perth');
        $file = tempnam(sys_get_temp_dir(), 'weekend_');
        file_put_contents($file, json_encode([
            'updated' => '2027-01-24T10:00:00Z',
            'competition' => 'Test competition',
            'season' => 'Summer',
            'matches' => [
                $this->match('next', '2027-02-05T08:00:00Z'),
                $this->match('sunday', '2027-01-31T03:00:00Z'),
                $this->match('friday', '2027-01-28T23:00:00Z', true),
                $this->match('midweek', '2027-01-26T07:00:00Z'),
                $this->match('cancelled', '2027-01-30T00:00:00Z', status: 'ABANDONED'),
            ],
        ], JSON_THROW_ON_ERROR));
        $this->fixtures = $file;
        $decoder = static::getContainer()->get(DecoderInterface::class);
        static::getContainer()->set(MatchCentreService::class, new MatchCentreService($decoder, $clock, $file));

        $page = $client->request('GET', '/');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextSame('#weekend-title', 'This Weekend at Hay Park');
        self::assertSelectorCount(2, '.weekend-match');
        self::assertSelectorTextSame('.weekend-day h3 time', 'Friday 29 January 2027');
        self::assertSelectorTextSame('.weekend-match time', '7:00 am');
        self::assertSelectorTextSame('.weekend-match .weekend-badge', 'Away');
        self::assertSelectorTextSame('.weekend-match .is-home', 'Home');
        self::assertSelectorTextContains('.weekend-teams', 'vs Marist');
        self::assertSelectorExists('a.weekend-venue[href*="destination=Test%20Ground"]');
        $client->click($page->filter('.weekend-calendar')->first()->link());
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'text/calendar; charset=utf-8');
        $event = $client->getResponse()->getContent();
        foreach (explode("\r\n", $event) as $line) {
            self::assertLessThanOrEqual(75, strlen($line));
        }
        $event = str_replace("\r\n ", '', $event);
        self::assertStringContainsString('DTSTART:20270128T230000Z', $event);
        self::assertStringContainsString('SUMMARY:Marist vs Hay Park', $event);
        self::assertStringContainsString('LOCATION:Test Ground\\, Western Australia', $event);
        self::assertStringContainsString('URL:https://play.cricket.com.au/match/friday/test-match', $event);

        $clock->modify('+5 days');
        $client->request('GET', '/');
        self::assertSelectorCount(1, '.weekend-match');
        self::assertSelectorTextSame('.weekend-day h3 time', 'Sunday 31 January 2027');

        $clock->modify('+1 day +5 hours');
        $client->request('GET', '/');
        self::assertSelectorTextSame('#weekend-title', 'Next Up at Hay Park');
        self::assertSelectorTextSame('.weekend-day h3 time', 'Friday 5 February 2027');

        $clock->modify('+1 week');
        $client->request('GET', '/');
        self::assertSelectorNotExists('.weekend-match');
        self::assertSelectorTextContains('#weekend', 'No upcoming weekend matches');
        $client->request('GET', '/match/unknown.ics');
        self::assertResponseStatusCodeSame(404);
    }

    private function match(string $id, string $start, bool $away = false, string $status = 'UPCOMING'): array
    {
        $sides = [['name' => 'Hay Park', 'score' => ''], ['name' => 'Marist', 'score' => '']];

        return [
            'team' => 'Hay Park', 'grade' => 'First Grade', 'format' => 'T20', 'round' => 'Round 1',
            'sides' => $away ? array_reverse($sides) : $sides, 'result' => '', 'venue' => 'Test Ground',
            'start' => $start, 'status' => $status, 'url' => 'https://play.cricket.com.au/match/'.$id.'/test-match',
        ];
    }
}
