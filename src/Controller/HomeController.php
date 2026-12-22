<?php

namespace App\Controller;

use App\Service\MatchCentreService;
use App\Service\PersonnelDirectory;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(
        MatchCentreService $matchCentre,
        PersonnelDirectory $directory,
    ): Response {
        return $this->render('home/index.html.twig', [
            'draw' => $matchCentre->getDraw(),
            'personnel' => $directory->getGroups(),
        ]);
    }
}
