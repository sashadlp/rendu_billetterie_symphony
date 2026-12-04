<?php

namespace App\Controller;

use App\Entity\Reservation;
use App\Entity\Utilisateur;
use App\Form\ProfilType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class CompteController extends AbstractController
{
    /**
     * Affiche la liste des réservations de l'utilisateur connecté.
     */
    #[Route('/mes-reservations', name: 'app_mes_reservations', methods: ['GET'])]
    public function mesReservations(): Response
    {
        /** @var Utilisateur $utilisateur */
        $utilisateur = $this->getUser();

        return $this->render('compte/reservations.html.twig', [
            'reservations' => $utilisateur->getReservations(),
        ]);
    }

    /**
     * Annule une réservation de l'utilisateur connecté (requête POST protégée par jeton CSRF).
     */
    #[Route('/mes-reservations/{id}/annuler', name: 'app_reservation_annuler', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function annulerReservation(Reservation $reservation, Request $request, EntityManagerInterface $em): Response
    {
        // Vérifie que la réservation appartient bien à l'utilisateur connecté
        if ($reservation->getUtilisateur() !== $this->getUser()) {
            throw $this->createAccessDeniedException('Vous ne pouvez pas annuler cette réservation.');
        }

        // Vérifie la validité du jeton CSRF
        if (!$this->isCsrfTokenValid('annuler' . $reservation->getId(), $request->request->get('_token'))) {
            $this->addFlash('danger', 'Jeton de sécurité invalide.');

            return $this->redirectToRoute('app_mes_reservations');
        }

        // Empêche d'annuler une réservation déjà annulée ou pour un événement passé
        if (!$reservation->isEtat()) {
            $this->addFlash('warning', 'Cette réservation est déjà annulée.');
        } elseif ($reservation->getEvenement()->getDateEvenement() < new \DateTimeImmutable()) {
            $this->addFlash('danger', 'Impossible d\'annuler une réservation pour un événement déjà passé.');
        } else {
            // Passe l'état à false pour libérer les places sans supprimer l'historique
            $reservation->setEtat(false);
            $em->flush();

            $this->addFlash('success', 'Votre réservation a bien été annulée.');
        }

        return $this->redirectToRoute('app_mes_reservations');
    }

    /**
     * Affiche et traite le formulaire de modification des informations personnelles de l'utilisateur.
     */
    #[Route('/mon-compte', name: 'app_mon_compte', methods: ['GET', 'POST'])]
    public function monCompte(Request $request, EntityManagerInterface $em): Response
    {
        /** @var Utilisateur $utilisateur */
        $utilisateur = $this->getUser();

        $form = $this->createForm(ProfilType::class, $utilisateur);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Vos informations ont bien été mises à jour.');

            return $this->redirectToRoute('app_mon_compte');
        }

        return $this->render('compte/profil.html.twig', [
            'form' => $form,
        ]);
    }
}