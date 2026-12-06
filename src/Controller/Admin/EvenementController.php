<?php

namespace App\Controller\Admin;

use App\Entity\Evenement;
use App\Form\EvenementType;
use App\Repository\EvenementRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

//Gestion des événements, réservée aux administrateurs
 
#[Route('/admin/evenement', name: 'app_admin_evenement_')]
#[IsGranted('ROLE_ADMIN')]//verifie que l'utilisateur est connecté et qu'il a le rôle ROLE_ADMIN
class EvenementController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly TranslatorInterface $translator,
    ) {
    }

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(EvenementRepository $evenementRepository): Response
    {
        return $this->render('admin/evenement/index.html.twig', [
            'evenements' => $evenementRepository->findBy([], ['dateEvenement' => 'DESC']),
        ]);
    }

    #[Route('/ajouter', name: 'new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $evenement = new Evenement();
        $form = $this->createForm(EvenementType::class, $evenement);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->enregistrerAffiche($form->get('affiche')->getData(), $evenement);
            $this->entityManager->persist($evenement);
            $this->entityManager->flush();
            $this->addFlash('success', $this->translator->trans('evenement.flash.ajoute', [], 'admin'));

            return $this->redirectToRoute('app_admin_evenement_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/evenement/new.html.twig', ['form' => $form]);
    }

    #[Route('/{id}/modifier', name: 'edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    
    public function edit(Request $request, Evenement $evenement): Response
    {
        $form = $this->createForm(EvenementType::class, $evenement);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $ancienneAffiche = $evenement->getAffiche();
            $this->enregistrerAffiche($form->get('affiche')->getData(), $evenement);
            $this->entityManager->flush();

            // L'ancienne affiche n'est supprimée qu'une fois la nouvelle enregistrée en base
            if ($ancienneAffiche !== null && $ancienneAffiche !== $evenement->getAffiche()) {
                $chemin = $this->getParameter('upload_directory').'/'.$ancienneAffiche;
                if (file_exists($chemin)) {
                    unlink($chemin);
                }
            }
            $this->addFlash('success', $this->translator->trans('evenement.flash.modifie', [], 'admin'));

            return $this->redirectToRoute('app_admin_evenement_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/evenement/edit.html.twig', ['form' => $form]);
    }

    //Supprime aussi les réservations (cascade) et l'affiche (PostRemove) de l'événement
     
    #[Route('/{id}/supprimer', name: 'delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, Evenement $evenement): Response
    {
        if ($this->isCsrfTokenValid('delete'.$evenement->getId(), $request->request->get('csrf'))) {
            $this->entityManager->remove($evenement);
            $this->entityManager->flush();
            $this->addFlash('success', $this->translator->trans('evenement.flash.supprime', [], 'admin'));
        } else {
            $this->addFlash('danger', $this->translator->trans('flash.jeton_invalide', [], 'admin'));
        }

        return $this->redirectToRoute('app_admin_evenement_index', [], Response::HTTP_SEE_OTHER);
    }

    
    //Déplace l'affiche envoyée dans le dossier d'upload sous un nom unique

    private function enregistrerAffiche(?UploadedFile $fichier, Evenement $evenement): void
    {
        if ($fichier === null) {
            return;
        }

        $nom = uniqid().'.'.$fichier->guessExtension();
        try {
            $fichier->move($this->getParameter('upload_directory'), $nom);
            $evenement->setAffiche($nom);
        } catch (FileException) {
            // L'événement est conservé, l'affiche pourra être renvoyée depuis la modification
            $this->addFlash('danger', $this->translator->trans('evenement.flash.affiche_erreur', [], 'admin'));
        }
    }
}
