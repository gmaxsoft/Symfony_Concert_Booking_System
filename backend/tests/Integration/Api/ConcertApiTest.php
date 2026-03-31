<?php

declare(strict_types=1);

namespace App\Tests\Integration\Api;

use App\Tests\Support\ApiSchemaTestTrait;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ConcertApiTest extends WebTestCase
{
    use ApiSchemaTestTrait;

    public function testConcertsCollectionReturnsSeededConcert(): void
    {
        $client = static::createClient();
        $this->resetDatabase();
        $em = static::getContainer()->get('doctrine')->getManager();
        $this->persistConcertWithOneSeat($em);

        $client->request('GET', '/api/concerts', server: [
            'HTTP_ACCEPT' => 'application/json',
        ]);

        self::assertResponseIsSuccessful();
        $items = $this->decodeJsonCollection($client->getResponse()->getContent() ?: '[]');
        self::assertGreaterThanOrEqual(1, \count($items));
        self::assertSame('Test Concert', $items[0]['title'] ?? null);
    }

    public function testSeatsFilteredByConcertIri(): void
    {
        $client = static::createClient();
        $this->resetDatabase();
        $em = static::getContainer()->get('doctrine')->getManager();
        $data = $this->persistConcertWithOneSeat($em);
        $concertId = $data['concert']->getId();
        self::assertNotNull($concertId);

        $client->request('GET', '/api/seats?concert='.rawurlencode('/api/concerts/'.$concertId), server: [
            'HTTP_ACCEPT' => 'application/json',
        ]);

        self::assertResponseIsSuccessful();
        $items = $this->decodeJsonCollection($client->getResponse()->getContent() ?: '[]');
        self::assertCount(1, $items);
        self::assertSame('A', $items[0]['row'] ?? null);
        self::assertSame(1, $items[0]['number'] ?? null);
    }
}
