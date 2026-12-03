<?php

namespace App\Form;

use App\Entity\News;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Vich\UploaderBundle\Form\Type\VichImageType;

class NewsType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Titre de l’actualité',
                'empty_data' => '',
                'attr' => ['maxlength' => 120],
            ])
            ->add('content', TextareaType::class, [
                'label' => 'Contenu de l’actualité',
                'empty_data' => '',
                'attr' => ['rows' => 10],
            ])

            ->add('imageFile', VichImageType::class, [
                'label' => 'Image de l’actualité',
                'help' => 'JPEG, PNG ou WebP — maximum 2 Mo.',
                'required' => false,
                'allow_delete' => false,
                'download_uri' => false,
                'image_uri' => false,
                'attr' => [
                    'accept' => 'image/jpeg,image/png,image/webp',
                ],
            ])
            ->add('isPublished', CheckboxType::class, [
                'label' => 'Publier cette actualité',
                'required' => false,
                'help' => 'Une actualité masquée reste accessible dans l’administration.',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => News::class,
        ]);
    }
}
