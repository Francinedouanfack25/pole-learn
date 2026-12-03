<?php

namespace App\Security;

use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

class UserChecker implements UserCheckerInterface
{
 public function checkPreAuth(UserInterface $user): void
 {
  if ($user instanceof User && $user->isDisabled()) {
   throw new CustomUserMessageAccountStatusException(
    'Ce compte est désactivé. Contacte le studio.'
   );
  }
 }

 public function checkPostAuth(
  UserInterface $user,
  ?TokenInterface $token = null
 ): void {}
}
