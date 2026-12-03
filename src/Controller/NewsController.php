<?php

namespace App\Controller;

use App\Repository\NewsRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class NewsController extends AbstractController
{
    #[Route('/actualites', name: 'app_news')]
    public function index(
        NewsRepository $newsRepository,
        Request $request
    ): Response {
        // Nombre d’actualités affichées sur une page.
        $limit = 6;

        // Compte uniquement les actualités publiées.
        $total = $newsRepository->count(['isPublished' => true]);

        // Calcule le nombre de pages, avec au minimum une page.
        $totalPages = max(1, (int) ceil($total / $limit));

        // Lit le numéro dans l’URL et le garde entre 1 et la dernière page.
        $page = $request->query->getInt('page', 1);
        $page = max(1, min($page, $totalPages));

        // Calcule combien d’actualités il faut passer.
        $offset = ($page - 1) * $limit;

        $news = $newsRepository->findBy(
            ['isPublished' => true],
            ['createdAt' => 'DESC', 'id' => 'DESC'],
            $limit,
            $offset
        );

        return $this->render('news/index.html.twig', [
            'news' => $news,
            'page' => $page,
            'totalPages' => $totalPages,
        ]);
    }
}