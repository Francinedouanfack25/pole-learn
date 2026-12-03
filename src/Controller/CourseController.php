<?php

namespace App\Controller;

use App\Entity\Comment;
use App\Entity\User;
use App\Form\CommentType;
use App\Repository\CommentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use App\Repository\CategoryRepository;
use App\Repository\CourseRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class CourseController extends AbstractController
{
    #[Route('/formations', name: 'app_courses')]
    public function index(
        CourseRepository $courseRepository,
        CategoryRepository $categoryRepository
    ): Response {
        //recupère les formations publiées du plus recents aux plus anciennes
        $courses = $courseRepository->findBy(['isPublished' => true], ['createdAt' => 'DESC']);
        //récupère les catégories par ordre alphabetique.
        $categories = $categoryRepository->findBy([], ['name' => 'ASC']);
        return $this->render('course/index.html.twig', [
            'courses' => $courses,
            'categories' => $categories,

        ]);
    }
    #[Route('/formations/{slug}', name: 'app_course', methods: ['GET', 'POST'])]
    public function course(
        CourseRepository $repository,
        CommentRepository $commentRepository,
        Request $request,
        EntityManagerInterface $manager,
        string $slug
    ): Response {
        $course = $repository->findOneBy([
            'slug' => $slug,
            'isPublished' => true,
        ]);

        if ($course === null) {
            throw $this->createNotFoundException('Formation introuvable.');
        }

        // Un visiteur peut lire la page, mais seuls les membres peuvent envoyer le formulaire.
        if ($request->isMethod('POST')) {
            $this->denyAccessUnlessGranted('ROLE_USER');
        }

        $user = $this->getUser();
        $alreadyCommented = false;
        $form = null;

        if ($user instanceof User) {
            // Vérifie aussi les commentaires masqués : ils comptent dans la limite.
            $alreadyCommented = $commentRepository->findOneBy([
                'user' => $user,
                'course' => $course,
            ]) !== null;

            if (!$alreadyCommented) {
                $comment = new Comment();

                // Ces valeurs sont choisies côté serveur, pas dans le formulaire.
                $comment
                    ->setUser($user)
                    ->setCourse($course)
                    ->setCreatedAt(new \DateTimeImmutable());

                $form = $this->createForm(CommentType::class, $comment);
                $form->handleRequest($request);

                if ($form->isSubmitted() && $form->isValid()) {
                    $manager->persist($comment);
                    $manager->flush();

                    $this->addFlash('success', 'Ton commentaire a bien été publié.');

                    return $this->redirectToRoute('app_course', [
                        'slug' => $course->getSlug(),
                        'avis' => 1,
                    ]);
                }
            }
        }

        // La partie publique affiche uniquement les commentaires publiés.
        $comments = $commentRepository->findBy(
            ['course' => $course, 'isPublished' => true],
            ['createdAt' => 'DESC']
        );
        $ratingStats = $commentRepository->getRatingStats($course);

        return $this->render('course/details.html.twig', [
            'course' => $course,
            'comments' => $comments,
            'commentForm' => $form?->createView(),
            'alreadyCommented' => $alreadyCommented,
            'ratingStats' => $ratingStats,
            'showComments' => $request->isMethod('POST')
                || $request->query->getBoolean('avis'),
        ]);
    }
}
