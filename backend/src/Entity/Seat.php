<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Doctrine\Orm\Filter\SearchFilter;
use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use App\Enum\SeatStatus;
use App\Repository\SeatRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: SeatRepository::class)]
#[ORM\Table(name: 'seats')]
#[ORM\UniqueConstraint(name: 'seat_concert_row_number', columns: ['concert_id', 'row_label', 'number'])]
#[ApiFilter(SearchFilter::class, properties: ['concert' => 'exact'])]
#[ApiResource(
    operations: [
        new Get(),
        new GetCollection(),
    ],
)]
class Seat
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'seats')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Concert $concert = null;

    #[ORM\Column(name: 'row_label', length: 16)]
    #[Assert\NotBlank]
    private string $row = '';

    #[ORM\Column]
    #[Assert\Positive]
    private int $number = 0;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    #[Assert\PositiveOrZero]
    private string $price = '0.00';

    #[ORM\Column(enumType: SeatStatus::class)]
    private SeatStatus $status = SeatStatus::Available;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getConcert(): ?Concert
    {
        return $this->concert;
    }

    public function setConcert(?Concert $concert): static
    {
        $this->concert = $concert;

        return $this;
    }

    public function getRow(): string
    {
        return $this->row;
    }

    public function setRow(string $row): static
    {
        $this->row = $row;

        return $this;
    }

    public function getNumber(): int
    {
        return $this->number;
    }

    public function setNumber(int $number): static
    {
        $this->number = $number;

        return $this;
    }

    public function getPrice(): string
    {
        return $this->price;
    }

    public function setPrice(string $price): static
    {
        $this->price = $price;

        return $this;
    }

    public function getStatus(): SeatStatus
    {
        return $this->status;
    }

    public function setStatus(SeatStatus $status): static
    {
        $this->status = $status;

        return $this;
    }
}
