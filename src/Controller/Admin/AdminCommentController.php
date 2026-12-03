<?php

namespace App\Controller\Admin;

use App\Entity\Comment;
use App\Repository\CommentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Service\CommentNotificationService;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

#[IsGranted('ROLE_ADMIN')]
final class AdminCommentController extends AbstractController
{
    #[Route('/admin/commentaires', name: 'app_admin_comments', methods: ['GET'])]
    public function index(CommentRepository $commentRepository): Response
    {
        $comments = $commentRepository->findForModeration();

        return $this->render('admin/admin_comment/index.html.twig', [
            'comments' => $comments,
        ]);
    }

    #[Route(
        '/admin/commentaires/{id}/publication',
        name: 'app_admin_comment_publication',
        requirements: ['id' => '\d+'],
        methods: ['POST']
    )]
    public function togglePublication(
        #[MapEntity(id: 'id')] Comment $comment,
        Request $request,
        EntityManagerInterface $manager,
        CommentNotificationService $notifications,
        LoggerInterface $logger
    ): Response {
        if (!$this->isCsrfTokenValid(
            'toggle-comment-' . $comment->getId(),
            $request->request->getString('_token')
        )) {
            throw $this->createAccessDeniedException(
                'Le jeton de sécurité est invalide.'
            );
        }

        $comment->setIsPublished(!$comment->isPublished());

        $manager->flush();

        if ($comment->isPublished()) {
            $this->addFlash(
                'success',
                'Le commentaire est maintenant visible.'
            );
        } else {
            try {
                $notifications->sendHiddenCommentEmail($comment);

                $this->addFlash(
                    'success',
                    'Le commentaire a été masqué et un avertissement a été envoyé.'
                );
            } catch (TransportExceptionInterface $exception) {
                $logger->error(
                    'Échec de l’avertissement après modération.',
                    [
                        'commentId' => $comment->getId(),
                        'exception' => $exception,
                    ]
                );

                $this->addFlash(
                    'warning',
                    'Le commentaire est masqué, mais l’e-mail n’a pas pu être envoyé.'
                );
            }
        }

        return $this->redirectToRoute('app_admin_comments');
    }
}
