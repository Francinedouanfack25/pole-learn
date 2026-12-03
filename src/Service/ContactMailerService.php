<?php

namespace App\Service;

use App\Class\Contact;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

class ContactMailerService
{
 public function __construct(
  private readonly MailerInterface $mailer
 ) {}

 public function send(Contact $contact): void
 {
  $senderEmail = $contact->getEmail();
  $recipientEmail = $contact->getRecipient()?->getEmail();

  if ($senderEmail === null || $recipientEmail === null) {
   throw new \LogicException(
    'Le message doit avoir un expéditeur et un destinataire.'
   );
  }

  $name = trim(
   $contact->getFirstName() . ' ' . $contact->getLastName()
  );

  $email = (new Email())
   ->from(new Address('bonjour@pole-learn.test', 'Pole Learn'))
   ->to($recipientEmail)
   ->replyTo(new Address($senderEmail, $name))
   ->subject('Contact Pole Learn — ' . $contact->getSubject())
   ->text(sprintf(
    "Message de %s\nAdresse e-mail : %s\n\n%s",
    $name,
    $senderEmail,
    $contact->getMessage()
   ));

  $this->mailer->send($email);
 }
}
