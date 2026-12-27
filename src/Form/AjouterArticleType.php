
<?php

namespace App\Form;

use App\Entity\LigneVente;
use App\Entity\ProduitConsommable;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class AjouterArticleType extends AbstractType
{
    public function buildForm(
        FormBuilderInterface $builder,
        array $options
    ): void {
        $builder
            ->add('produit', EntityType::class, [
                'class' => ProduitConsommable::class,
                'choice_label' => 'nom',
                'placeholder' => 'Choisir un produit',
                'label' => 'Produit',
                'query_builder' => function ($repository) {
                    return $repository->createQueryBuilder('p')
                        ->andWhere('p.estActif = :actif')
                        ->andWhere('p.stock > 0')
                        ->setParameter('actif', true)
                        ->orderBy('p.nom', 'ASC');
                },
            ])
            ->add('quantite', IntegerType::class, [
                'label' => 'Quantité',
                'data' => 1,
                'attr' => [
                    'min' => 1,
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => LigneVente::class,
        ]);
    }
}
