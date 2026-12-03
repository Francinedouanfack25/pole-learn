<?php

namespace App\Class;

use App\Entity\User;
use Symfony\Component\Validator\Constraints as Assert;

class Contact
{
 #[Assert\NotBlank(
  message: 'Indique ton prénom.',
  normalizer: 'trim'
 )]
 #[Assert\Length(max: 120)]
 private ?string $firstName = null;

 #[Assert\NotBlank(
  message: 'Indique ton nom.',
  normalizer: 'trim'
 )]
 #[Assert\Length(max: 120)]
 private ?string $lastName = null;

 #[Assert\NotBlank(message: 'Indique ton adresse e-mail.')]
 #[Assert\Email(message: 'Indique une adresse e-mail valide.')]
 #[Assert\Length(max: 180)]
 private ?string $email = null;

 #[Assert\NotBlank(
  message: 'Indique le sujet de ton message.',
  normalizer: 'trim'
 )]
 #[Assert\Length(
  max: 180,
  maxMessage: 'Le sujet ne peut pas dépasser {{ limit }} caractères.'
 )]
 private ?string $subject = null;

 #[Assert\NotBlank(
  message: 'Rédige ton message.',
  normalizer: 'trim'
 )]
 #[Assert\Length(
  max: 5000,
  maxMessage: 'Le message ne peut pas dépasser {{ limit }} caractères.'
 )]
 private ?string $message = null;

 #[Assert\NotNull(message: 'Choisis un administrateur destinataire.')]
 private ?User $recipient = null;

 public function getFirstName(): ?string
 {
  return $this->firstName;
 }

 public function setFirstName(?string $firstName): static
 {
  $this->firstName = $firstName;

  return $this;
 }

 public function getLastName(): ?string
 {
  return $this->lastName;
 }

 public function setLastName(?string $lastName): static
 {
  $this->lastName = $lastName;

  return $this;
 }

 public function getEmail(): ?string
 {
  return $this->email;
 }

 public function setEmail(?string $email): static
 {
  $this->email = $email;

  return $this;
 }

 public function getSubject(): ?string
 {
  return $this->subject;
 }

 public function setSubject(?string $subject): static
 {
  $this->subject = $subject;

  return $this;
 }

 public function getMessage(): ?string
 {
  return $this->message;
 }

 public function setMessage(?string $message): static
 {
  $this->message = $message;

  return $this;
 }

 public function getRecipient(): ?User
 {
  return $this->recipient;
 }

 public function setRecipient(?User $recipient): static
 {
  $this->recipient = $recipient;

  return $this;
 }
}
