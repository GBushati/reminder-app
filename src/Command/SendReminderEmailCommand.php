<?php

namespace App\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use App\Repository\AppointmentRepository;

#[AsCommand(
    name: 'app:send-reminder-email',
    description: 'Send reminder emails for appointments',
)]
class SendReminderEmailCommand extends Command
{
    public function __construct(
        private MailerInterface $mailer,
        private AppointmentRepository $appointmentRepository
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $appointments = $this->appointmentRepository->findAll();

        $io->info(sprintf('Found %d appointments', count($appointments)));

        foreach ($appointments as $appointment) {
            $needsReminder = $this->shouldSendReminder($appointment);

            $io->writeln(sprintf(
                'ID: %d | Date: %s | Description: %s | Reminder: %s | Send Today: %s',
                $appointment->getId(),
                $appointment->getDate()->format('Y-m-d'),
                $appointment->getDescription(),
                $appointment->getReminderTime(),
                $needsReminder ? 'YES' : 'NO'
            ));

            if ($needsReminder) {
                $subject = sprintf('Reminder: %s', $appointment->getDescription());
                $textContent = sprintf(
                    'This is a reminder for your appointment: %s on %s',
                    $appointment->getDescription(),
                    $appointment->getDate()->format('Y-m-d')
                );
                $htmlContent = sprintf(
                    '<p>This is a reminder for your appointment:</p><p><strong>%s</strong> on <strong>%s</strong></p>',
                    $appointment->getDescription(),
                    $appointment->getDate()->format('Y-m-d')
                );

                $email = (new Email())
                    ->from('genibushati23@gmail.com')
                    ->to('genibushati23@gmail.com')
                    ->subject($subject)
                    ->text($textContent)
                    ->html($htmlContent);

                try {
                    $this->mailer->send($email);
                    $io->success(sprintf('Reminder email sent for: %s', $appointment->getDescription()));
                } catch (\Exception $e) {
                    $io->error(sprintf('Failed to send email for %s: %s', $appointment->getDescription(), $e->getMessage()));
                }
            }
        }

        return Command::SUCCESS;
    }

    private function shouldSendReminder($appointment): bool
    {
        $appointmentDate = $appointment->getDate();
        $reminderInterval = $appointment->getReminderTime();
        $today = new \DateTime();


        $today->setTime(0, 0, 0);
        $appointmentDate = clone $appointmentDate;
        $appointmentDate->setTime(0, 0, 0);


        $reminderDate = clone $appointmentDate;

        switch ($reminderInterval) {
            case '2d':
                $reminderDate->modify('-2 days');
                break;
            case '1w':
                $reminderDate->modify('-1 week');
                break;
            case '2w':
                $reminderDate->modify('-2 weeks');
                break;
            default:
                return false;
        }


        return $today->format('Y-m-d') === $reminderDate->format('Y-m-d');
    }
}
