<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Reservation;
use App\Service\BookingService;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * @implements ProcessorInterface<Reservation, Reservation>
 */
final class BookingReservationProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly BookingService $bookingService,
    ) {
    }

    #[\Override]
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Reservation
    {
        if (!$data instanceof Reservation) {
            throw new BadRequestHttpException('Invalid payload.');
        }

        $seat = $data->getSeat();
        if (null === $seat || null === $seat->getId()) {
            throw new BadRequestHttpException('Seat reference is required.');
        }

        if ('' === trim($data->getUserEmail())) {
            throw new BadRequestHttpException('User email is required.');
        }

        try {
            return $this->bookingService->reserve($seat->getId(), $data->getUserEmail());
        } catch (\RuntimeException $e) {
            throw new ConflictHttpException($e->getMessage(), $e);
        } catch (\InvalidArgumentException $e) {
            throw new BadRequestHttpException($e->getMessage(), $e);
        }
    }
}
