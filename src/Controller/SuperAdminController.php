<?php

namespace App\Controller;

use App\Entity\Evenement;
use App\Repository\EvenementRepository;
use App\Repository\ReservationRepository;
use App\Repository\UtilisateurRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Pages de suivi, réservées au super administrateur
 */
#[IsGranted('ROLE_SUPER_ADMIN')]
class SuperAdminController extends AbstractController
{
    #[Route('/super-admin', name: 'app_super_admin', methods: ['GET'])]
    public function index(EvenementRepository $evenementRepository): Response
    {
        return $this->render('super_admin/index.html.twig', [
            'evenements' => $evenementRepository->findComplets(),
        ]);
    }

    #[Route('/super-admin/evenement/{id}/reservations', name: 'app_super_admin_reservations', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function reservations(Evenement $evenement, ReservationRepository $reservationRepository): Response
    {
        return $this->render('super_admin/reservations.html.twig', [
            'evenement' => $evenement,
            'reservations' => $reservationRepository->findBy(['evenement' => $evenement], ['dateReservation' => 'DESC']),
        ]);
    }

    #[Route('/super-admin/inscrits', name: 'app_super_admin_inscrits', methods: ['GET'])]
    public function inscrits(UtilisateurRepository $utilisateurRepository): Response
    {
        return $this->render('super_admin/inscrits.html.twig', [
            'utilisateurs' => $utilisateurRepository->findInscritsDuJour(),
        ]);
    }
}
