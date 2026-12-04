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

final class EvenementController extends AbstractController
{
    // Affichage d'un événement et gestion de la réservation
    #[Route('/evenement/{id}', name: 'app_evenement_show', requirements: ['id' => '\d+'])]
    public function show(Evenement $evenement, Request $request, EntityManagerInterface $em): Response
    {
        // Préparation du formulaire de réservation
        $reservation = new Reservation();
        $form = $this->createForm(ReservationType::class, $reservation);
        $form->handleRequest($request);

        // Traitement uniquement si le formulaire est soumis et valide
        if ($form->isSubmitted() && $form->isValid()) {
            // Sécurité : bloque la soumission si l'utilisateur n'est pas connecté
            $this->denyAccessUnlessGranted('ROLE_USER');

            $placesDemandees = $reservation->getNbPlaces();

            // Vérification que l'événement ne soit pas passé et qu'il reste bien des places
            if ($evenement->getDateEvenement() < new \DateTimeImmutable()) {
                $form->addError(new FormError('Cet événement est déjà passé.'));
            } elseif ($placesDemandees > $evenement->getPlacesRestantes()) {
                $form->get('nbPlaces')->addError(new FormError('Il ne reste pas assez de places disponibles.'));
            } else {
                // Renseigne automatiquement les champs non saisis dans le formulaire
                $reservation->setUtilisateur($this->getUser());
                $reservation->setEvenement($evenement);
                $reservation->setDateReservation(new \DateTimeImmutable());
                $reservation->setEtat(true);

                $em->persist($reservation);
                $em->flush();

                $this->addFlash('success', 'Votre réservation a bien été enregistrée !');

                return $this->redirectToRoute('app_mes_reservations');
            }
        }

        return $this->render('evenement/show.html.twig', [
            'evenement' => $evenement,
            'form' => $form,
        ]);
    }
}