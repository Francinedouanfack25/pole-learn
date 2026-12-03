<?php

namespace App\Controller;

use App\Form\ChangePasswordType;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use App\Entity\User;
use App\Form\ProfileType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Entity\Comment;
use App\Form\CommentType;
use App\Repository\CommentRepository;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;

#[IsGranted('ROLE_USER')] //renvoie un utilisateur non connecté vers la page de connexion
final class ProfileController extends AbstractController
{
    #[Route('/profil', name: 'app_profile', methods: ['GET'])]
    public function index(CommentRepository $commentRepository): Response
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $this->render('profile/index.html.twig', [
            'hiddenComments' => $commentRepository->findHiddenForUser($user),
        ]);
    }
    #[Route('/profil/modifier', name: 'app_profile_edit')]
    public function edit(
        Request $request,
        EntityManagerInterface $manager
    ): Response {
    // Modifie uniquement le compte du membre actuellement connecté.
        /** @var User $user */
        $user = $this->getUser();

        $form = $this->createForm(ProfileType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $user->setUpdatedAt(new \DateTimeImmutable());

            // L’utilisateur existe déjà : flush suffit pour enregistrer les changements.
            $manager->flush();

            $this->addFlash('success', 'Ton profil a bien été mis à jour.');

            return $this->redirectToRoute('app_profile');
        }

        return $this->render('profile/edit.html.twig', [
            'form' => $form,
        ]);
    }
    #[Route('/profil/mot-de-passe', name: 'app_profile_password')]
    public function changePassword(
        Request $request,
        EntityManagerInterface $manager,
        UserPasswordHasherInterface $hasher,
        Security $security
    ): Response {
        /** @var User $user */
        $user = $this->getUser();

        $form = $this->createForm(ChangePasswordType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $plainPassword = $form->get('plainPassword')->getData();

            // Enregistre uniquement le mot de passe haché.
            $user->setPassword(
                $hasher->hashPassword($user, $plainPassword)
            );

            $user->setUpdatedAt(new \DateTimeImmutable());
            $manager->flush();

            // Termine la session pour demander une nouvelle connexion.
            return $security->logout(false)
                ?? $this->redirectToRoute('app_login');
        }

        return $this->render('profile/password.html.twig', [
            'form' => $form,
        ]);
    }
    #[Route(
        '/profil/commentaires/{id}/reformuler',
        name: 'app_profile_comment_rewrite',
        requirements: ['id' => '\d+'],
        methods: ['GET', 'POST']
    )]
    public function rewriteComment(
        #[MapEntity(id: 'id')] Comment $comment,
        Request $request,
        EntityManagerInterface $manager
    ): Response {
        $user = $this->getUser();
        $author = $comment->getUser();

        // Seul l’auteur peut reformuler ce commentaire.
        if (
            !$user instanceof User
            || $author === null
            || $author->getId() !== $user->getId()
        ) {
            throw $this->createAccessDeniedException(
                'Tu peux modifier uniquement tes propres commentaires.'
            );
        }

        if ($comment->isPublished()) {
            throw $this->createAccessDeniedException(
                'Seuls les commentaires masqués peuvent être reformulés.'
            );
        }

        $form = $this->createForm(CommentType::class, $comment);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // La nouvelle version attend la vérification d’un administrateur.
            $comment->setIsPublished(false);

            $manager->flush();

            $this->addFlash(
                'success',
                'Ta nouvelle version est enregistrée. Elle reste masquée jusqu’à sa validation par un administrateur.'
            );

            return $this->redirectToRoute('app_profile');
        }

        return $this->render('profile/rewrite_comment.html.twig', [
            'form' => $form->createView(),
            'comment' => $comment,
        ]);
    }
}
