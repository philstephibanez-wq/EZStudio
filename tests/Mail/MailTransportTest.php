<?php

declare(strict_types=1);

namespace App\Tests\Mail;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mailer\Transport\TransportNameStamp;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Header\UnstructuredHeader;

final class MailTransportTest extends KernelTestCase
{
    public function testSendViaTransport(): void
    {
        $to = $_ENV['MAIL_TEST_TO']
            ?? $_SERVER['MAIL_TEST_TO']
            ?? (getenv('MAIL_TEST_TO') ?: '');

        if (!is_string($to) || $to === '') {
            $this->markTestSkipped('Definir MAIL_TEST_TO dans .env.test.local pour executer le test reel.');
        }

        $from = $_ENV['MAIL_TEST_FROM']
            ?? $_SERVER['MAIL_TEST_FROM']
            ?? (getenv('MAIL_TEST_FROM') ?: null)
            ?? $_ENV['MAILER_FROM']
            ?? $_SERVER['MAILER_FROM']
            ?? $_ENV['MAIL_TO']
            ?? $_SERVER['MAIL_TO']
            ?? 'philstephibanez@gmail.com';

        $transport = $_ENV['MAIL_TEST_TRANSPORT']
            ?? $_SERVER['MAIL_TEST_TRANSPORT']
            ?? (getenv('MAIL_TEST_TRANSPORT') ?: 'gmail');

        self::bootKernel();
        $mailer = self::getContainer()->get(MailerInterface::class);

        $email = (new Email())
            ->from((string) $from)
            ->to($to)
            ->subject('Test PHPUnit EZStudio (' . date('Y-m-d H:i:s') . ')')
            ->text("Test d'envoi depuis PHPUnit.\n")
            ->html('<p>Test d\'envoi depuis <strong>PHPUnit</strong>.</p>');

        $envelope = Envelope::create($email);

        if (is_string($transport) && $transport !== '') {
            $email->getHeaders()->add(new UnstructuredHeader('X-Transport', $transport));
            $envelope = $envelope->with(new TransportNameStamp($transport));
        }

        $mailer->send($email, $envelope);

        $this->addToAssertionCount(1);
    }
}
