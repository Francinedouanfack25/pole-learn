<?php

namespace App\Controller;

use App\Class\Contact;
use App\Form\ContactType;
use App\Service\ContactMailerService;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Routing\Attribute\Route;

final class ContactController extends AbstractController
{
    #[Route('/contact', name: 'app_contact', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        ContactMailerService $contactMailer,
        LoggerInterface $logger
    ): Response {
        $contact = new Contact();

        $form = $this->createForm(ContactType::class, $contact);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $contactMailer->send($contact);

                $this->addFlash(
                    'contact_success',
                    'Ton message a bien été envoyé à l’administrateur choisi.'
                );

                return $this->redirectToRoute('app_contact');
            } catch (TransportExceptionInterface $exception) {
                $logger->error('Échec de l’envoi du formulaire de contact.', [
                    'exception' => $exception,
                ]);

                $form->addError(new FormError(
                    'Le message n’a pas pu être envoyé. Réessaie dans quelques instants.'
                ));
            }
        }

        return $this->render('contact/index.html.twig', [
            'form' => $form->createView(),
        ]);
    }
}
