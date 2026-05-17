<?php

// src/Controller/PrincipalController.php

/**
 * ============================================================
 *  CONTRÔLEUR — Pages statiques
 * ============================================================
 *
 * Regroupe toutes les pages qui n'ont besoin d'aucune donnée
 * externe (base de données, service…) : accueil, à propos,
 * mentions légales.
 *
 * Accessible à tous les visiteurs, même non connectés.
 */

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController; // Classe de base des contrôleurs Symfony
use Symfony\Component\HttpFoundation\Response;                    // Objet représentant la réponse HTTP
use Symfony\Component\Routing\Attribute\Route;                   // Attribut pour déclarer la route (URL)

/**
 * Le mot-clé "final" empêche d'étendre cette classe.
 * C'est une bonne pratique pour les contrôleurs simples :
 * on signale qu'ils ne sont pas conçus pour être hérités.
 */
final class PrincipalController extends AbstractController
{
    /**
     * Répond à la racine du site : GET /
     * C'est la première page que voit un visiteur.
     *
     * name: 'app_home' est l'identifiant interne de cette route.
     * On peut l'utiliser partout dans l'application pour générer
     * le lien vers la page d'accueil, par exemple dans Twig :
     *   <a href="{{ path('app_home') }}">Accueil</a>
     */
    #[Route('/', name: 'app_home')]
    public function home(): Response
    {
        /**
         * render() génère une Response HTTP contenant le HTML
         * produit par le moteur de templates Twig.
         * Le fichier 'home/index.html.twig' se trouve dans templates/.
         */
        return $this->render('home/index.html.twig');
    }

    /**
     * #[Route('/a-propos', name: 'app_a_propos')] déclare que cette méthode
     * sera appelée quand l'utilisateur visite l'URL /a-propos.
     * Le paramètre "name" donne un identifiant interne à cette route,
     * utilisé pour générer des liens dans Twig : {{ path('app_a_propos') }}
     */
    #[Route('/a-propos', name: 'app_a_propos')]
    public function aPropos(): Response
    {
        /**
         * render() retourne une Response contenant le HTML généré
         * à partir du template Twig indiqué.
         * Ici pas de données à passer au template (page statique),
         * donc pas de second argument.
         */
        return $this->render('pages/a-propos/a-propos.html.twig');
    }

    /**
     * Répond à GET /donnees-legales et affiche la page des mentions légales.
     * Le nom de route 'app_donnees_legales' permet de générer le lien
     * dans Twig : {{ path('app_donnees_legales') }}
     */
    #[Route('/donnees-legales', name: 'app_donnees_legales')]
    public function donneesLegales(): Response
    {
        // Page entièrement statique : on rend le template sans passer de données
        return $this->render('pages/legal/donnees-legales.html.twig');
    }

    
}