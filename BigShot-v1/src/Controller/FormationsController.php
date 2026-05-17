<?php

// src/Controller/FormationsController.php

/**
 * ============================================================
 *  CONTRÔLEUR — Page des formations
 * ============================================================
 *
 * Pour l'instant, ce contrôleur affiche une page statique.
 * À terme, il devra récupérer la liste des formations depuis
 * la base de données (via un Repository) et les passer au
 * template pour les afficher dynamiquement.
 *
 * Évolution prévue :
 *   - Injecter EntityManagerInterface ou FormationRepository
 *   - Récupérer les formations : $repo->findAll()
 *   - Les passer au template : render(..., ['formations' => $formations])
 */

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController; // Classe de base des contrôleurs Symfony
use Symfony\Component\HttpFoundation\Response;                    // Représente la réponse HTTP
use Symfony\Component\Routing\Attribute\Route;                   // Attribut pour déclarer la route

/**
 * "final" : cette classe n'est pas conçue pour être héritée.
 */
final class FormationsController extends AbstractController
{
    /**
     * Répond à GET /formations et affiche la liste des formations.
     * Accessible à tous (pas de restriction de rôle).
     */
    #[Route('/formations', name: 'app_formations')]
    public function index(): Response
    {
        // Pour l'instant, on affiche un template statique
        return $this->render('pages/formations/formations.html.twig');
    }
}
