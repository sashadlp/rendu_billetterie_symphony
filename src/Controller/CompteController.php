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
use Symfony\Contracts\Translation\TranslatorInterface;

//verifie que l'utilisateur est connecté avant d'accéder aux actions du contrôleur
#[IsGranted('ROLE_USER')]
final class CompteController extends AbstractController
{
    // Affiche les réservations de l'utilisateur connecté  
    #[Route('/mes-reservations', name: 'app_mes_reservations', methods: ['GET'])]
    public function mesReservations(): Response
    {
        /** @var Utilisateur $utilisateur */
        $utilisateur = $this->getUser();

        return $this->render('compte/reservations.html.twig', [
            'reservations' => $utilisateur->getReservations(),
        ]);
    }

    // Annule une réservation de l'utilisateur connecté 
    #[Route('/mes-reservations/{id}/annuler', name: 'app_reservation_annuler', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function annulerReservation(
        Reservation $reservation,
        Request $request,
        EntityManagerInterface $em,
        TranslatorInterface $translator
    ): Response {
        // Vérifie que la réservation est bien attribuée à l'utilisateur connecté
        if ($reservation->getUtilisateur() !== $this->getUser()) {
            throw $this->createAccessDeniedException($translator->trans('compte.reservations.flash.non_autorise'));
        }

        // Vérifie la validité du jeton CSRF
        if (!$this->isCsrfTokenValid('annuler' . $reservation->getId(), $request->request->get('_token'))) {
            $this->addFlash('danger', $translator->trans('compte.reservations.flash.jeton_invalide'));

            return $this->redirectToRoute('app_mes_reservations');
        }

        // Empêche d'annuler une réservation déjà annulée ou pour un événement passé
        if (!$reservation->isEtat()) {
            $this->addFlash('warning', $translator->trans('compte.reservations.flash.deja_annulee'));
        } elseif ($reservation->getEvenement()->getDateEvenement() < new \DateTimeImmutable()) {
            $this->addFlash('danger', $translator->trans('compte.reservations.flash.evenement_passe'));
        } else {
            // Passe l'état à false pour libérer les places sans supprimer l'historique
            $reservation->setEtat(false);
            $em->flush();

            $this->addFlash('success', $translator->trans('compte.reservations.flash.annulee_ok'));
        }

        return $this->redirectToRoute('app_mes_reservations');
    }

    // Affiche et traite le formulaire de modification des informations personnelles de l'utilisateur
    #[Route('/mon-compte', name: 'app_mon_compte', methods: ['GET', 'POST'])]
    public function monCompte(
        Request $request,
        EntityManagerInterface $em,
        TranslatorInterface $translator
    ): Response {
        /** @var Utilisateur $utilisateur */
        $utilisateur = $this->getUser();

        $form = $this->createForm(ProfilType::class, $utilisateur);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', $translator->trans('compte.profil.flash.mis_a_jour'));

            return $this->redirectToRoute('app_mon_compte');
        }

        // Saisie refusée : on recharge l'utilisateur depuis la base, sinon Symfony le déconnecte
        if ($form->isSubmitted()) {
            $em->refresh($utilisateur);
        }

        return $this->render('compte/profil.html.twig', [
            'form' => $form,
        ]);
    }
}