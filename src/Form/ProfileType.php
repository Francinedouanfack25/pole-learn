<?php

namespace App\Form;

use Vich\UploaderBundle\Form\Type\VichImageType;
use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

class ProfileType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('firstName', TextType::class, [
                'label' => 'Ton prénom',
                'constraints' => [
                    new NotBlank(message: 'Indique ton prénom.'),
                    new Length(max: 120),
                ],
            ])
            ->add('lastName', TextType::class, [
                'label' => 'Ton nom',
                'constraints' => [
                    new NotBlank(message: 'Indique ton nom.'),
                    new Length(max: 120),
                ],
            ])
            ->add('email', EmailType::class, [
                'label' => 'Ton adresse e-mail',
                'constraints' => [
                    new NotBlank(message: 'Indique ton adresse e-mail.'),
                    new Email(message: 'Cette adresse e-mail est invalide.'),
                    new Length(max: 180),
                ],
            ])
            ->add('imageFile', VichImageType::class, [
                'label' => 'Ta photo de profil',
                'help' => 'JPEG, PNG ou WebP — maximum 2 Mo.',
                'required' => false,
                'allow_delete' => false,
                'download_uri' => false,
                'image_uri' => false,
                'attr' => [
                    'accept' => 'image/jpeg,image/png,image/webp',
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
        ]);
    }
}
