<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class MatchCentreControllerTest extends WebTestCase
{
    public function testMatchCentreOpensOnHomePage(): void
    {
        $client = static::createClient();
        $client->request('GET', '/match/centre');
        self::assertResponseRedirects('/#match-centre');
        $crawler = $client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('a[href="#match-centre"][data-matches="Results"]');
        self::assertSelectorExists('a[href="#match-centre"][data-matches="Fixtures"]');
        self::assertSelectorTextContains('#match-centre', 'Bunbury & Districts');
        self::assertSelectorTextNotContains('#match-centre', 'Example Cricket Club');
        self::assertSelectorExists('#match-centre .fixture-card');
        self::assertSelectorTextSame('#match-centre a.btn[href^="https://play.cricket.com.au/club/"]', 'Latest draws on PlayCricket');
        $cards = $crawler->filter('#match-centre .fixture-card');
        self::assertSelectorCount($cards->count(), '.fixture-card .fixture-round');
        self::assertSelectorCount($cards->count(), '.fixture-card a.btn-club[target="_blank"][rel="noopener"]');
        self::assertSelectorTextSame('.fixture-card[data-group="Fixtures"] a.btn-club', 'Match details');
        $completedCard = $crawler->filter('.fixture-status.completed')->first()->closest('.fixture-card');
        self::assertSame('View scorecard', $completedCard->filter('a.btn-club')->text());
        $times = [];
        $urls = [];
        foreach ($cards as $card) {
            self::assertStringContainsString('Hay Park', $card->textContent);
            $times[$card->getAttribute('data-group')][] = $card->getElementsByTagName('time')->item(0)->getAttribute('datetime');
            $url = $card->getElementsByTagName('a')->item(0)->getAttribute('href');
            self::assertStringStartsWith('https://play.cricket.com.au/match/', $url);
            $urls[] = $url;
        }

        self::assertSame(array_unique($urls), $urls);
        foreach ($times as $group => $values) {
            $expected = $values;
            if ('Fixtures' === $group) {
                sort($expected);
            } else {
                rsort($expected);
            }
            self::assertSame($expected, $values);
        }
    }
}
