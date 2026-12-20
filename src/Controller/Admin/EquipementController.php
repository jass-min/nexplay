<?php

namespace App\Controller\Admin;

use App\Entity\Equipement;
use App\Form\EquipementType;
use App\Repository\EquipementRepository;
use App\Service\FileUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/equipement')]
class EquipementController extends AbstractController
{
    // ---------- READ : liste ----------
    #[Route('', name: 'admin_equipement_index', methods: ['GET'])]
    public function index(EquipementRepository $equipementRepository): Response
    {
        return $this->render('admin/equipement/index.html.twig', [
            'equipements' => $equipementRepository->findAll(),
        ]);
    }

    // ---------- CREATE ----------
    #[Route('/new', name: 'admin_equipement_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        FileUploader $fileUploader
    ): Response {
        $equipement = new Equipement();

        $form = $this->createForm(EquipementType::class, $equipement);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $photoFile = $form->get('photo')->getData();

            if ($photoFile) {
                try {
                    $equipement->setPhoto(
                        $fileUploader->upload($photoFile, $this->getParameter('equipements_directory'))
                    );
                } catch (FileException $e) {
                    $this->addFlash('danger', "Impossible d'enregistrer la photo.");

                    return $this->render('admin/equipement/new.html.twig', [
                        'form' => $form,
                    ]);
                }
            }

            $entityManager->persist($equipement);
            $entityManager->flush();

            $this->addFlash('success', 'Équipement ajouté avec succès.');

            return $this->redirectToRoute('admin_equipement_index');
        }

        return $this->render('admin/equipement/new.html.twig', [
            'form' => $form,
        ]);
    }

    // ---------- READ : détails ----------
    #[Route('/{id}', name: 'admin_equipement_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(int $id, EquipementRepository $equipementRepository): Response
    {
        $equipement = $equipementRepository->find($id);

        if (!$equipement) {
            throw $this->createNotFoundException('Équipement introuvable.');
        }

        return $this->render('admin/equipement/show.html.twig', [
            'equipement' => $equipement,
        ]);
    }

    // ---------- UPDATE ----------
    #[Route('/{id}/edit', name: 'admin_equipement_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(
        int $id,
        Request $request,
        EquipementRepository $equipementRepository,
        EntityManagerInterface $entityManager,
        FileUploader $fileUploader
    ): Response {
        $equipement = $equipementRepository->find($id);

        if (!$equipement) {
            throw $this->createNotFoundException('Équipement introuvable.');
        }

        $form = $this->createForm(EquipementType::class, $equipement);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $photoFile = $form->get('photo')->getData();

            if ($photoFile) {
                $directory = $this->getParameter('equipements_directory');
                $oldPhoto = $equipement->getPhoto();

                try {
                    $equipement->setPhoto($fileUploader->upload($photoFile, $directory));
                    $fileUploader->remove($directory, $oldPhoto);
                } catch (FileException $e) {
                    $this->addFlash('danger', "Impossible d'enregistrer la photo.");

                    return $this->render('admin/equipement/edit.html.twig', [
                        'form' => $form,
                        'equipement' => $equipement,
                    ]);
                }
            }

            // Pas de persist() : l'entité est déjà gérée par Doctrine.
            $entityManager->flush();

            $this->addFlash('success', 'Équipement modifié avec succès.');

            return $this->redirectToRoute('admin_equipement_index');
        }

        return $this->render('admin/equipement/edit.html.twig', [
            'form' => $form,
            'equipement' => $equipement,
        ]);
    }

    // ---------- DELETE ----------
    #[Route('/{id}/delete', name: 'admin_equipement_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(
        int $id,
        Request $request,
        EquipementRepository $equipementRepository,
        EntityManagerInterface $entityManager,
        FileUploader $fileUploader
    ): Response {
        $equipement = $equipementRepository->find($id);

        if (!$equipement) {
            throw $this->createNotFoundException('Équipement introuvable.');
        }

        if ($this->isCsrfTokenValid('delete' . $equipement->getId(), $request->request->get('_token'))) {
            $fileUploader->remove($this->getParameter('equipements_directory'), $equipement->getPhoto());

            $entityManager->remove($equipement);
            $entityManager->flush();

            $this->addFlash('success', 'Équipement supprimé.');
        } else {
            $this->addFlash('danger', 'Jeton CSRF invalide, suppression refusée.');
        }

        return $this->redirectToRoute('admin_equipement_index');
    }
}