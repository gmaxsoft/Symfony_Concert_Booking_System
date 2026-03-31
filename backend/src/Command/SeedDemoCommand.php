<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Concert;
use App\Entity\Seat;
use App\Enum\SeatStatus;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:seed-demo', description: 'Insert a sample concert with a cinema-style seat map for local development')]
final class SeedDemoCommand extends Command
{
    private const DEMO_TITLE = 'Demo Symphony Night';

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
        parent::__construct();
    }

    #[\Override]
    protected function configure(): void
    {
        $this->addOption(
            'reset',
            null,
            InputOption::VALUE_NONE,
            'Remove existing demo concert and recreate the seat map (use after layout changes)'
        );
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $existing = $this->entityManager->getRepository(Concert::class)->findOneBy(['title' => self::DEMO_TITLE]);
        if (null !== $existing) {
            if (!$input->getOption('reset')) {
                $io->warning('Demo concert "'.self::DEMO_TITLE.'" already exists. Use --reset to replace it with the current layout.');

                return Command::SUCCESS;
            }
            $this->entityManager->remove($existing);
            $this->entityManager->flush();
        }

        $concert = (new Concert())
            ->setTitle(self::DEMO_TITLE)
            ->setDate(new \DateTimeImmutable('+30 days'))
            ->setLocation('National Philharmonic');

        $frontRows = range('A', 'E');
        $midRows = range('F', 'J');

        foreach (range('A', 'N') as $row) {
            $price = '39.99';
            if (\in_array($row, $frontRows, true)) {
                $price = '59.99';
            } elseif (\in_array($row, $midRows, true)) {
                $price = '49.99';
            }

            foreach (range(1, 18) as $num) {
                $seat = (new Seat())
                    ->setConcert($concert)
                    ->setRow($row)
                    ->setNumber($num)
                    ->setPrice($price)
                    ->setStatus(SeatStatus::Available);
                $concert->addSeat($seat);
            }
        }

        $this->entityManager->persist($concert);
        $this->entityManager->flush();

        $id = $concert->getId();
        $seatCount = 14 * 18;
        $io->success('Demo concert id '.(null !== $id ? (string) $id : '?').' with '.$seatCount.' seats (rows A–N, 18 seats per row, cinema layout).');

        return Command::SUCCESS;
    }
}
