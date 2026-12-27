<?php

namespace App\Form;

use App\Entity\Inscription;
use App\Entity\Tournoi;
use App\Enum\StatutTournoi;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class InscriptionType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('tournoi', EntityType::class, [
                'class' => Tournoi::class,
                'choice_label' => 'titre',
                'label' => 'Choisir un tournoi',
                'placeholder' => 'Sélectionner un tournoi',
                'query_builder' => function (EntityRepository $er) {
                    return $er->createQueryBuilder('t')
                        ->where('t.statut = :statut')
                        ->setParameter('statut', StatutTournoi::OUVERT->value)
                        ->orderBy('t.dateDebut', 'ASC');
                },
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'S’inscrire au tournoi',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Inscription::class,
        ]);
    }
}
