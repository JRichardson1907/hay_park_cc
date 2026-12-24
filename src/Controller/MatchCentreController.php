<?php

namespace App\Controller;

use App\Service\MatchCalendar;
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

    #[Route('/match/{id}.ics', name: 'app_match_calendar', methods: ['GET'])]
    public function calendar(string $id, MatchCalendar $calendar): Response
    {
        $event = $calendar->event($id) ?? throw $this->createNotFoundException();

        return new Response($event, headers: [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="hay-park-'.$id.'.ics"',
        ]);
    }
}
