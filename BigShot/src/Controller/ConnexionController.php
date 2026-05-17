<?php

// src/Controller/ConnexionController.php

/**
 * ============================================================
 *  CONTRÔLEUR — Connexion et déconnexion
 * ============================================================
 *
 * Ce contrôleur gère l'authentification des utilisateurs.
 *
 * Point important : Symfony intercepte lui-même le traitement
 * du formulaire de connexion (vérification email/mot de passe,
 * création de la session…). Ce contrôleur ne fait qu'afficher
 * le formulaire et gérer les redirections. La logique de sécurité
 * est configurée dans config/packages/security.yaml.
 */

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;   // Classe de base des contrôleurs
use Symfony\Component\HttpFoundation\Response;                      // Représente la réponse HTTP
use Symfony\Component\Routing\Attribute\Route;                     // Attribut de déclaration de route
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils; // Service Symfony pour récupérer les erreurs d'authentification

class ConnexionController extends AbstractController
{
    /**
     * -------------------------------------------------------
     *  Page de connexion : GET /connexion
     * -------------------------------------------------------
     * Affiche le formulaire de connexion.
     * Si l'utilisateur est déjà connecté, on le redirige directement.
     *
     * @param AuthenticationUtils $authenticationUtils
     *        Service Symfony qui donne accès à la dernière erreur d'authentification
     *        (ex : "Identifiants invalides") après une tentative de connexion ratée.
     */
    #[Route('/connexion', name: 'app_connexion')]
    public function connexion(AuthenticationUtils $authenticationUtils): Response
    {
        /**
         * getUser() retourne l'utilisateur connecté, ou null s'il ne l'est pas.
         * Si l'utilisateur est déjà authentifié, inutile de lui montrer la page
         * de connexion — on le redirige vers son profil.
         */
        if ($this->getUser()) {
            return $this->redirectToRoute('app_profil');
        }

        /**
         * getLastAuthenticationError() retourne la dernière erreur de connexion
         * survenue (ex : après un mauvais mot de passe).
         * Cette erreur est stockée temporairement en session par Symfony
         * et sera affichée dans le template Twig.
         * Retourne null s'il n'y a pas eu d'erreur.
         */
        $erreur = $authenticationUtils->getLastAuthenticationError();

        /**
         * On passe deux variables au template :
         *  - 'last_username' : vide ici — on ne pré-remplit pas le champ email
         *                      (Note : ce nom de clé est imposé par Symfony/le template,
         *                       ne pas le renommer sans adapter le fichier Twig correspondant)
         *  - 'error'         : l'éventuelle erreur d'authentification à afficher
         */
        return $this->render('pages/connexion/connexion.html.twig', [
            'last_username' => "",
            'error'         => $erreur,
        ]);
    }

    /**
     * -------------------------------------------------------
     *  Déconnexion : /deconnexion
     * -------------------------------------------------------
     * Cette méthode ne s'exécute JAMAIS vraiment.
     *
     * Quand l'utilisateur visite /deconnexion, Symfony intercepte
     * la requête AVANT d'appeler cette méthode, grâce à la
     * configuration "logout" dans security.yaml.
     * Symfony détruit la session et redirige l'utilisateur.
     *
     * Le corps de la méthode est donc un leurre : il lève une
     * exception pour signaler clairement que ce code ne devrait
     * pas être atteint. C'est une convention Symfony documentée.
     */
    #[Route('/deconnexion', name: 'app_deconnexion')]
    public function deconnexion(): void
    {
        // Cette ligne ne sera jamais exécutée.
        // Symfony intercepte /deconnexion via security.yaml avant d'arriver ici.
        throw new \LogicException('Cette méthode peut être vide - elle sera interceptée par la clé de déconnexion dans votre configuration de sécurité.');
    }
}
