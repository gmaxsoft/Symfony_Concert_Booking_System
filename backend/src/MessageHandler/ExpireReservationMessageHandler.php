<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Entity\Reservation;
use App\Enum\ReservationStatus;
use App\Enum\SeatStatus;
use App\Message\ExpireReservationMessage;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class ExpireReservationMessageHandler
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ReservationRepository $reservationRepository,
    ) {
    }

    public function __invoke(ExpireReservationMessage $message): void
    {
        $this->entityManager->wrapInTransaction(function () use ($message): void {
            $reservation = $this->reservationRepository->findAndLock($message->reservationId);
            if (!$reservation instanceof Reservation) {
                return;
            }

            if ($reservation->getStatus() !== ReservationStatus::Pending) {
                return;
            }

            $now = new \DateTimeImmutable();
            if ($reservation->getExpiresAt() > $now) {
                return;
            }

            $reservation->setStatus(ReservationStatus::Expired);
            $seat = $reservation->getSeat();
            if (null !== $seat && SeatStatus::Reserved === $seat->getStatus()) {
                $seat->setStatus(SeatStatus::Available);
            }
        });
    }
}
