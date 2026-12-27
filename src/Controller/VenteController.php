

<?php

namespace App\Controller;

use App\Entity\LigneVente;
use App\Entity\User;
use App\Entity\Vente;
use App\Enum\StatutVente;
use App\Form\AjouterArticleType;
use App\Repository\VenteRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/vente')]
#[IsGranted('ROLE_USER')]
class VenteController extends AbstractController
{
    #[Route('/', name: 'app_vente_index', methods: ['GET'])]
    public function index(VenteRepository $repository): Response
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $this->render('vente/index.html.twig', [
            'ventes' => $repository->findBy(
                ['user' => $user],
                ['dateVente' => 'DESC']
            ),
        ]);
    }

    #[Route('/new', name: 'app_vente_new', methods: ['POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        if (!$this->isCsrfTokenValid(
            'new_vente',
            $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException(
                'Invalid CSRF token.'
            );
        }

        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $vente = new Vente();
        $vente->setUser($user);

        $entityManager->persist($vente);
        $entityManager->flush();

        $this->addFlash('success', 'Nouvelle vente créée.');

        return $this->redirectToRoute('app_vente_show', [
            'id' => $vente->getId(),
        ]);
    }

    #[Route(
        '/{id}',
        name: 'app_vente_show',
        methods: ['GET'],
        requirements: ['id' => '\d+']
    )]
    public function show(Vente $vente): Response
    {
        $this->checkVenteAccess($vente);

        return $this->render('vente/show.html.twig', [
            'vente' => $vente,
        ]);
    }

    #[Route(
        '/{id}/ajouter-article',
        name: 'app_vente_add_article',
        methods: ['GET', 'POST'],
        requirements: ['id' => '\d+']
    )]
    public function addArticle(
        Request $request,
        Vente $vente,
        EntityManagerInterface $entityManager
    ): Response {
        $this->checkVenteAccess($vente);

        if ($vente->getStatut() !== StatutVente::EN_COURS) {
            throw $this->createAccessDeniedException(
                'Cette vente ne peut plus être modifiée.'
            );
        }

        $ligne = new LigneVente();

        $form = $this->createForm(AjouterArticleType::class, $ligne);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $produit = $ligne->getProduit();

                if ($produit === null) {
                    throw new \InvalidArgumentException(
                        'Veuillez choisir un produit.'
                    );
                }

                $quantite = $ligne->getQuantite();

                if ($quantite <= 0) {
                    throw new \InvalidArgumentException(
                        'La quantité doit être supérieure à zéro.'
                    );
                }

                $ligneExistante = null;

                foreach ($vente->getLignesVente() as $existingLine) {
                    if ($existingLine->getProduit() === $produit) {
                        $ligneExistante = $existingLine;
                        break;
                    }
                }

                if ($ligneExistante !== null) {
                    $nouvelleQuantite =
                        $ligneExistante->getQuantite() + $quantite;

                    if ($produit->getStock() < $nouvelleQuantite) {
                        throw new \InvalidArgumentException(
                            'Stock insuffisant pour ce produit.'
                        );
                    }

                    $ligneExistante->setQuantite($nouvelleQuantite);
                } else {
                    $vente->ajouterArticle($produit, $quantite);
                }

                $vente->calculerTotal();
                $entityManager->flush();

                $this->addFlash('success', 'Article ajouté avec succès.');

                return $this->redirectToRoute('app_vente_show', [
                    'id' => $vente->getId(),
                ]);
            } catch (\InvalidArgumentException $exception) {
                $this->addFlash('danger', $exception->getMessage());
            }
        }

        return $this->render('vente/add_article.html.twig', [
            'vente' => $vente,
            'form' => $form->createView(),
        ]);
    }

    #[Route(
        '/{id}/ligne/{ligneId}/supprimer',
        name: 'app_vente_remove_article',
        methods: ['POST'],
        requirements: ['id' => '\d+', 'ligneId' => '\d+']
    )]
    public function removeArticle(
        Request $request,
        Vente $vente,
        int $ligneId,
        EntityManagerInterface $entityManager
    ): Response {
        $this->checkVenteAccess($vente);

        if ($vente->getStatut() !== StatutVente::EN_COURS) {
            throw $this->createAccessDeniedException();
        }

        if (!$this->isCsrfTokenValid(
            'remove_article_'.$ligneId,
            $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException(
                'Invalid CSRF token.'
            );
        }

        foreach ($vente->getLignesVente() as $ligne) {
            if ($ligne->getId() === $ligneId) {
                $vente->retirerLigne($ligne);
                $vente->calculerTotal();

                $entityManager->flush();

                $this->addFlash('success', 'Article supprimé.');

                return $this->redirectToRoute('app_vente_show', [
                    'id' => $vente->getId(),
                ]);
            }
        }

        throw $this->createNotFoundException('Article introuvable.');
    }

    #[Route(
        '/{id}/valider',
        name: 'app_vente_validate',
        methods: ['POST'],
        requirements: ['id' => '\d+']
    )]
    public function validate(
        Request $request,
        Vente $vente,
        EntityManagerInterface $entityManager
    ): Response {
        $this->checkVenteAccess($vente);

        if (!$this->isCsrfTokenValid(
            'validate_vente_'.$vente->getId(),
            $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException(
                'Invalid CSRF token.'
            );
        }

        if ($vente->getStatut() !== StatutVente::EN_COURS) {
            $this->addFlash('danger', 'Cette vente ne peut pas être validée.');

            return $this->redirectToRoute('app_vente_show', [
                'id' => $vente->getId(),
            ]);
        }

        try {
            $quantitesParProduit = [];

            foreach ($vente->getLignesVente() as $ligne) {
                $produit = $ligne->getProduit();

                if ($produit === null || !$produit->isEstActif()) {
                    throw new \LogicException(
                        'Un produit de cette vente est indisponible.'
                    );
                }

                $produitId = $produit->getId();

                if ($produitId === null) {
                    throw new \LogicException('Produit invalide.');
                }

                $quantitesParProduit[$produitId] =
                    ($quantitesParProduit[$produitId] ?? 0)
                    + $ligne->getQuantite();
            }

            foreach ($vente->getLignesVente() as $ligne) {
                $produit = $ligne->getProduit();
                $produitId = $produit->getId();

                if (
                    $produit->getStock()
                    < $quantitesParProduit[$produitId]
                ) {
                    throw new \LogicException(
                        'Stock insuffisant pour le produit : '
                        .$produit->getNom()
                    );
                }
            }

            $vente->valider();

            foreach ($vente->getLignesVente() as $ligne) {
                $produit = $ligne->getProduit();

                $produit->setStock(
                    $produit->getStock() - $ligne->getQuantite()
                );
            }

            $entityManager->flush();

            $this->addFlash('success', 'Vente validée avec succès.');
        } catch (\LogicException $exception) {
            $this->addFlash('danger', $exception->getMessage());
        }

        return $this->redirectToRoute('app_vente_show', [
            'id' => $vente->getId(),
        ]);
    }

    #[Route(
        '/{id}/annuler',
        name: 'app_vente_cancel',
        methods: ['POST'],
        requirements: ['id' => '\d+']
    )]
    public function cancel(
        Request $request,
        Vente $vente,
        EntityManagerInterface $entityManager
    ): Response {
        $this->checkVenteAccess($vente);

        if (!$this->isCsrfTokenValid(
            'cancel_vente_'.$vente->getId(),
            $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException(
                'Invalid CSRF token.'
            );
        }

        if ($vente->getStatut() !== StatutVente::EN_COURS) {
            $this->addFlash(
                'danger',
                'Seules les ventes en cours peuvent être annulées.'
            );
        } else {
            $vente->annuler();
            $entityManager->flush();

            $this->addFlash('success', 'Vente annulée.');
        }

        return $this->redirectToRoute('app_vente_index');
    }

    private function checkVenteAccess(Vente $vente): void
    {
        if ($vente->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }
    }
}
