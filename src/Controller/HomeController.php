<?php

namespace App\Controller;

use App\Repository\CategorieRepository;
use App\Repository\EvenementRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(
        Request $request,
        EvenementRepository $evenementRepository,
        CategorieRepository $categorieRepository
    ): Response {
        $categorieId = $request->query->getInt('categorie') ?: null;
        $categorie = $categorieId ? $categorieRepository->find($categorieId) : null;

        return $this->render('home/index.html.twig', [
            'evenements' => $evenementRepository->findAVenir($categorie),
            'categories' => $categorieRepository->findAll(),
            'categorieActive' => $categorieId,
        ]);
    }
}