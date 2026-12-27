<?php

namespace App\Controller;

use App\Entity\Inscription;
use App\Entity\User;
use App\Enum\StatutInscription;
use App\Enum\StatutTournoi;
use App\Form\InscriptionType;
use App\Repository\InscriptionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/inscription')]
#[IsGranted('ROLE_USER')]
class InscriptionController extends AbstractController
{
    #[Route('/', name: 'app_inscription_index', methods: ['GET'])]
    public function index(InscriptionRepository $repository): Response
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $this->render('inscription/index.html.twig', [
            'inscriptions' => $repository->findByUser($user),
        ]);
    }

    #[Route('/new', name: 'app_inscription_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        InscriptionRepository $repository,
        EntityManagerInterface $entityManager
    ): Response {
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $inscription = new Inscription();
        $form = $this->createForm(InscriptionType::class, $inscription);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $tournoi = $inscription->getTournoi();

            if ($tournoi === null || $tournoi->getStatut() !== StatutTournoi::OUVERT) {
                $this->addFlash('danger', 'Ce tournoi n’est pas ouvert aux inscriptions.');

                return $this->redirectToRoute('app_inscription_new');
            }

            if ($repository->hasActiveInscription($user, $tournoi)) {
                $this->addFlash('warning', 'Vous êtes déjà inscrit à ce tournoi.');

                return $this->redirectToRoute('app_inscription_index');
            }

            $placesMax = $tournoi->getNbrPlacesMax() ?? 0;
            $placesOccupees = $repository->countInscriptionsActives($tournoi);

            if ($placesOccupees >= $placesMax) {
                $this->addFlash('danger', 'Désolé, ce tournoi est complet.');

                return $this->redirectToRoute('app_inscription_new');
            }

            $inscription->setUser($user);
            $inscription->setStatut(StatutInscription::EN_ATTENTE);

            $entityManager->persist($inscription);
            $entityManager->flush();

            $this->addFlash('success', 'Votre demande d’inscription a été envoyée.');

            return $this->redirectToRoute('app_inscription_index');
        }

        return $this->render('inscription/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/admin/all', name: 'app_inscription_admin', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function admin(InscriptionRepository $repository): Response
    {
        return $this->render('inscription/admin.html.twig', [
            'inscriptions' => $repository->findBy([], [
                'dateInscription' => 'DESC',
            ]),
        ]);
    }

    #[Route('/{id}', name: 'app_inscription_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Inscription $inscription): Response
    {
        $this->checkAccess($inscription);

        return $this->render('inscription/show.html.twig', [
            'inscription' => $inscription,
        ]);
    }

    #[Route('/{id}/cancel', name: 'app_inscription_cancel', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function cancel(
        Request $request,
        Inscription $inscription,
        EntityManagerInterface $entityManager
    ): Response {
        $this->checkAccess($inscription);

        if (!$this->isCsrfTokenValid(
            'cancel_inscription_' . $inscription->getId(),
            $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException('Token CSRF invalide.');
        }

        if ($inscription->getStatut() !== StatutInscription::EN_ATTENTE) {
            $this->addFlash('warning', 'Seules les inscriptions en attente peuvent être annulées.');
        } else {
            $inscription->annuler();
            $entityManager->flush();

            $this->addFlash('success', 'Votre inscription a été annulée.');
        }

        return $this->redirectToRoute('app_inscription_index');
    }

    #[Route('/{id}/confirm', name: 'app_inscription_confirm', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function confirm(
        Request $request,
        Inscription $inscription,
        EntityManagerInterface $entityManager
    ): Response {
        if (!$this->isCsrfTokenValid(
            'confirm_inscription_' . $inscription->getId(),
            $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException('Token CSRF invalide.');
        }

        if ($inscription->getStatut() !== StatutInscription::EN_ATTENTE) {
            $this->addFlash('warning', 'Cette inscription ne peut pas être confirmée.');
        } else {
            $inscription->confirmer();
            $entityManager->flush();

            $this->addFlash('success', 'Inscription confirmée.');
        }

        return $this->redirectToRoute('app_inscription_admin');
    }

    private function checkAccess(Inscription $inscription): void
    {
        $user = $this->getUser();

        if (
            !$this->isGranted('ROLE_ADMIN')
            && (!$user instanceof User || $inscription->getUser() !== $user)
        ) {
            throw $this->createAccessDeniedException();
        }
    }
}
