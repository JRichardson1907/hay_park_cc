<?php

namespace App\Controller;

use App\Entity\ClubPosition;
use App\Form\PersonnelType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Routing\Attribute\Route;

final class PersonnelController extends AbstractController
{
    #[Route('/personnel', name: 'app_personnel', methods: ['GET'])]
    public function index(): Response
    {
        return $this->redirectToRoute('app_home', ['_fragment' => 'personnel']);
    }

    #[Route('/personnel/{id}/edit', name: 'app_personnel_edit', requirements: ['id' => '[0-9]+'], methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_PERSONNEL_EDITOR')]
    public function edit(ClubPosition $position, Request $request, EntityManagerInterface $manager): Response
    {
        $form = $this->createForm(PersonnelType::class, $position);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $manager->flush();
            $this->addFlash('success', $position->getTitle().' updated.');

            return $this->redirectToRoute('app_home', ['_fragment' => 'personnel'], Response::HTTP_SEE_OTHER);
        }

        return $this->render('personnel/edit.html.twig', [
            'position' => $position,
            'form' => $form,
        ]);
    }
}
