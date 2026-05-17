<?php

namespace App\Controller;

use App\Entity\Formateur;
use App\Repository\FormateursRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[IsGranted('ROLE_ADMIN')]
class FormateursController extends AbstractController
{
    public function __construct(
        private FormateursRepository $formateursRepository,
        private ValidatorInterface   $validator,
    ) {}

    // ──────────────────────────────────────────────
    //  LISTE
    // ──────────────────────────────────────────────
    #[Route('/formateurs', name: 'admin_formateurs', methods: ['GET'])]
    public function formateurs(): Response
    {
        $formateurs      = $this->formateursRepository->findAll();
        $totalFormateurs = $this->formateursRepository->countTotal();

        return $this->render('admin/gestion/formateurs.html.twig', [
            'formateurs'      => $formateurs,
            'totalFormateurs' => $totalFormateurs,
        ]);
    }

    // ──────────────────────────────────────────────
    //  DÉTAILS
    // ──────────────────────────────────────────────
    #[Route('/formateurs/{id}', name: 'admin_formateurs_details', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function details(Formateur $formateur): Response
    {
        return $this->render('admin/gestion/details-formateur.html.twig', [
            'formateur' => $formateur,
        ]);
    }

    // ──────────────────────────────────────────────
    //  MODIFIER (AJAX)
    // ──────────────────────────────────────────────
    #[Route('/formateurs/{id}/modifier', name: 'admin_formateurs_modifier', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function modifier(Formateur $formateur, Request $request): JsonResponse
    {
        $donnees = json_decode($request->getContent(), true);

        if (!$donnees) {
            return $this->json(['success' => false, 'message' => 'Données invalides.'], 400);
        }

        // Sauvegarde des valeurs originales pour rollback si erreur
        $ancienPrenom     = $formateur->getPrenom();
        $ancienNom        = $formateur->getNom();
        $ancienEmail      = $formateur->getEmail();
        $ancienTelephone  = $formateur->getTelephone();
        $ancienSpecialite = $formateur->getSpecialite();
        $ancienneBio      = $formateur->getBiographie();

        $formateur
            ->setPrenom(trim($donnees['prenom']     ?? $ancienPrenom))
            ->setNom(trim($donnees['nom']           ?? $ancienNom))
            ->setEmail(trim($donnees['email']       ?? $ancienEmail))
            ->setTelephone(trim($donnees['telephone'] ?? '') ?: null)
            ->setSpecialite(trim($donnees['specialite'] ?? $ancienSpecialite))
            ->setBiographie(trim($donnees['biographie'] ?? '') ?: null);

        // Validation Symfony
        $erreurs = $this->validator->validate($formateur);

        if (count($erreurs) > 0) {
            // Rollback
            $formateur
                ->setPrenom($ancienPrenom)
                ->setNom($ancienNom)
                ->setEmail($ancienEmail)
                ->setTelephone($ancienTelephone)
                ->setSpecialite($ancienSpecialite)
                ->setBiographie($ancienneBio);

            $messages = [];
            foreach ($erreurs as $erreur) {
                $messages[] = $erreur->getMessage();
            }

            return $this->json([
                'success' => false,
                'message' => implode(' ', $messages),
            ], 422);
        }

        $this->formateursRepository->save($formateur, true);

        return $this->json(['success' => true]);
    }

    // ──────────────────────────────────────────────
    //  SUPPRIMER
    // ──────────────────────────────────────────────
    #[Route('/formateurs/{id}/supprimer', name: 'admin_formateurs_supprimer', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function supprimer(Formateur $formateur, Request $request): Response
    {
        if ($this->isCsrfTokenValid('supprimer' . $formateur->getId(), $request->request->get('_token'))) {
            $this->formateursRepository->remove($formateur, true);
            $this->addFlash('success', 'Formateur supprimé avec succès.');
        }

        return $this->redirectToRoute('admin_formateurs');
    }
}