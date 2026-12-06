<?php

namespace App\Controller;

use App\Entity\Evenement;
use App\Entity\Reservation;
use App\Form\ReservationType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

final class EvenementController extends AbstractController
{
    // Affiche les détails d'un événement et permet de réserver des places
    #[Route('/evenement/{id}', name: 'app_evenement_show', requirements: ['id' => '\d+'])]
    public function show(
        Evenement $evenement,
        Request $request,
        EntityManagerInterface $em,
        TranslatorInterface $translator
    ): Response {
        // Préparation du formulaire de réservation
        $reservation = new Reservation();
        $form = $this->createForm(ReservationType::class, $reservation);
        $form->handleRequest($request);

        // Traitement uniquement si le formulaire est soumis et valide
        if ($form->isSubmitted() && $form->isValid()) {
            //blocage de la soumission si l'utilisateur n'est pas connecté
            $this->denyAccessUnlessGranted('ROLE_USER');

            $placesDemandees = $reservation->getNbPlaces();

            // Vérification que l'événement ne soit pas passé et qu'il reste bien des places
            if ($evenement->getDateEvenement() < new \DateTimeImmutable()) {
                $form->addError(new FormError($translator->trans('evenement.flash.passe')));
            } elseif ($placesDemandees > $evenement->getPlacesRestantes()) {
                $form->get('nbPlaces')->addError(new FormError($translator->trans('evenement.flash.plus_assez_places')));
            } else {
                // Renseigne automatiquement les champs non saisis dans le formulaire
                $reservation->setUtilisateur($this->getUser());
                $reservation->setEvenement($evenement);
                $reservation->setDateReservation(new \DateTimeImmutable());
                $reservation->setEtat(true);

                $em->persist($reservation);
                $em->flush();

                $this->addFlash('success', $translator->trans('evenement.flash.reservation_ok'));

                return $this->redirectToRoute('app_mes_reservations');
            }
        }

        return $this->render('evenement/show.html.twig', [
            'evenement' => $evenement,
            'form' => $form,
        ]);
    }
}