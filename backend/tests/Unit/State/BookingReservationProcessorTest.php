<?php

declare(strict_types=1);

namespace App\Tests\Unit\State;

use ApiPlatform\Metadata\Post;
use App\Entity\Reservation;
use App\Entity\Seat;
use App\Service\BookingService;
use App\State\BookingReservationProcessor;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

final class BookingReservationProcessorTest extends TestCase
{
    public function testProcessCallsBookingServiceReserve(): void
    {
        $seat = $this->createStub(Seat::class);
        $seat->method('getId')->willReturn(42);

        $input = (new Reservation())
            ->setSeat($seat)
            ->setUserEmail('user@example.org');

        $expected = new Reservation();

        $booking = $this->createMock(BookingService::class);
        $booking->expects(self::once())
            ->method('reserve')
            ->with(42, 'user@example.org')
            ->willReturn($expected);

        $processor = new BookingReservationProcessor($booking);
        $result = $processor->process($input, new Post(), [], []);

        self::assertSame($expected, $result);
    }

    public function testProcessThrowsWhenSeatMissing(): void
    {
        $booking = $this->createMock(BookingService::class);
        $booking->expects(self::never())->method('reserve');

        $processor = new BookingReservationProcessor($booking);
        $input = (new Reservation())->setUserEmail('user@example.org');

        $this->expectException(BadRequestHttpException::class);
        $processor->process($input, new Post(), [], []);
    }

    public function testProcessMapsSeatNotAvailableToConflict(): void
    {
        $seat = $this->createStub(Seat::class);
        $seat->method('getId')->willReturn(1);

        $input = (new Reservation())
            ->setSeat($seat)
            ->setUserEmail('user@example.org');

        $booking = $this->createMock(BookingService::class);
        $booking->expects(self::once())
            ->method('reserve')
            ->willThrowException(new \RuntimeException('Seat is not available.'));

        $processor = new BookingReservationProcessor($booking);

        $this->expectException(ConflictHttpException::class);
        $processor->process($input, new Post(), [], []);
    }
}
