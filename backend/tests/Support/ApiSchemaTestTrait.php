<?php

declare(strict_types=1);

namespace App\Tests\Support;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;

trait ApiSchemaTestTrait
{
    private static bool $apiSchemaReady = false;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        if (self::$apiSchemaReady) {
            return;
        }

        self::bootKernel(['environment' => 'test']);
        $em = static::getContainer()->get('doctrine')->getManager();
        $tool = new SchemaTool($em);
        $meta = $em->getMetadataFactory()->getAllMetadata();
        if ([] !== $meta) {
            $tool->dropSchema($meta);
            $tool->createSchema($meta);
        }
        self::ensureKernelShutdown();
        self::$apiSchemaReady = true;
    }

    protected function resetDatabase(): void
    {
        $em = static::getContainer()->get('doctrine')->getManager();
        $conn = $em->getConnection();
        $conn->executeStatement('DELETE FROM reservations');
        $conn->executeStatement('DELETE FROM seats');
        $conn->executeStatement('DELETE FROM concerts');
        $em->clear();
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function decodeJsonCollection(string $json): array
    {
        /** @var array<string, mixed>|list<array<string, mixed>> $data */
        $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        if (isset($data['hydra:member']) && \is_array($data['hydra:member'])) {
            /** @var list<array<string, mixed>> */
            return $data['hydra:member'];
        }
        if (isset($data['member']) && \is_array($data['member'])) {
            /** @var list<array<string, mixed>> */
            return $data['member'];
        }
        if (\is_array($data) && array_is_list($data)) {
            /** @var list<array<string, mixed>> */
            return $data;
        }

        return [];
    }

    protected function persistConcertWithOneSeat(EntityManagerInterface $em): array
    {
        $concert = (new \App\Entity\Concert())
            ->setTitle('Test Concert')
            ->setDate(new \DateTimeImmutable('2030-06-15 20:00:00'))
            ->setLocation('Test Hall');

        $seat = (new \App\Entity\Seat())
            ->setConcert($concert)
            ->setRow('A')
            ->setNumber(1)
            ->setPrice('55.00')
            ->setStatus(\App\Enum\SeatStatus::Available);

        $em->persist($concert);
        $em->persist($seat);
        $em->flush();

        return ['concert' => $concert, 'seat' => $seat];
    }
}
