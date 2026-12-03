<?php

namespace App\Controller\Admin;

use App\Repository\NewsRepository;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Entity\News;
use App\Form\NewsType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;

#[IsGranted('ROLE_ADMIN')]
final class AdminNewsController extends AbstractController
{
    #[Route('/admin/actualites', name: 'app_admin_news', methods: ['GET'])]
    public function index(
        Request $request,
        NewsRepository $newsRepository,
        PaginatorInterface $paginator
    ): Response {
        
        $page = max(1, $request->query->getInt('page', 1));

        // Répartit les résultats sur des pages de 10 actualités.
        $news = $paginator->paginate(
            $newsRepository->findForAdmin(),
            $page,
            10,
            ['pageOutOfRange' => 'fix']
        );

        return $this->render('admin/admin_news/index.html.twig', [
            'news' => $news,
        ]);
    }
    #[Route(
        '/admin/actualites/nouvelle',
        name: 'app_admin_news_new',
        methods: ['GET', 'POST']
    )]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        SluggerInterface $slugger
    ): Response {
        // Une nouvelle actualité est masquée par défaut.
        $news = new News();
        $news->setIsPublished(false);

        $form = $this->createForm(NewsType::class, $news);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Ces informations sont renseignées automatiquement.
            $news->setCreatedAt(new \DateTimeImmutable());
            $news->setSlug(
                $slugger->slug($news->getName())->lower()->toString()
            );

            $entityManager->persist($news);
            $entityManager->flush();

            $this->addFlash(
                'success',
                'L’actualité a bien été créée.'
            );

            return $this->redirectToRoute('app_admin_news');
        }

        return $this->render('admin/admin_news/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }
    #[Route(
        '/admin/actualites/{id}/modifier',
        name: 'app_admin_news_edit',
        methods: ['GET', 'POST'],
        requirements: ['id' => '\d+']
    )]
    public function edit(
        #[MapEntity(id: 'id')] News $news,
        Request $request,
        EntityManagerInterface $entityManager,
        SluggerInterface $slugger
    ): Response {
        // Le formulaire est prérempli avec les données de cette actualité.
        $form = $this->createForm(NewsType::class, $news);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $news->setUpdatedAt(new \DateTimeImmutable());
            $news->setSlug(
                $slugger->slug($news->getName())->lower()->toString()
            );

            $entityManager->flush();

            $this->addFlash(
                'success',
                'L’actualité a bien été modifiée.'
            );

            return $this->redirectToRoute('app_admin_news');
        }

        return $this->render('admin/admin_news/edit.html.twig', [
            'form' => $form->createView(),
            'news' => $news,
        ]);
    }
    #[Route(
        '/admin/actualites/{id}/publication',
        name: 'app_admin_news_publication',
        methods: ['POST'],
        requirements: ['id' => '\d+']
    )]
    public function publication(
        #[MapEntity(id: 'id')] News $news,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        // Vérifie le jeton de protection du formulaire.
        if (!$this->isCsrfTokenValid(
            'toggle-news-' . $news->getId(),
            $request->request->getString('_token')
        )) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        // Inverse le statut actuel.
        $news->setIsPublished(!$news->isPublished());
        $news->setUpdatedAt(new \DateTimeImmutable());

        $entityManager->flush();

        $this->addFlash(
            'success',
            $news->isPublished()
                ? 'L’actualité est maintenant publiée.'
                : 'L’actualité est maintenant masquée.'
        );

        return $this->redirectToRoute('app_admin_news', [
            'page' => max(1, $request->request->getInt('page', 1)),
        ]);
    }
    #[Route(
        '/admin/actualites/{id}/supprimer',
        name: 'app_admin_news_delete',
        methods: ['POST'],
        requirements: ['id' => '\d+']
    )]
    public function delete(
        #[MapEntity(id: 'id')] News $news,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        if (!$this->isCsrfTokenValid(
            'delete-news-' . $news->getId(),
            $request->request->getString('_token')
        )) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $entityManager->remove($news);
        $entityManager->flush();

        $this->addFlash(
            'success',
            'L’actualité a bien été supprimée.'
        );

        return $this->redirectToRoute('app_admin_news', [
            'page' => max(1, $request->request->getInt('page', 1)),
        ]);
    }
}
