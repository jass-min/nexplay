<?php

namespace App\Form;

use App\Entity\Equipement;
use App\Entity\Jeu;
use App\Entity\Tournoi;
use App\Enum\StatutEquipement;
use App\Enum\StatutTournoi;
use App\Repository\EquipementRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\All;
use Symfony\Component\Validator\Constraints\File;

class TournoiType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('titre', TextType::class, ['label' => 'Titre du tournoi'])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'attr' => ['rows' => 4],
            ])
            ->add('jeu', EntityType::class, [
                'class' => Jeu::class,
                'choice_label' => 'titre',
                'placeholder' => '-- Choisir un jeu --',
                'label' => 'Jeu concerné',
            ])
            ->add('dateDebut', DateTimeType::class, [
                'label' => 'Début',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
            ])
            ->add('dateFin', DateTimeType::class, [
                'label' => 'Fin',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
            ])
            ->add('nbrPlacesMax', IntegerType::class, [
                'label' => 'Nombre maximal de places',
                'attr' => ['min' => 1],
            ])
            ->add('fraisInscription', NumberType::class, [
                'label' => "Frais d'inscription (DT)",
                'input' => 'string',
                'html5' => true,
                'scale' => 2,
                'attr' => ['step' => '0.01', 'min' => 0],
            ])
            ->add('statut', EnumType::class, [
                'class' => StatutTournoi::class,
                'label' => 'Statut',
                'placeholder' => false,
                'choice_label' => fn (StatutTournoi $s) => $s->label(),
            ])
            ->add('equipements', EntityType::class, [
                'class' => Equipement::class,
                'label' => 'Équipements mobilisés pendant le tournoi',
                'choice_label' => fn (Equipement $e) => $e->getNom() . ' (' . $e->getType()?->label() . ')',
                // Seuls les équipements ACTIFS peuvent être mobilisés.
                'query_builder' => fn (EquipementRepository $repo) => $repo->createQueryBuilder('e')
                    ->where('e.statut = :actif')
                    ->setParameter('actif', StatutEquipement::ACTIF->value)
                    ->orderBy('e.nom', 'ASC'),
                'multiple' => true,
                'expanded' => true,
                'required' => false,
            ])
            ->add('affiche', FileType::class, [
                'label' => 'Affiche (JPG, PNG ou WEBP, 2 Mo max)',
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
            ->add('galerie', FileType::class, [
                'label' => 'Photos de la galerie (plusieurs possibles)',
                'mapped' => false,
                'required' => false,
                'multiple' => true,
                'constraints' => [
                    new All([
                        new File(
                            maxSize: '2M',
                            mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
                            mimeTypesMessage: 'Chaque photo doit être une image JPG, PNG ou WEBP.',
                        ),
                    ]),
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Tournoi::class,
        ]);
    }
}