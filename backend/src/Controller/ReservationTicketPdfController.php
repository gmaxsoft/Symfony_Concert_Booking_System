<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Reservation;
use App\Enum\ReservationStatus;
use App\Repository\ReservationRepository;
use Dompdf\Dompdf;
use Dompdf\Options;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ReservationTicketPdfController extends AbstractController
{
    #[Route('/api/reservations/{id}/ticket.pdf', name: 'api_reservation_ticket_pdf', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function __invoke(int $id, ReservationRepository $reservationRepository): Response
    {
        $reservation = $reservationRepository->find($id);
        if (!$reservation instanceof Reservation) {
            throw $this->createNotFoundException();
        }

        if (ReservationStatus::Paid !== $reservation->getStatus()) {
            return $this->json(['error' => 'Reservation is not paid.'], Response::HTTP_BAD_REQUEST);
        }

        $code = $reservation->getTicketCode();
        if (null === $code || '' === $code) {
            return $this->json(['error' => 'Ticket not issued.'], Response::HTTP_BAD_REQUEST);
        }

        $writer = new PngWriter();
        $qrResult = $writer->write(new QrCode(data: $code, size: 200));
        $qrB64 = base64_encode($qrResult->getString());

        $seat = $reservation->getSeat();
        $concert = $seat?->getConcert();

        $title = $this->h($concert?->getTitle() ?? 'Concert');
        $when = $this->h($concert?->getDate()?->format('Y-m-d H:i') ?? '');
        $where = $this->h($concert?->getLocation() ?? '');
        $row = $this->h($seat?->getRow() ?? '');
        $num = $this->h((string) ($seat?->getNumber() ?? ''));
        $codeEsc = $this->h($code);

        $html = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8"/>
    <style>
        body { font-family: DejaVu Sans, sans-serif; padding: 24px; }
        h1 { font-size: 18px; }
        .meta { margin: 12px 0; font-size: 12px; }
    </style>
</head>
<body>
    <h1>{$title}</h1>
    <div class="meta"><strong>When:</strong> {$when}</div>
    <div class="meta"><strong>Where:</strong> {$where}</div>
    <div class="meta"><strong>Seat:</strong> {$row} / {$num}</div>
    <div class="meta"><strong>Ticket code:</strong> {$codeEsc}</div>
    <p><img src="data:image/png;base64,{$qrB64}" width="200" height="200" alt="QR" /></p>
</body>
</html>
HTML;

        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return new Response(
            $dompdf->output(),
            Response::HTTP_OK,
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="ticket-'.$id.'.pdf"',
            ]
        );
    }

    private function h(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}
