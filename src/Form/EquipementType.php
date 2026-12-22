<?php

namespace App\Form;

use App\Entity\Equipement;
use App\Enum\TypeEquipement;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;
use App\Entity\Jeu;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use App\Enum\StatutEquipement;

class EquipementType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', TextType::class, [
                'label' => 'Nom de l\'équipement',
            ])

            ->add('type',       EnumType::class, [
                'class' => TypeEquipement::class,
                'label' => 'Type',
                'placeholder' => '-- Choisir un type --',
                'choice_label' => fn    (TypeEquipement $type) =>      $type->label(),
            ])

            ->add('prixHeure', NumberType::class, [
                'label' => 'Prix par heure (DT)',
                'input' => 'string',
                'html5' => true,
                'scale' => 2,
                'attr' => ['step' => '0.01', 'min' => 0],
            ])

            ->add('capacite', IntegerType::class, [
                'label' => 'Capacité',
                'attr' => ['min' => 1],
            ])

            ->add('statut', EnumType::class, [
                'class' => StatutEquipement::class,
                'label' => 'Statut',
                'placeholder' => false,
                'choice_label' => fn (StatutEquipement $statut) => $statut->label(),
            ])
            
            ->add('photo', FileType::class, [
                'label' => 'Photo (JPG, PNG ou WEBP, 2 Mo max)',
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

            ->add('jeux', EntityType::class, [
                'class' => Jeu::class,
                'choice_label' => fn (Jeu $jeu) => $jeu->getTitre() . ' (' . $jeu->getPlateforme() . ')',
                    'multiple' => true,
                    'expanded' => true,
                    'required' => false,
                'label' => 'Jeux installés sur cet équipement',
            ])
        ;
        
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Equipement::class,
        ]);
    }
}