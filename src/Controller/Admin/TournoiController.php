<?php

namespace App\Controller\Admin;

use App\Entity\Tournoi;
use App\Enum\StatutTournoi;
use App\Form\TournoiType;
use App\Repository\TournoiRepository;
use App\Service\FileUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/tournoi')]
class TournoiController extends AbstractController
{
    // ---------- READ : liste ----------
    #[Route('', name: 'admin_tournoi_index', methods: ['GET'])]
    public function index(TournoiRepository $tournoiRepository): Response
    {
        return $this->render('admin/tournoi/index.html.twig', [
            'tournois' => $tournoiRepository->findBy([], ['dateDebut' => 'DESC']),
        ]);
    }

    // ---------- CREATE ----------
    #[Route('/new', name: 'admin_tournoi_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        TournoiRepository $tournoiRepository,
        FileUploader $fileUploader
    ): Response {
        $tournoi = new Tournoi();

        $form = $this->createForm(TournoiType::class, $tournoi);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid() && $this->mobilisationValide($tournoi, $form, $tournoiRepository)) {
            try {
                $this->enregistrerFichiers($tournoi, $form, $fileUploader);
            } catch (FileException $e) {
                $this->addFlash('danger', "Impossible d'enregistrer un des fichiers.");

                return $this->render('admin/tournoi/new.html.twig', ['form' => $form]);
            }

            $entityManager->persist($tournoi);
            $entityManager->flush();

            $this->addFlash('success', 'Tournoi créé avec succès.');

            return $this->redirectToRoute('admin_tournoi_index');
        }

        return $this->render('admin/tournoi/new.html.twig', ['form' => $form]);
    }

    // ---------- READ : détails ----------
    #[Route('/{id}', name: 'admin_tournoi_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(int $id, TournoiRepository $tournoiRepository): Response
    {
        $tournoi = $tournoiRepository->find($id);

        if (!$tournoi) {
            throw $this->createNotFoundException('Tournoi introuvable.');
        }

        return $this->render('admin/tournoi/show.html.twig', ['tournoi' => $tournoi]);
    }

    // ---------- UPDATE ----------
    #[Route('/{id}/edit', name: 'admin_tournoi_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(
        int $id,
        Request $request,
        TournoiRepository $tournoiRepository,
        EntityManagerInterface $entityManager,
        FileUploader $fileUploader
    ): Response {
        $tournoi = $tournoiRepository->find($id);

        if (!$tournoi) {
            throw $this->createNotFoundException('Tournoi introuvable.');
        }

        $form = $this->createForm(TournoiType::class, $tournoi);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid() && $this->mobilisationValide($tournoi, $form, $tournoiRepository)) {
            try {
                $this->enregistrerFichiers($tournoi, $form, $fileUploader);
            } catch (FileException $e) {
                $this->addFlash('danger', "Impossible d'enregistrer un des fichiers.");

                return $this->render('admin/tournoi/edit.html.twig', ['form' => $form, 'tournoi' => $tournoi]);
            }

            $entityManager->flush();

            $this->addFlash('success', 'Tournoi modifié avec succès.');

            return $this->redirectToRoute('admin_tournoi_index');
        }

        return $this->render('admin/tournoi/edit.html.twig', ['form' => $form, 'tournoi' => $tournoi]);
    }

    // ---------- Suppression d'une photo de la galerie ----------
    #[Route('/{id}/photo/delete', name: 'admin_tournoi_photo_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function supprimerPhoto(
        int $id,
        Request $request,
        TournoiRepository $tournoiRepository,
        EntityManagerInterface $entityManager,
        FileUploader $fileUploader
    ): Response {
        $tournoi = $tournoiRepository->find($id);

        if (!$tournoi) {
            throw $this->createNotFoundException('Tournoi introuvable.');
        }

        $photo = (string) $request->request->get('photo');

        // On ne supprime que si le nom fait bien partie de la galerie de ce tournoi.
        if (
            $this->isCsrfTokenValid('photo' . $tournoi->getId(), $request->request->get('_token'))
            && in_array($photo, $tournoi->getPhotos(), true)
        ) {
            $fileUploader->remove($this->getParameter('tournois_directory'), $photo);
            $tournoi->removePhoto($photo);
            $entityManager->flush();

            $this->addFlash('success', 'Photo supprimée.');
        }

        return $this->redirectToRoute('admin_tournoi_edit', ['id' => $tournoi->getId()]);
    }

    // ---------- DELETE ----------
    #[Route('/{id}/delete', name: 'admin_tournoi_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(
        int $id,
        Request $request,
        TournoiRepository $tournoiRepository,
        EntityManagerInterface $entityManager,
        FileUploader $fileUploader
    ): Response {
        $tournoi = $tournoiRepository->find($id);

        if (!$tournoi) {
            throw $this->createNotFoundException('Tournoi introuvable.');
        }

        if ($this->isCsrfTokenValid('delete' . $tournoi->getId(), $request->request->get('_token'))) {
            $fileUploader->remove($this->getParameter('affiches_directory'), $tournoi->getAffiche());

            foreach ($tournoi->getPhotos() as $photo) {
                $fileUploader->remove($this->getParameter('tournois_directory'), $photo);
            }

            $entityManager->remove($tournoi);
            $entityManager->flush();

            $this->addFlash('success', 'Tournoi supprimé.');
        } else {
            $this->addFlash('danger', 'Jeton CSRF invalide, suppression refusée.');
        }

        return $this->redirectToRoute('admin_tournoi_index');
    }

    /**
     * Règle de mobilisation : un équipement ne peut pas être mobilisé
     * par deux tournois dont les périodes se chevauchent.
     * Ajoute une erreur au champ « equipements » en cas de conflit.
     */
    private function mobilisationValide(Tournoi $tournoi, FormInterface $form, TournoiRepository $tournoiRepository): bool
    {
        // Un tournoi annulé ne bloque plus aucun équipement.
        if ($tournoi->getStatut() === StatutTournoi::ANNULE) {
            return true;
        }

        $valide = true;

        foreach ($tournoi->getEquipements() as $equipement) {
            $conflits = $tournoiRepository->findConflitsPourEquipement(
                $equipement,
                $tournoi->getDateDebut(),
                $tournoi->getDateFin(),
                $tournoi->getId()
            );

            if ($conflits) {
                $form->get('equipements')->addError(new FormError(sprintf(
                    "« %s » est déjà mobilisé par le tournoi « %s » sur cette période.",
                    $equipement->getNom(),
                    $conflits[0]->getTitre()
                )));
                $valide = false;
            }
        }

        return $valide;
    }

    /** Enregistre l'affiche et les photos de la galerie envoyées par le formulaire. */
    private function enregistrerFichiers(Tournoi $tournoi, FormInterface $form, FileUploader $fileUploader): void
    {
        $affiche = $form->get('affiche')->getData();

        if ($affiche) {
            $directory = $this->getParameter('affiches_directory');
            $ancienne = $tournoi->getAffiche();

            $tournoi->setAffiche($fileUploader->upload($affiche, $directory));
            $fileUploader->remove($directory, $ancienne);
        }

        foreach ($form->get('galerie')->getData() ?? [] as $photo) {
            $tournoi->addPhoto($fileUploader->upload($photo, $this->getParameter('tournois_directory')));
        }
    }
}