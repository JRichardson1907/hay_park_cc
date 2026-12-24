<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class HomeControllerTest extends WebTestCase
{
    public function testIndex(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextSame('.hero-actions a[href="#match-centre"][data-matches="Fixtures"]', 'View Fixtures');
        self::assertSelectorTextSame('.hero-actions a[href="#join"]', 'Join Our Club');
        self::assertSelectorExists('nav button.navbar-toggler[data-bs-target="#mainNavbar"][aria-expanded="false"]');
        self::assertSelectorTextSame('#mainNavbar a.btn[href="/#join"]', 'Join the Club');
        self::assertSelectorTextSame('#mainNavbar a.btn[href="/login"]', 'Log in');
        self::assertSelectorTextSame('nav a[href="/#personnel"]', 'Key Personnel');
        self::assertSelectorTextSame('footer a[href="/#personnel"]', 'Key Personnel');
        self::assertSelectorCount(1, 'section#personnel');
        self::assertSelectorTextSame('#personnel h2', 'Key Personnel');
    }

    public function testSponsorsAndFacebookTimeline(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorCount(8, '#sponsors img[alt]');
        foreach ($crawler->filter('#sponsors img') as $logo) {
            self::assertNotEmpty($logo->getAttribute('alt'));
            self::assertFileExists(dirname(__DIR__, 2).'/public'.$logo->getAttribute('src'));
        }

        $page = 'https://www.facebook.com/profile.php?id=61562518942005';
        self::assertSelectorExists('footer a[href="/#facebook"]');
        self::assertSelectorCount(1, '#facebook');
        self::assertSelectorTextSame('.hero-section #facebook h2', 'Club updates');
        self::assertSelectorTextSame('#facebook a.btn-club[href="'.$page.'"]', 'View on Facebook');
        self::assertSelectorExists('#facebook .rounded-4.overflow-hidden > iframe:not(.bg-white)');
        $src = $crawler->filter('#facebook iframe[data-controller="facebook"]')->attr('data-src');
        self::assertStringStartsWith('https://www.facebook.com/plugins/page.php?', $src);
        parse_str(parse_url($src, PHP_URL_QUERY), $options);
        self::assertSame($page, $options['href']);
        self::assertSame('timeline', $options['tabs']);
    }
}
