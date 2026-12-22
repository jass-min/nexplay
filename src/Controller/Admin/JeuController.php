<?php

namespace App\Controller\Admin;

use App\Entity\Jeu;
use App\Form\JeuType;
use App\Repository\JeuRepository;
use App\Service\FileUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Repository\TournoiRepository;

#[Route('/admin/jeu')]
class JeuController extends AbstractController
{
    #[Route('', name: 'admin_jeu_index', methods: ['GET'])]
    public function index(JeuRepository $jeuRepository): Response
    {
        return $this->render('admin/jeu/index.html.twig', [
            'jeux' => $jeuRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'admin_jeu_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        FileUploader $fileUploader
    ): Response {
        $jeu = new Jeu();

        $form = $this->createForm(JeuType::class, $jeu);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $jaquetteFile = $form->get('jaquette')->getData();

            if ($jaquetteFile) {
                try {
                    $jeu->setJaquette(
                        $fileUploader->upload($jaquetteFile, $this->getParameter('jaquettes_directory'))
                    );
                } catch (FileException $e) {
                    $this->addFlash('danger', "Impossible d'enregistrer la jaquette.");

                    return $this->render('admin/jeu/new.html.twig', [
                        'form' => $form,
                    ]);
                }
            }

            $entityManager->persist($jeu);
            $entityManager->flush();

            $this->addFlash('success', 'Jeu ajouté avec succès.');

            return $this->redirectToRoute('admin_jeu_index');
        }

        return $this->render('admin/jeu/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'admin_jeu_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(int $id, JeuRepository $jeuRepository): Response
    {
        $jeu = $jeuRepository->find($id);

        if (!$jeu) {
            throw $this->createNotFoundException('Jeu introuvable.');
        }

        return $this->render('admin/jeu/show.html.twig', [
            'jeu' => $jeu,
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_jeu_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(
        int $id,
        Request $request,
        JeuRepository $jeuRepository,
        EntityManagerInterface $entityManager,
        FileUploader $fileUploader
    ): Response {
        $jeu = $jeuRepository->find($id);

        if (!$jeu) {
            throw $this->createNotFoundException('Jeu introuvable.');
        }

        $form = $this->createForm(JeuType::class, $jeu);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $jaquetteFile = $form->get('jaquette')->getData();

            if ($jaquetteFile) {
                $directory = $this->getParameter('jaquettes_directory');
                $oldJaquette = $jeu->getJaquette();

                try {
                    $jeu->setJaquette($fileUploader->upload($jaquetteFile, $directory));
                    $fileUploader->remove($directory, $oldJaquette);
                } catch (FileException $e) {
                    $this->addFlash('danger', "Impossible d'enregistrer la jaquette.");

                    return $this->render('admin/jeu/edit.html.twig', [
                        'form' => $form,
                        'jeu' => $jeu,
                    ]);
                }
            }

            $entityManager->flush();

            $this->addFlash('success', 'Jeu modifié avec succès.');

            return $this->redirectToRoute('admin_jeu_index');
        }

        return $this->render('admin/jeu/edit.html.twig', [
            'form' => $form,
            'jeu' => $jeu,
        ]);
    }

    #[Route('/{id}/delete', name: 'admin_jeu_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(
        int $id,
        Request $request,
        JeuRepository $jeuRepository,
        TournoiRepository $tournoiRepository,
        EntityManagerInterface $entityManager,
        FileUploader $fileUploader
    ): Response {
        $jeu = $jeuRepository->find($id);

        if (!$jeu) {
            throw $this->createNotFoundException('Jeu introuvable.');
        }

        if ($tournoiRepository->count(['jeu' => $jeu]) > 0) {
            $this->addFlash('danger', 'Ce jeu est utilisé par un ou plusieurs tournois : il ne peut pas être supprimé.');

            return $this->redirectToRoute('admin_jeu_index');
        }

        if ($this->isCsrfTokenValid('delete' . $jeu->getId(), $request->request->get('_token'))) {
            $fileUploader->remove($this->getParameter('jaquettes_directory'), $jeu->getJaquette());

            // Les lignes de equipement_jeu sont supprimées par le ON DELETE CASCADE de la base.
            $entityManager->remove($jeu);
            $entityManager->flush();

            $this->addFlash('success', 'Jeu supprimé.');
        } else {
            $this->addFlash('danger', 'Jeton CSRF invalide, suppression refusée.');
        }

        return $this->redirectToRoute('admin_jeu_index');
    }
}