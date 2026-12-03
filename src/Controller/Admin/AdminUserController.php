<?php

namespace App\Controller\Admin;

use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Entity\User;
use App\Form\AdminUserType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[IsGranted('ROLE_ADMIN')]
final class AdminUserController extends AbstractController
{
    #[Route('/admin/utilisateurs', name: 'app_admin_users', methods: ['GET'])]
    public function index(
        UserRepository $userRepository,
        Request $request
    ): Response {
        // Nombre de comptes affichés par page.
        $limit = 10;

        // Compte tous les utilisateurs, y compris les comptes désactivés.
        $total = $userRepository->count([]);

        $totalPages = max(1, (int) ceil($total / $limit));

        $page = $request->query->getInt('page', 1);
        $page = max(1, min($page, $totalPages));

        $offset = ($page - 1) * $limit;

        $users = $userRepository->findBy(
            [],
            ['createdAt' => 'DESC', 'id' => 'DESC'],
            $limit,
            $offset
        );

        return $this->render('admin/admin_user/index.html.twig', [
            'users' => $users,
            'total' => $total,
            'page' => $page,
            'totalPages' => $totalPages,
        ]);
    }
    #[Route(
        '/admin/utilisateurs/nouveau',
        name: 'app_admin_user_new',
        methods: ['GET', 'POST']
    )]
    public function newUser(
        Request $request,
        EntityManagerInterface $manager,
        UserPasswordHasherInterface $passwordHasher
    ): Response {
        $user = new User();

        $form = $this->createForm(AdminUserType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Les nouveaux comptes sont des membres actifs.
            $user
                ->setRoles(['ROLE_USER'])
                ->setIsDisabled(false)
                ->setCreatedAt(new \DateTimeImmutable())
                ->setUpdatedAt(null)
                ->setLastLogAt(null)
                ->setImageName(null);

        // Récupère le champ non mappé du formulaire.
            /** @var string $plainPassword */
            $plainPassword = $form->get('plainPassword')->getData();

            // Enregistre uniquement le mot de passe haché.
            $user->setPassword(
                $passwordHasher->hashPassword($user, $plainPassword)
            );

            $manager->persist($user);
            $manager->flush();

            $this->addFlash(
                'success',
                'Le compte utilisateur a bien été créé.'
            );

            return $this->redirectToRoute('app_admin_users');
        }

        return $this->render('admin/admin_user/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }
    #[Route(
        '/admin/utilisateurs/{id}/promouvoir',
        name: 'app_admin_user_promote',
        requirements: ['id' => '\d+'],
        methods: ['POST']
    )]
    public function promoteUser(
        #[MapEntity(id: 'id')] User $user,
        Request $request,
        EntityManagerInterface $manager
    ): Response {
        if (!$this->isCsrfTokenValid(
            'promote-user-' . $user->getId(),
            $request->request->getString('_token')
        )) {
            throw $this->createAccessDeniedException(
                'Le jeton de sécurité est invalide.'
            );
        }

        // Ajoute le rôle administrateur si le compte ne le possède pas déjà.
        if (!in_array('ROLE_ADMIN', $user->getRoles(), true)) {
            $roles = $user->getRoles();
            $roles[] = 'ROLE_ADMIN';

            $user
                ->setRoles(array_values(array_unique($roles)))
                ->setUpdatedAt(new \DateTimeImmutable());

            $manager->flush();

            $this->addFlash(
                'success',
                'Le compte possède maintenant le rôle Administrateur.'
            );
        }

        // Revient à la page du tableau depuis laquelle l’action a été lancée.
        return $this->redirectToRoute('app_admin_users', [
            'page' => max(1, $request->request->getInt('page', 1)),
        ]);
    }
    #[Route(
        '/admin/utilisateurs/{id}/activation',
        name: 'app_admin_user_toggle',
        requirements: ['id' => '\d+'],
        methods: ['POST']
    )]
    public function toggleUserStatus(
        #[MapEntity(id: 'id')] User $user,
        Request $request,
        EntityManagerInterface $manager
    ): Response {
        if (!$this->isCsrfTokenValid(
            'toggle-user-' . $user->getId(),
            $request->request->getString('_token')
        )) {
            throw $this->createAccessDeniedException(
                'Le jeton de sécurité est invalide.'
            );
        }


        // Empêche un administrateur de désactiver son propre compte.
        $currentUser = $this->getUser();

        if (
            $currentUser instanceof User
            && $currentUser->getId() === $user->getId()
        ) {
            throw $this->createAccessDeniedException(
                'Tu ne peux pas désactiver ton propre compte.'
            );
        }

        $user
            ->setIsDisabled(!$user->isDisabled())
            ->setUpdatedAt(new \DateTimeImmutable());

        $manager->flush();

        $this->addFlash(
            'success',
            $user->isDisabled()
                ? 'Le compte a été désactivé.'
                : 'Le compte a été réactivé.'
        );

        return $this->redirectToRoute('app_admin_users', [
            'page' => max(1, $request->request->getInt('page', 1)),
        ]);
    }
}
