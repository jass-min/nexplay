
<?php

namespace App\Controller;

use App\Entity\Inscription;
use App\Entity\Paiement;
use App\Entity\Reservation;
use App\Entity\User;
use App\Entity\Vente;
use App\Enum\StatutInscription;
use App\Enum\StatutPaiement;
use App\Enum\StatutReservation;
use App\Enum\StatutVente;
use App\Form\PaiementType;
use App\Repository\InscriptionRepository;
use App\Repository\PaiementRepository;
use App\Repository\ReservationRepository;
use App\Repository\VenteRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/paiement')]
#[IsGranted('ROLE_USER')]
class PaiementController extends AbstractController
{
    #[Route('/', name: 'app_paiement_index', methods: ['GET'])]
    public function index(
        PaiementRepository $repository
    ): Response {
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $paiements = $repository->createQueryBuilder('p')
            ->leftJoin('p.reservation', 'r')
            ->leftJoin('p.vente', 'v')
            ->leftJoin('p.inscription', 'i')
            ->andWhere(
                'r.user = :user OR v.user = :user OR i.user = :user'
            )
            ->setParameter('user', $user)
            ->orderBy('p.createdAt', 'DESC')
            ->getQuery()
            ->getResult();

        return $this->render('paiement/index.html.twig', [
            'paiements' => $paiements,
        ]);
    }

    #[Route(
        '/nouveau/{type}/{id}',
        name: 'app_paiement_new',
        methods: ['GET', 'POST'],
        requirements: [
            'type' => 'reservation|vente|inscription',
            'id' => '\d+'
        ]
    )]
    public function new(
        string $type,
        int $id,
        Request $request,
        ReservationRepository $reservationRepository,
        VenteRepository $venteRepository,
        InscriptionRepository $inscriptionRepository,
        PaiementRepository $paiementRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $operation = null;
        $montant = '0.00';
        $relation = '';

        if ($type === 'reservation') {
            $operation = $reservationRepository->find($id);

            if (
                !$operation instanceof Reservation
                || $operation->getUser() !== $user
            ) {
                throw $this->createNotFoundException(
                    'Réservation introuvable.'
                );
            }

            if ($operation->getStatut() === StatutReservation::ANNULEE) {
                throw $this->createAccessDeniedException(
                    'Cette réservation est annulée.'
                );
            }

            $montant = $operation->calculerMontant();
            $relation = 'reservation';
        } elseif ($type === 'vente') {
            $operation = $venteRepository->find($id);

            if (
                !$operation instanceof Vente
                || $operation->getUser() !== $user
            ) {
                throw $this->createNotFoundException(
                    'Vente introuvable.'
                );
            }

            if ($operation->getStatut() === StatutVente::ANNULEE) {
                throw $this->createAccessDeniedException(
                    'Cette vente est annulée.'
                );
            }

            $montant = $operation->getMontantTotal();
            $relation = 'vente';
        } else {
            $operation = $inscriptionRepository->find($id);

            if (
                !$operation instanceof Inscription
                || $operation->getUser() !== $user
            ) {
                throw $this->createNotFoundException(
                    'Inscription introuvable.'
                );
            }

            if ($operation->getStatut() === StatutInscription::ANNULEE) {
                throw $this->createAccessDeniedException(
                    'Cette inscription est annulée.'
                );
            }

            $tournoi = $operation->getTournoi();

            if ($tournoi === null) {
                throw $this->createNotFoundException(
                    'Tournoi introuvable.'
                );
            }

            $montant = $tournoi->getFraisInscription() ?? '0.00';
            $relation = 'inscription';
        }

        if ((float) $montant <= 0) {
            $this->addFlash(
                'danger',
                'Aucun paiement positif n’est nécessaire pour cette opération.'
            );

            return $this->redirectToRoute('app_paiement_index');
        }

        // Empêcher la création d'un deuxième paiement actif.
        $paiementsExistants = $paiementRepository->findBy([
            $relation => $operation,
        ]);

        foreach ($paiementsExistants as $existingPayment) {
            if (
                $existingPayment->getStatut() !== StatutPaiement::ANNULE
                && $existingPayment->getStatut() !== StatutPaiement::REMBOURSE
            ) {
                $this->addFlash(
                    'danger',
                    'Un paiement existe déjà pour cette opération.'
                );

                return $this->redirectToRoute('app_paiement_index');
            }
        }

        $paiement = new Paiement();
        $paiement->setMontant($montant);

        if ($operation instanceof Reservation) {
            $paiement->setReservation($operation);
        } elseif ($operation instanceof Vente) {
            $paiement->setVente($operation);
        } elseif ($operation instanceof Inscription) {
            $paiement->setInscription($operation);
        }

        $form = $this->createForm(PaiementType::class, $paiement);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Le statut reste EN_ATTENTE.
            $entityManager->persist($paiement);
            $entityManager->flush();

            $this->addFlash(
                'success',
                'Paiement créé. Il est en attente de confirmation.'
            );

            return $this->redirectToRoute('app_paiement_show', [
                'id' => $paiement->getId(),
            ]);
        }

        return $this->render('paiement/new.html.twig', [
            'paiement' => $paiement,
            'montant' => $montant,
            'type' => $type,
            'operation' => $operation,
            'form' => $form->createView(),
        ]);
    }

    #[Route(
        '/{id}',
        name: 'app_paiement_show',
        methods: ['GET'],
        requirements: ['id' => '\d+']
    )]
    public function show(Paiement $paiement): Response
    {
        $this->checkPaiementAccess($paiement);

        return $this->render('paiement/show.html.twig', [
            'paiement' => $paiement,
        ]);
    }

    #[Route(
        '/{id}/confirmer',
        name: 'app_paiement_confirm',
        methods: ['POST'],
        requirements: ['id' => '\d+']
    )]
    public function confirm(
        Request $request,
        Paiement $paiement,
        EntityManagerInterface $entityManager
    ): Response {
        $this->checkPaiementAccess($paiement);

        if (!$this->isCsrfTokenValid(
            'confirm_paiement_'.$paiement->getId(),
            $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException(
                'Invalid CSRF token.'
            );
        }

        if ($paiement->getStatut() !== StatutPaiement::EN_ATTENTE) {
            $this->addFlash(
                'danger',
                'Ce paiement ne peut plus être confirmé.'
            );
        } else {
            // Confirmation de démonstration, sans passerelle bancaire.
            $paiement->valider();
            $entityManager->flush();

            $this->addFlash(
                'success',
                'Paiement confirmé avec succès.'
            );
        }

        return $this->redirectToRoute('app_paiement_show', [
            'id' => $paiement->getId(),
        ]);
    }

    #[Route(
        '/{id}/annuler',
        name: 'app_paiement_cancel',
        methods: ['POST'],
        requirements: ['id' => '\d+']
    )]
    public function cancel(
        Request $request,
        Paiement $paiement,
        EntityManagerInterface $entityManager
    ): Response {
        $this->checkPaiementAccess($paiement);

        if (!$this->isCsrfTokenValid(
            'cancel_paiement_'.$paiement->getId(),
            $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException(
                'Invalid CSRF token.'
            );
        }

        if ($paiement->getStatut() !== StatutPaiement::EN_ATTENTE) {
            $this->addFlash(
                'danger',
                'Seuls les paiements en attente peuvent être annulés.'
            );
        } else {
            $paiement->setStatut(StatutPaiement::ANNULE);
            $entityManager->flush();

            $this->addFlash('success', 'Paiement annulé.');
        }

        return $this->redirectToRoute('app_paiement_index');
    }

    private function checkPaiementAccess(Paiement $paiement): void
    {
        $user = $this->getUser();

        $operationUser = $paiement->getReservation()?->getUser()
            ?? $paiement->getVente()?->getUser()
            ?? $paiement->getInscription()?->getUser();

        if (!$user instanceof User || $operationUser !== $user) {
            throw $this->createAccessDeniedException();
        }
    }
}
