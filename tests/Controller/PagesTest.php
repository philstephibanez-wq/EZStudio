<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class PagesTest extends WebTestCase
{
    public function testFrenchAndEnglishLandingPagesAreRendered(): void
    {
        $client = static::createClient();

        $client->request('GET', '/');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('html[lang="fr"]', 'EZStudio');
        self::assertSelectorTextContains('h1', 'Vos chansons');

        $client->request('GET', '/en');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('html[lang="en"]', 'EZStudio');
        self::assertSelectorTextContains('h1', 'Your songs');
    }

    public function testAllWorkspacePagesAreAvailableInBothLocales(): void
    {
        $client = static::createClient();

        foreach ([
            '/catalogue', '/en/catalogue',
            '/orchestrator', '/en/orchestrator',
            '/laboratory', '/en/laboratory',
        ] as $path) {
            $client->request('GET', $path);
            self::assertResponseIsSuccessful(sprintf('Expected %s to return HTTP 200.', $path));
        }
    }

    public function testDemoEndpointsReturnStaticJsonSnapshots(): void
    {
        $client = static::createClient();

        $client->request('GET', '/api/v1/orchestrator/queue');
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'application/json');

        $client->request('GET', '/api/v1/laboratory/jobs');
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'application/json');
    }
}
