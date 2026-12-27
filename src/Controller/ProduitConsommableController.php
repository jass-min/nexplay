
<?php

namespace App\Controller;

use App\Entity\ProduitConsommable;
use App\Form\ProduitConsommableType;
use App\Repository\ProduitConsommableRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/produits-consommables')]
#[IsGranted('ROLE_ADMIN')]
class ProduitConsommableController extends AbstractController
{
    #[Route('/', name: 'app_produit_consommable_index', methods: ['GET'])]
    public function index(ProduitConsommableRepository $repository): Response
    {
        return $this->render('produit_consommable/index.html.twig', [
            'produits' => $repository->findBy([], ['id' => 'DESC']),
        ]);
    }

    #[Route('/new', name: 'app_produit_consommable_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $produit = new ProduitConsommable();

        $form = $this->createForm(ProduitConsommableType::class, $produit);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile|null $photoFile */
            $photoFile = $form->get('photoFile')->getData();

            if (!$photoFile) {
                $this->addFlash('danger', 'La photo du produit est obligatoire.');

                return $this->render('produit_consommable/new.html.twig', [
                    'form' => $form->createView(),
                ]);
            }

            $photoName = bin2hex(random_bytes(16)) . '.' . $photoFile->guessExtension();

            $uploadDirectory = $this->getParameter('kernel.project_dir')
                . '/public/uploads/produits';

            if (!is_dir($uploadDirectory)) {
                mkdir($uploadDirectory, 0775, true);
            }

            $photoFile->move($uploadDirectory, $photoName);
            $produit->setPhoto($photoName);

            $entityManager->persist($produit);
            $entityManager->flush();

            $this->addFlash('success', 'Produit ajouté avec succès.');

            return $this->redirectToRoute('app_produit_consommable_index');
        }

        return $this->render('produit_consommable/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}', name: 'app_produit_consommable_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(ProduitConsommable $produit): Response
    {
        return $this->render('produit_consommable/show.html.twig', [
            'produit' => $produit,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_produit_consommable_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        ProduitConsommable $produit,
        EntityManagerInterface $entityManager
    ): Response {
        $form = $this->createForm(ProduitConsommableType::class, $produit);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile|null $photoFile */
            $photoFile = $form->get('photoFile')->getData();

            if ($photoFile) {
                $photoName = bin2hex(random_bytes(16)) . '.' . $photoFile->guessExtension();

                $uploadDirectory = $this->getParameter('kernel.project_dir')
                    . '/public/uploads/produits';

                if (!is_dir($uploadDirectory)) {
                    mkdir($uploadDirectory, 0775, true);
                }

                $photoFile->move($uploadDirectory, $photoName);
                $produit->setPhoto($photoName);
            }

            $entityManager->flush();

            $this->addFlash('success', 'Produit modifié avec succès.');

            return $this->redirectToRoute('app_produit_consommable_index');
        }

        return $this->render('produit_consommable/edit.html.twig', [
            'produit' => $produit,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}/delete', name: 'app_produit_consommable_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(
        Request $request,
        ProduitConsommable $produit,
        EntityManagerInterface $entityManager
    ): Response {
        if (!$this->isCsrfTokenValid(
            'delete_produit_' . $produit->getId(),
            $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException('Token CSRF invalide.');
        }

        $entityManager->remove($produit);
        $entityManager->flush();

        $this->addFlash('success', 'Produit supprimé avec succès.');

        return $this->redirectToRoute('app_produit_consommable_index');
    }
}
