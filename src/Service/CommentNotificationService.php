<?php

namespace App\Service;

use App\Entity\Comment;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

class CommentNotificationService
{
 public function __construct(
  private readonly MailerInterface $mailer
 ) {}

 public function sendHiddenCommentEmail(Comment $comment): void
 {
  $author = $comment->getUser();
  $course = $comment->getCourse();

  if ($author === null || $course === null) {
   throw new \LogicException(
    'Le commentaire doit avoir un auteur et une formation.'
   );
  }

  $body = sprintf(
   "Bonjour %s,\n\n"
    . "Ton commentaire sur la formation « %s » a été masqué "
    . "par un administrateur.\n\n"
    . "Merci de reformuler ton commentaire pour qu’il respecte "
    . "les échanges bienveillants du studio.\n\n"
    . "L’équipe Pole Learn"
    . "Connecte-toi à ton profil Pole Learn pour modifier ton commentaire.\n\n",
   $author->getFirstName(),
   $course->getName()
  );

  $email = (new Email())
   ->from('bonjour@pole-learn.test')
   ->to($author->getEmail())
   ->subject('Ton commentaire sur Pole Learn')
   ->text($body);

  $this->mailer->send($email);
 }
}
