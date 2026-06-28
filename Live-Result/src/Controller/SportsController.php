<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class SportsController extends AbstractController
{
    #[Route('/sports', name: 'app_sports')]
    public function index(): Response
    {
        return $this->render('sports/index.html.twig', [
            'sports' => [
                'Hockey sur glace',
                'Football',
                'Basket',
                'Volley-ball',
            ],
        ]);
    }
}
