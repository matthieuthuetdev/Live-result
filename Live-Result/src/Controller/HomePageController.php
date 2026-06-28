<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomePageController extends AbstractController
{
    #[Route('/', name: 'app_home_page')]
    public function index(): Response
    {
        return $this->render('home_page/index.html.twig', [
            'sports' => [
                [
                    'name' => 'Hockey sur glace',
                    'tag' => 'Patinoire',
                    'description' => 'Les prochains matchs live de hockey apparaitront ici.',
                ],
                [
                    'name' => 'Football',
                    'tag' => 'Stade',
                    'description' => 'Les affiches de foot en direct seront ajoutees dans cette section.',
                ],
                [
                    'name' => 'Basket',
                    'tag' => 'Arena',
                    'description' => 'Les rencontres de basket en cours seront bientot visibles.',
                ],
                [
                    'name' => 'Volley-ball',
                    'tag' => 'Gymnase',
                    'description' => 'Les matchs live de volley seront listes ici.',
                ],
            ],
        ]);
    }
}
