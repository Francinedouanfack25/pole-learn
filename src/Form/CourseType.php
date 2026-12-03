<?php

namespace App\Form;

use Vich\UploaderBundle\Form\Type\VichFileType;
use Vich\UploaderBundle\Form\Type\VichImageType;
use App\Entity\Category;
use App\Entity\Course;
use App\Entity\Level;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;


class CourseType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom de la formation',
                'empty_data' => '',
                'attr' => ['maxlength' => 120],
            ])
            ->add('smallDescription', TextareaType::class, [
                'label' => 'Description courte',
                'help' => 'Ce texte sera affiché sur les cartes des formations.',
                'attr' => ['rows' => 3],

            ])
            ->add('fullDescription', TextareaType::class, [
                'label' => 'Description complète et programme',
                'attr' => ['rows' => 8],

            ])
            ->add('duration', TextType::class, [
                'label' => 'Durée',
                'attr' => ['placeholder' => 'Par exemple : 1 h 30'],

            ])
            ->add('price', MoneyType::class, [
                'label' => 'Prix',
                'currency' => 'EUR',
                'input' => 'string',
                'scale' => 2,
                'invalid_message' => 'Indique un prix valide.',

            ])
            ->add('category', EntityType::class, [
                'label' => 'Catégorie',
                'class' => Category::class,
                'choice_label' => 'name',
                'placeholder' => 'Choisir une catégorie',

            ])
            ->add('level', EntityType::class, [
                'label' => 'Niveau',
                'class' => Level::class,
                'choice_label' => 'name',
                'placeholder' => 'Choisir un niveau',
            ])
            ->add('imageFile', VichImageType::class, [
                'label' => 'Image de la formation',
                'help' => 'JPEG, PNG ou WebP — maximum 2 Mo.',
                'required' => false,
                'allow_delete' => false,
                'download_uri' => false,
                'image_uri' => false,
                'attr' => [
                    'accept' => 'image/jpeg,image/png,image/webp',
                ],
            ])
            ->add('programFile', VichFileType::class, [
                'label' => 'Programme PDF',
                'help' => 'Un fichier PDF de moins de 2 Mo.',
                'required' => false,
                'allow_delete' => false,
                'download_uri' => false,
                'attr' => [
                    'accept' => '.pdf,application/pdf',
                ],
            ])
            ->add('isPublished', CheckboxType::class, [
                'label' => 'Publier cette formation',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Course::class,
        ]);
    }
}
