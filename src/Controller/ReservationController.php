
<?php

namespace App\Controller;

use App\Entity\Reservation;
use App\Entity\User;
use App\Enum\StatutReservation;
use App\Form\ReservationType;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/reservation')]
#[IsGranted('ROLE_USER')]
class ReservationController extends AbstractController
{
    #[Route('/', name: 'app_reservation_index', methods: ['GET'])]
    public function index(
        ReservationRepository $repository
    ): Response {
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $reservations = $repository->findBy(
            ['user' => $user],
            ['createdAt' => 'DESC']
        );

        return $this->render('reservation/index.html.twig', [
            'reservations' => $reservations,
            'isAdmin' => false,
        ]);
    }

    #[Route('/new', name: 'app_reservation_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        ReservationRepository $repository
    ): Response {
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $reservation = new Reservation();

        $form = $this->createForm(ReservationType::class, $reservation);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $dateDebut = $reservation->getDateDebut();
            $dateFin = $reservation->getDateFin();
            $equipement = $reservation->getEquipement();

            if (
                $dateDebut === null ||
                $dateFin === null ||
                $equipement === null
            ) {
                $this->addFlash(
                    'danger',
                    'Veuillez remplir tous les champs obligatoires.'
                );

                return $this->render('reservation/new.html.twig', [
                    'form' => $form->createView(),
                ]);
            }

            if ($dateDebut <= new \DateTimeImmutable()) {
                $this->addFlash(
                    'danger',
                    'La date de début doit être dans le futur.'
                );

                return $this->render('reservation/new.html.twig', [
                    'form' => $form->createView(),
                ]);
            }

            if ($dateFin <= $dateDebut) {
                $this->addFlash(
                    'danger',
                    'La date de fin doit être après la date de début.'
                );

                return $this->render('reservation/new.html.twig', [
                    'form' => $form->createView(),
                ]);
            }

            if (!$equipement->estReservable()) {
                $this->addFlash(
                    'danger',
                    'Cet équipement n’est pas disponible.'
                );

                return $this->render('reservation/new.html.twig', [
                    'form' => $form->createView(),
                ]);
            }

            if (
                !$repository->estDisponible(
                    $equipement,
                    $dateDebut,
                    $dateFin
                )
            ) {
                $this->addFlash(
                    'danger',
                    'Cet équipement est déjà réservé pendant cette période.'
                );

                return $this->render('reservation/new.html.twig', [
                    'form' => $form->createView(),
                ]);
            }

            $reservation->setUser($user);
            $reservation->setStatut(StatutReservation::EN_ATTENTE);

            $entityManager->persist($reservation);
            $entityManager->flush();

            $this->addFlash(
                'success',
                'Votre réservation a été envoyée avec succès.'
            );

            return $this->redirectToRoute('app_reservation_index');
        }

        return $this->render('reservation/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route(
        '/{id}',
        name: 'app_reservation_show',
        methods: ['GET'],
        requirements: ['id' => '\d+']
    )]
    public function show(Reservation $reservation): Response
    {
        $this->checkReservationAccess($reservation);

        return $this->render('reservation/show.html.twig', [
            'reservation' => $reservation,
        ]);
    }

    #[Route(
        '/{id}/cancel',
        name: 'app_reservation_cancel',
        methods: ['POST'],
        requirements: ['id' => '\d+']
    )]
    public function cancel(
        Request $request,
        Reservation $reservation,
        EntityManagerInterface $entityManager
    ): Response {
        $this->checkReservationAccess($reservation);

        if (!$this->isCsrfTokenValid(
            'cancel'.$reservation->getId(),
            $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException(
                'Invalid CSRF token.'
            );
        }

        if ($reservation->getStatut() !== StatutReservation::EN_ATTENTE) {
            $this->addFlash(
                'danger',
                'Seules les réservations en attente peuvent être annulées.'
            );
        } else {
            $reservation->annuler();
            $entityManager->flush();

            $this->addFlash('success', 'Réservation annulée.');
        }

        return $this->redirectToRoute('app_reservation_index');
    }

    #[Route(
        '/admin/all',
        name: 'app_reservation_admin_index',
        methods: ['GET']
    )]
    #[IsGranted('ROLE_ADMIN')]
    public function adminIndex(
        ReservationRepository $repository
    ): Response {
        return $this->render('reservation/index.html.twig', [
            'reservations' => $repository->findBy(
                [],
                ['createdAt' => 'DESC']
            ),
            'isAdmin' => true,
        ]);
    }

    #[Route(
        '/{id}/confirm',
        name: 'app_reservation_confirm',
        methods: ['POST'],
        requirements: ['id' => '\d+']
    )]
    #[IsGranted('ROLE_ADMIN')]
    public function confirm(
        Request $request,
        Reservation $reservation,
        EntityManagerInterface $entityManager
    ): Response {
        if (!$this->isCsrfTokenValid(
            'confirm'.$reservation->getId(),
            $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException(
                'Invalid CSRF token.'
            );
        }

        if ($reservation->getStatut() !== StatutReservation::EN_ATTENTE) {
            $this->addFlash(
                'danger',
                'Cette réservation ne peut pas être confirmée.'
            );
        } else {
            $reservation->confirmer();
            $entityManager->flush();

            $this->addFlash('success', 'Réservation confirmée.');
        }

        return $this->redirectToRoute('app_reservation_admin_index');
    }

    private function checkReservationAccess(
        Reservation $reservation
    ): void {
        if (
            $reservation->getUser() !== $this->getUser()
            && !$this->isGranted('ROLE_ADMIN')
        ) {
            throw $this->createAccessDeniedException();
        }
    }
}

