<?php

namespace App\Form;

use App\Class\Contact;
use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\QueryBuilder;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ContactType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('firstName', TextType::class, [
                'label' => 'Ton prénom',
                'attr' => [
                    'autocomplete' => 'given-name',
                    'maxlength' => 120,
                ],
            ])
            ->add('lastName', TextType::class, [
                'label' => 'Ton nom',
                'attr' => [
                    'autocomplete' => 'family-name',
                    'maxlength' => 120,
                ],
            ])
            ->add('email', EmailType::class, [
                'label' => 'Ton adresse e-mail',
                'attr' => [
                    'autocomplete' => 'email',
                    'maxlength' => 180,
                ],
            ])
            ->add('recipient', EntityType::class, [
                'label' => 'Administrateur destinataire',
                'class' => User::class,
                'placeholder' => 'Choisir un administrateur',
                'choice_label' => static function (User $user): string {
                    return $user->getFirstName() . ' ' . $user->getLastName();
                },
                'query_builder' => static function (
                    UserRepository $repository
                ): QueryBuilder {
                    return $repository->createActiveAdminsQueryBuilder();
                },
                'invalid_message' => 'Choisis un administrateur disponible.',
            ])
            ->add('subject', TextType::class, [
                'label' => 'Sujet',
                'attr' => ['maxlength' => 180],
            ])
            ->add('message', TextareaType::class, [
                'label' => 'Ton message',
                'attr' => [
                    'rows' => 8,
                    'maxlength' => 5000,
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Contact::class,
        ]);
    }
}
