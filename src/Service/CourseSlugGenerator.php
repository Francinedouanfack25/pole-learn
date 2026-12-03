<?php

namespace App\Service;

use App\Repository\CourseRepository;
use Symfony\Component\String\Slugger\SluggerInterface;

class CourseSlugGenerator
{
 public function __construct(
  private readonly CourseRepository $courseRepository,
  private readonly SluggerInterface $slugger
 ) {}

 public function generate(string $name): string
 {
  // Réserve de la place pour un éventuel suffixe numérique.
  $base = $this->slugger
   ->slug($name)
   ->lower()
   ->slice(0, 220)
   ->toString();

  if ($base === '') {
   $base = 'formation';
  }

  $slug = $base;
  $number = 2;

  // Cherche un slug qui n’est pas encore utilisé.
  while ($this->courseRepository->count(['slug' => $slug]) > 0) {
   $slug = $base . '-' . $number;
   $number++;
  }

  return $slug;
 }
}
