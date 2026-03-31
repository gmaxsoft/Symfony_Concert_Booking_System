<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Reservation;
use App\Entity\Seat;
use App\Enum\ReservationStatus;
use App\Enum\SeatStatus;
use App\Message\ExpireReservationMessage;
use App\Repository\SeatRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\DelayStamp;
use Symfony\Component\Uid\Uuid;

class BookingService
{
    private const RESERVATION_TTL_MINUTES = 10;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly SeatRepository $seatRepository,
        private readonly MessageBusInterface $messageBus,
    ) {
    }

    public function reserve(int $seatId, string $userEmail): Reservation
    {
        $reservation = $this->entityManager->wrapInTransaction(function () use ($seatId, $userEmail): Reservation {
            $seat = $this->seatRepository->findAndLock($seatId);
            if (!$seat instanceof Seat) {
                throw new \InvalidArgumentException('Seat not found.');
            }

            if ($seat->getStatus() !== SeatStatus::Available) {
                throw new \RuntimeException('Seat is not available.');
            }

            $expiresAt = (new \DateTimeImmutable())->modify('+'.self::RESERVATION_TTL_MINUTES.' minutes');

            $reservation = (new Reservation())
                ->setSeat($seat)
                ->setUserEmail($userEmail)
                ->setExpiresAt($expiresAt)
                ->setStatus(ReservationStatus::Pending);

            $seat->setStatus(SeatStatus::Reserved);

            $this->entityManager->persist($reservation);

            return $reservation;
        });

        $id = $reservation->getId();
        if (null === $id) {
            throw new \LogicException('Reservation was not persisted.');
        }

        $delayMs = self::RESERVATION_TTL_MINUTES * 60 * 1000;
        $this->messageBus->dispatch(new ExpireReservationMessage($id), [new DelayStamp($delayMs)]);

        return $reservation;
    }

    public function markPaid(int $reservationId): Reservation
    {
        return $this->entityManager->wrapInTransaction(function () use ($reservationId): Reservation {
            $reservation = $this->entityManager->find(Reservation::class, $reservationId, LockMode::PESSIMISTIC_WRITE);
            if (!$reservation instanceof Reservation) {
                throw new \InvalidArgumentException('Reservation not found.');
            }

            if ($reservation->getStatus() !== ReservationStatus::Pending) {
                throw new \RuntimeException('Reservation cannot be paid in its current state.');
            }

            $now = new \DateTimeImmutable();
            if ($reservation->getExpiresAt() <= $now) {
                throw new \RuntimeException('Reservation has expired.');
            }

            $reservation->setStatus(ReservationStatus::Paid);
            $reservation->setTicketCode((string) Uuid::v4());

            $seat = $reservation->getSeat();
            if (null !== $seat) {
                $seat->setStatus(SeatStatus::Sold);
            }

            return $reservation;
        });
    }
}
