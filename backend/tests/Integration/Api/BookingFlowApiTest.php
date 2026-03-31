<?php

declare(strict_types=1);

namespace App\Tests\Integration\Api;

use App\Tests\Support\ApiSchemaTestTrait;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class BookingFlowApiTest extends WebTestCase
{
    use ApiSchemaTestTrait;

    public function testReservePayAndDownloadTicketPdf(): void
    {
        $client = static::createClient();
        $this->resetDatabase();
        $em = static::getContainer()->get('doctrine')->getManager();
        $data = $this->persistConcertWithOneSeat($em);
        $seatId = $data['seat']->getId();
        self::assertNotNull($seatId);

        $client->request(
            'POST',
            '/api/reservations',
            [],
            [],
            [
                'HTTP_ACCEPT' => 'application/json',
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode([
                'userEmail' => 'buyer@example.org',
                'seat' => '/api/seats/'.$seatId,
            ], JSON_THROW_ON_ERROR)
        );

        self::assertTrue(
            \in_array($client->getResponse()->getStatusCode(), [200, 201], true),
            'Expected 200 or 201 from reservation POST, got '.$client->getResponse()->getStatusCode()
        );

        /** @var array<string, mixed> $reservation */
        $reservation = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);
        $reservationId = $reservation['id'] ?? null;
        self::assertIsInt($reservationId);

        $client->request('POST', '/api/reservations/'.$reservationId.'/pay');
        self::assertResponseIsSuccessful();
        /** @var array<string, mixed> $paid */
        $paid = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('paid', $paid['status'] ?? null);
        self::assertNotEmpty($paid['ticketCode'] ?? null);

        $client->request('GET', '/api/reservations/'.$reservationId.'/ticket.pdf');
        self::assertResponseIsSuccessful();
        self::assertSame('application/pdf', $client->getResponse()->headers->get('Content-Type'));
        $raw = $client->getResponse()->getContent();
        self::assertIsString($raw);
        self::assertStringStartsWith('%PDF', $raw);
    }

    public function testReserveSameSeatTwiceSecondRequestFails(): void
    {
        $client = static::createClient();
        $this->resetDatabase();
        $em = static::getContainer()->get('doctrine')->getManager();
        $data = $this->persistConcertWithOneSeat($em);
        $seatId = $data['seat']->getId();
        self::assertNotNull($seatId);

        $payload = json_encode([
            'userEmail' => 'one@example.org',
            'seat' => '/api/seats/'.$seatId,
        ], JSON_THROW_ON_ERROR);

        $client->request('POST', '/api/reservations', [], [], [
            'HTTP_ACCEPT' => 'application/json',
            'CONTENT_TYPE' => 'application/json',
        ], $payload);
        self::assertTrue(\in_array($client->getResponse()->getStatusCode(), [200, 201], true));

        $client->request('POST', '/api/reservations', [], [], [
            'HTTP_ACCEPT' => 'application/json',
            'CONTENT_TYPE' => 'application/json',
        ], str_replace('one@', 'two@', $payload));

        self::assertSame(409, $client->getResponse()->getStatusCode());
    }
}
