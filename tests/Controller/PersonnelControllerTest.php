<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class PersonnelControllerTest extends WebTestCase
{
    public function testPublicDirectory(): void
    {
        $client = static::createClient();
        $client->request('GET', '/personnel');
        self::assertResponseRedirects('/#personnel');

        $crawler = $client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('main a[href$="/edit"]');
        self::assertSame([
            'Chairman Richard Ewing',
            'Head Coach John Richardson',
            '1st Grade Captain Shaun Bulman',
            '3rd Grade Captain To be confirmed',
            '4th Grade Captain To be confirmed',
            '5th Grade Captain To be confirmed',
        ], $crawler->filter('#personnel dl > div')->each(static fn ($row) => $row->text()));
    }

    public function testGuestCannotEdit(): void
    {
        $client = static::createClient();
        $client->request('POST', '/personnel/1/edit', ['personnel' => ['name' => 'Invalid']]);
        self::assertResponseRedirects('/login');
    }

    public function testEditorCanConfirmAndClearACaptain(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');
        self::assertSelectorTextSame('nav a[href="/login"]', 'Log in');
        self::assertSelectorNotExists('#personnel a[href="/login"]');
        $client->clickLink('Log in');
        $client->submitForm('Sign in', ['_username' => 'editor', '_password' => 'test-editor']);
        self::assertResponseRedirects('/personnel');
        $client->followRedirect();
        self::assertResponseRedirects('/#personnel');
        $client->followRedirect();
        $client->clickLink('Edit 3rd Grade Captain');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextSame('main a[href="/#personnel"]', 'Cancel');

        $client->submitForm('Save changes', ['personnel[name]' => 'Test Captain', 'personnel[_token]' => 'invalid']);
        self::assertResponseStatusCodeSame(422);

        $client->request('GET', '/personnel/4/edit');
        $client->submitForm('Save changes', ['personnel[name]' => 'Test Captain']);
        self::assertResponseRedirects('/#personnel', 303);
        $client->followRedirect();
        self::assertSelectorTextContains('main', '3rd Grade Captain Test Captain');

        $client->clickLink('Edit 3rd Grade Captain');
        $client->submitForm('Save changes', ['personnel[name]' => '']);
        $client->followRedirect();
        self::assertSelectorNotExists('nav a[href="/login"]');
        self::assertSelectorTextSame('nav form[action="/logout"] button', 'Sign out');
        $client->submitForm('Sign out');
        $client->followRedirect();
        self::assertResponseRedirects('/#personnel');
        $client->followRedirect();
        self::assertSelectorTextSame('nav a[href="/login"]', 'Log in');
        self::assertSelectorTextContains('main', '3rd Grade Captain To be confirmed');
        self::assertSelectorNotExists('main a[href$="/edit"]');
    }
}
