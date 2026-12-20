<?php

namespace App\Form;

use App\Entity\Jeu;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;

class JeuType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('titre', TextType::class, [
                'label' => 'Titre du jeu',
            ])
            ->add('genre', ChoiceType::class, [
                'label' => 'Genre',
                'choices' => array_combine(Jeu::GENRES, Jeu::GENRES),
                'placeholder' => '-- Choisir un genre --',
            ])
            ->add('plateforme', ChoiceType::class, [
                'label' => 'Plateforme',
                'choices' => array_combine(Jeu::PLATEFORMES, Jeu::PLATEFORMES),
                'placeholder' => '-- Choisir une plateforme --',
            ])
            ->add('jaquette', FileType::class, [
                'label' => 'Jaquette (JPG, PNG ou WEBP, 2 Mo max)',
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new File(
                        maxSize: '2M',
                        mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
                        mimeTypesMessage: 'Veuillez envoyer une image JPG, PNG ou WEBP.',
                    ),
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Jeu::class,
        ]);
    }
}