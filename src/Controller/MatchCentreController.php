<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class MatchCentreController extends AbstractController
{
    #[Route('/match/centre', name: 'app_match_centre', methods: ['GET'])]
    public function index(): Response
    {
        return $this->redirectToRoute('app_home', ['_fragment' => 'match-centre']);
    }
}
