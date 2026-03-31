<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\BookingService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ReservationPayController extends AbstractController
{
    #[Route('/api/reservations/{id}/pay', name: 'api_reservation_pay', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function __invoke(int $id, BookingService $bookingService): Response
    {
        try {
            $reservation = $bookingService->markPaid($id);
        } catch (\InvalidArgumentException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_NOT_FOUND);
        } catch (\RuntimeException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }

        return $this->json([
            'id' => $reservation->getId(),
            'status' => $reservation->getStatus()->value,
            'expiresAt' => $reservation->getExpiresAt()?->format(\DateTimeInterface::ATOM),
            'ticketCode' => $reservation->getTicketCode(),
            'userEmail' => $reservation->getUserEmail(),
        ]);
    }
}
