<?php

namespace App\Controller\Admin;

use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use App\Entity\Course;
use App\Form\CourseType;
use App\Repository\CourseRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Service\CourseSlugGenerator;

final class AdminCourseController extends AbstractController
{
    #[Route('/admin/formations', name: 'app_admin_courses', methods: ['GET'])]
    public function index(CourseRepository $courseRepository): Response
    {
        $courses = $courseRepository->findBy(
            [],
            ['createdAt' => 'DESC', 'id' => 'DESC']
        );

        return $this->render('admin/admin_course/index.html.twig', [
            'courses' => $courses,
        ]);
    }

    #[Route(
        '/admin/formations/nouvelle',
        name: 'app_admin_course_new',
        methods: ['GET', 'POST']
    )]
    public function newCourse(
        Request $request,
        EntityManagerInterface $manager,
        CourseSlugGenerator $slugGenerator
    ): Response {
        // Crée l’objet qui recevra les données du formulaire.
        $course = new Course();
        $course->setIsPublished(false);

        $form = $this->createForm(CourseType::class, $course);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Le nom est maintenant renseigné et validé.
            $course
                ->setCreatedAt(new \DateTimeImmutable())
                ->setSlug(
                    $slugGenerator->generate((string) $course->getName())
                );

            $manager->persist($course);
            $manager->flush();

            $this->addFlash(
                'success',
                'La formation a bien été créée.'
            );

            return $this->redirectToRoute('app_admin_courses');
        }

        return $this->render('admin/admin_course/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route(
        '/admin/formations/{id}/modifier',
        name: 'app_admin_course_edit',
        requirements: ['id' => '\d+'],
        methods: ['GET', 'POST']
    )]
    public function editCourse(
        #[MapEntity(id: 'id')] Course $course,
        Request $request,
        EntityManagerInterface $manager
    ): Response {
        $form = $this->createForm(CourseType::class, $course);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Conserve le slug existant pour garder la même adresse.
            $course->setUpdatedAt(new \DateTimeImmutable());

            $manager->flush();

            $this->addFlash(
                'success',
                'La formation a bien été modifiée.'
            );

            return $this->redirectToRoute('app_admin_courses');
        }

        return $this->render('admin/admin_course/edit.html.twig', [
            'form' => $form,
            'course' => $course,
        ]);
    }
    #[Route(
        '/admin/formations/{id}/publication',
        name: 'app_admin_course_publication',
        requirements: ['id' => '\d+'],
        methods: ['POST']
    )]
    public function togglePublication(
        #[MapEntity(id: 'id')] Course $course,
        Request $request,
        EntityManagerInterface $manager
    ): Response {
      
        if (!$this->isCsrfTokenValid(
            'toggle-course-' . $course->getId(),
            $request->request->getString('_token')
        )) {
            throw $this->createAccessDeniedException(
                'Le jeton de sécurité est invalide.'
            );
        }

        // Inverse le statut actuel.
        $course
            ->setIsPublished(!$course->isPublished())
            ->setUpdatedAt(new \DateTimeImmutable());

        $manager->flush();

        $this->addFlash(
            'success',
            $course->isPublished()
                ? 'La formation est maintenant publiée.'
                : 'La formation est maintenant masquée.'
        );

        return $this->redirectToRoute('app_admin_courses');
    }
    #[Route(
        '/admin/formations/{id}/supprimer',
        name: 'app_admin_course_delete',
        requirements: ['id' => '\d+'],
        methods: ['POST']
    )]
    public function deleteCourse(
        #[MapEntity(id: 'id')] Course $course,
        Request $request,
        EntityManagerInterface $manager,
        CourseRepository $courseRepository
    ): Response {
        if (!$this->isCsrfTokenValid(
            'delete-course-' . $course->getId(),
            $request->request->getString('_token')
        )) {
            throw $this->createAccessDeniedException(
                'Le jeton de sécurité est invalide.'
            );
        }

       
        $image = $course->getImage();

        if (
            $image !== null
            && $courseRepository->count(['image' => $image]) > 1
        ) {
            $course->setImage(null);
        }

        
        $program = $course->getProgram();

        if (
            $program !== null
            && $courseRepository->count(['program' => $program]) > 1
        ) {
            $course->setProgram(null);
        }

        $manager->remove($course);
        $manager->flush();

        $this->addFlash(
            'success',
            'La formation a bien été supprimée.'
        );

        return $this->redirectToRoute('app_admin_courses');
    }
}
