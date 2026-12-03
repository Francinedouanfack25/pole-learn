<?php

namespace App\Controller;

use App\Repository\CourseRepository;
use App\Repository\NewsRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(
        CourseRepository $courseRepository,
        NewsRepository $newsRepository
    ): Response {
        // Récupère les quatre dernières formations publiées.
        $courses = $courseRepository->findBy(
            ['isPublished' => true],
            ['createdAt' => 'DESC', 'id' => 'DESC'],
            4
        );

        // Récupère les quatre dernières actualités publiées.
        $news = $newsRepository->findBy(
            ['isPublished' => true],
            ['createdAt' => 'DESC', 'id' => 'DESC'],
            4
        );

        return $this->render('home/index.html.twig', [
            'courses' => $courses,
            'news' => $news,
        ]);
    }
    
}
