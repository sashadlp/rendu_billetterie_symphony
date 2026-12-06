<?php

namespace App\Controller\Admin;

use App\Entity\Categorie;
use App\Form\CategorieType;
use App\Repository\CategorieRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

//Gestion des catégories(espace réservée aux administrateurs)
 
#[Route('/admin/categorie', name: 'app_admin_categorie_')]
#[IsGranted('ROLE_ADMIN')]//verifie que l'utilisateur est connecté et qu'il a le rôle ROLE_ADMIN 
class CategorieController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly TranslatorInterface $translator,
    ) {
    }

    #[Route('', name: 'index', methods: ['GET'])]
    // Affiche la liste des catégories
    public function index(CategorieRepository $categorieRepository): Response
    {
        return $this->render('admin/categorie/index.html.twig', [
            'categories' => $categorieRepository->findBy([], ['nom' => 'ASC']),
        ]);
    }

    #[Route('/ajouter', name: 'new', methods: ['GET', 'POST'])]
    
    public function new(Request $request): Response
    {
        $categorie = new Categorie();
        $form = $this->createForm(CategorieType::class, $categorie);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->persist($categorie);
            $this->entityManager->flush();
            $this->addFlash('success', $this->translator->trans('categorie.flash.ajoutee', [], 'admin'));

            return $this->redirectToRoute('app_admin_categorie_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/categorie/new.html.twig', ['form' => $form]);
    }

    #[Route('/{id}/modifier', name: 'edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    // Affiche le formulaire de modification d'une catégorie
    public function edit(Request $request, Categorie $categorie): Response
    {
        $form = $this->createForm(CategorieType::class, $categorie);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->flush();
            $this->addFlash('success', $this->translator->trans('categorie.flash.modifiee', [], 'admin'));

            return $this->redirectToRoute('app_admin_categorie_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/categorie/edit.html.twig', ['form' => $form]);
    }

    #[Route('/{id}/supprimer', name: 'delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, Categorie $categorie): Response
    {
        if (!$this->isCsrfTokenValid('delete'.$categorie->getId(), $request->request->get('csrf'))) {
            $this->addFlash('danger', $this->translator->trans('flash.jeton_invalide', [], 'admin'));
        } elseif (!$categorie->getEvenements()->isEmpty()) {
            // Un événement a toujours une catégorie : on ne supprime pas une catégorie utilisée
            $this->addFlash('danger', $this->translator->trans('categorie.flash.utilisee', [], 'admin'));
        } else {
            $this->entityManager->remove($categorie);
            $this->entityManager->flush();
            $this->addFlash('success', $this->translator->trans('categorie.flash.supprimee', [], 'admin'));
        }

        return $this->redirectToRoute('app_admin_categorie_index', [], Response::HTTP_SEE_OTHER);
    }
}
