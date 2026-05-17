<?php

// src/Controller/ProfilUtilisateurController.php

/**
 * ============================================================
 *  CONTRÔLEUR — Profil de l'utilisateur connecté
 * ============================================================
 *
 * Un contrôleur Symfony est une classe PHP dont chaque méthode
 * correspond à une page (une URL). Il reçoit la requête HTTP,
 * effectue les traitements nécessaires, puis retourne une réponse
 * (généralement une page HTML rendue depuis un template Twig).
 *
 * Ce contrôleur gère deux pages :
 *   - /profil          → affichage du profil en lecture seule
 *   - /profil/modifier → formulaire de modification du profil
 *
 * L'attribut #[IsGranted] appliqué sur la CLASSE protège toutes
 * les méthodes : un utilisateur non connecté est automatiquement
 * redirigé vers la page de connexion par Symfony.
 */

namespace App\Controller;

// ── Imports ──────────────────────────────────────────────────────────────────
// Chaque "use" importe une classe externe dont on a besoin dans ce fichier.

use App\Form\ModifierProfilType;                                        // Notre formulaire de modification de profil
use Doctrine\ORM\EntityManagerInterface;                                // Permet de sauvegarder des données en base
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;       // Classe de base des contrôleurs Symfony
use Symfony\Component\HttpFoundation\Request;                           // Représente la requête HTTP (GET, POST, fichiers...)
use Symfony\Component\HttpFoundation\Response;                          // Représente la réponse HTTP renvoyée au navigateur
use Symfony\Component\Routing\Attribute\Route;                          // Attribut pour déclarer l'URL associée à une méthode
use Symfony\Component\Security\Http\Attribute\IsGranted;                // Attribut pour restreindre l'accès par rôle
use Symfony\Component\String\Slugger\SluggerInterface;                  // Transforme un nom de fichier en chaîne sûre (sans accents ni espaces)
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface; // Service pour hacher les mots de passe de façon sécurisée
use Symfony\Component\HttpFoundation\JsonResponse; // Permet de retourner une réponse JSON (pour les requêtes AJAX)

// ── Déclaration de la classe ──────────────────────────────────────────────────

/**
 * #[IsGranted('ROLE_USER')] sur la classe = toutes les méthodes sont protégées.
 * Seuls les utilisateurs connectés peuvent y accéder.
 *
 * ROLE_USER est le rôle de base attribué automatiquement à tout utilisateur
 * authentifié dans Symfony. ROLE_ADMIN l'inclut implicitement.
 */
#[IsGranted('ROLE_USER')]
class ProfilUtilisateurController extends AbstractController
{
    // =========================================================================
    //  MÉTHODE 1 — Affichage du profil (lecture seule)
    // =========================================================================

    /**
     * #[Route(...)] est un "attribut PHP 8" qui indique à Symfony :
     *   - quelle URL déclenche cette méthode ('/profil')
     *   - le nom interne de la route ('app_profil'), utilisé dans path() dans Twig
     *
     * Cette méthode ne fait que récupérer des données et les envoyer au template.
     * Elle ne modifie rien en base de données.
     */
    #[Route('/profil', name: 'app_profil')]
    public function afficher(): Response
    {
        // Si l'utilisateur est un administrateur, on le redirige vers son espace dédié.
        // redirectToRoute() génère une réponse HTTP 302 (redirection).
        if ($this->isGranted('ROLE_ADMIN')) {
            return $this->redirectToRoute('admin_tableau_de_bord');
        }

        /**
         * getUser() retourne l'objet de l'utilisateur actuellement connecté.
         * Le @var ci-dessous est un commentaire pour l'IDE (PHPStorm, VSCode...)
         * qui lui précise le type exact de l'objet retourné.
         * Sans ça, l'IDE ne saurait pas que $utilisateur est un App\Entity\Utilisateur.
         */
        /** @var \App\Entity\Utilisateur $utilisateur */
        $utilisateur = $this->getUser();

        // getProfil() exploite la relation OneToOne définie dans l'entité Utilisateur.
        // Doctrine charge automatiquement l'entité ProfilUtilisateur associée.
        $profil = $utilisateur->getProfil();

        /**
         * render() compile le template Twig et retourne la page HTML finale.
         * Le tableau en 2e argument définit les variables accessibles dans le template :
         *   - {{ utilisateur }} → l'entité Utilisateur (email, rôles...)
         *   - {{ profil }}      → l'entité ProfilUtilisateur (nom, prénom, photo...)
         */
        return $this->render('pages/profil/profil.html.twig', [
            'utilisateur' => $utilisateur,
            'profil'      => $profil,
        ]);
    }

    // =========================================================================
    //  MÉTHODE 2 — Modification du profil (formulaire)
    // =========================================================================

    /**
     * Cette méthode gère à la fois :
     *   - l'affichage du formulaire (requête GET : l'utilisateur arrive sur la page)
     *   - le traitement du formulaire (requête POST : l'utilisateur a cliqué "Enregistrer")
     *
     * C'est un pattern classique dans Symfony : une seule route, deux comportements
     * selon le type de requête HTTP.
     *
     * Les paramètres de la méthode sont injectés automatiquement par Symfony
     * (c'est ce qu'on appelle l'injection de dépendances) :
     *   - $requete         : contient toutes les données envoyées par le navigateur
     *   - $gestionnaireEntites : permet de lire/écrire en base de données via Doctrine
     *   - $slugger         : utilitaire pour nettoyer les noms de fichiers uploadés
     */
    #[Route('/profil/modifier', name: 'app_profil_modifier')]
    public function modifier(
        Request $requete,
        EntityManagerInterface $gestionnaireEntites,
        SluggerInterface $slugger
    ): Response {

        /** @var \App\Entity\Utilisateur $utilisateur */
        $utilisateur = $this->getUser();

        // On récupère le profil lié à cet utilisateur
        $profil = $utilisateur->getProfil();

        /**
         * createForm() instancie le formulaire en lui associant l'objet $profil.
         * Symfony va automatiquement pré-remplir les champs du formulaire
         * avec les valeurs actuelles de $profil (nom, prénom...).
         */
        $formulaire = $this->createForm(ModifierProfilType::class, $profil);

        /**
         * handleRequest() analyse la requête HTTP.
         * Si la requête est un POST (soumission du formulaire), il remplit
         * automatiquement l'objet $profil avec les nouvelles valeurs saisies.
         * Si c'est un GET (simple affichage), il ne fait rien.
         */
        $formulaire->handleRequest($requete);

        // ── Traitement du formulaire soumis ──────────────────────────────────
        // isSubmitted() = le formulaire a été envoyé (requête POST)
        // isValid()     = toutes les contraintes de validation sont respectées
        if ($formulaire->isSubmitted() && $formulaire->isValid()) {

            // ── Gestion de l'upload de la photo de profil ─────────────────
            // getData() récupère le fichier uploadé par l'utilisateur.
            // Ce champ est "non mappé" (mapped: false dans le FormType),
            // donc Symfony ne le gère pas automatiquement : on s'en occupe ici.
            $fichierPhoto = $formulaire->get('fichierPhoto')->getData();

            if ($fichierPhoto) {

                // On extrait le nom du fichier sans son extension (ex: "ma photo" → "ma photo")
                $nomOriginal = pathinfo($fichierPhoto->getClientOriginalName(), PATHINFO_FILENAME);

                // slug() transforme le nom en chaîne sûre pour le système de fichiers :
                // supprime les accents, remplace les espaces par des tirets
                // Ex: "ma photo été" → "ma-photo-ete"
                $nomNettoye = $slugger->slug($nomOriginal);

                // uniqid() génère un identifiant unique pour éviter les conflits de noms
                // guessExtension() détecte l'extension réelle du fichier (jpg, png, webp...)
                $nouveauNom = $nomNettoye . '-' . uniqid() . '.' . $fichierPhoto->guessExtension();

                // On déplace le fichier temporaire vers le dossier final public/uploads/photos/
                // getParameter() lit les paramètres définis dans config/services.yaml
                $fichierPhoto->move(
                    $this->getParameter('kernel.project_dir') . '/public/uploads/photos',
                    $nouveauNom
                );

                // ── Suppression de l'ancienne photo ───────────────────────
                // Pour ne pas encombrer le serveur, on supprime l'ancienne photo
                // si elle existe avant d'enregistrer la nouvelle.
                $anciennePhoto = $profil->getPhotoProfil();
                if ($anciennePhoto) {
                    $cheminAnciennePhoto = $this->getParameter('kernel.project_dir') . '/public/uploads/photos/' . $anciennePhoto;
                    // file_exists() vérifie que le fichier existe bien avant de le supprimer
                    if (file_exists($cheminAnciennePhoto)) {
                        unlink($cheminAnciennePhoto); // unlink() = supprimer un fichier en PHP
                    }
                }

                // On met à jour l'entité avec le nouveau nom de fichier
                $profil->setPhotoProfil($nouveauNom);
            }

            /**
             * flush() envoie toutes les modifications en base de données.
             * Doctrine compare l'état actuel de l'entité avec son état d'origine
             * et génère automatiquement la requête SQL UPDATE nécessaire.
             * On n'a pas besoin d'écrire le SQL soi-même.
             */
            $gestionnaireEntites->flush();

            /**
             * addFlash() ajoute un message temporaire (dit "flash") qui sera
             * affiché une seule fois sur la prochaine page.
             * Le type 'success' peut être stylisé dans le template de base.
             */
            $this->addFlash('success', 'Ton profil a été mis à jour avec succès !');

            // Après la sauvegarde, on redirige vers la page de profil (lecture seule).
            // C'est une bonne pratique : évite la re-soumission du formulaire si l'utilisateur
            // actualise la page (pattern Post/Redirect/Get).
            return $this->redirectToRoute('app_profil');
        }

        // ── Affichage du formulaire (GET ou formulaire invalide) ──────────────
        // createView() prépare le formulaire pour l'affichage dans Twig.
        // Si le formulaire a été soumis mais est invalide, Twig affichera
        // automatiquement les messages d'erreur à côté de chaque champ.
        return $this->render('pages/profil/modifier-profil.html.twig', [
            'formulaire' => $formulaire,
            'profil'     => $profil,
        ]);
    }

    #[Route('/profil/modifier-mot-de-passe', name: 'app_profil_modifier_mot_de_passe', methods: ['POST'])]
    public function modifierMotDePasse(
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        /** @var Utilisateur $utilisateur */
        $utilisateur = $this->getUser();

        if (!$utilisateur) {
            return $this->json(['success' => false, 'message' => 'Non authentifié.'], 401);
        }

        $donnees = json_decode($request->getContent(), true);

        $motDePasseActuel  = trim($donnees['motDePasseActuel']  ?? '');
        $nouveauMotDePasse = trim($donnees['nouveauMotDePasse'] ?? '');
        $confirmation      = trim($donnees['confirmation']      ?? '');

        // ── Validation ──────────────────────────────────────────────
        if (!$motDePasseActuel || !$nouveauMotDePasse || !$confirmation) {
            return $this->json(['success' => false, 'message' => 'Veuillez remplir tous les champs.']);
        }

        if (!$passwordHasher->isPasswordValid($utilisateur, $motDePasseActuel)) {
            return $this->json(['success' => false, 'message' => 'Le mot de passe actuel est incorrect.']);
        }

        if ($nouveauMotDePasse !== $confirmation) {
            return $this->json(['success' => false, 'message' => 'La confirmation ne correspond pas au nouveau mot de passe.']);
        }

        if (strlen($nouveauMotDePasse) < 8) {
            return $this->json(['success' => false, 'message' => 'Le nouveau mot de passe doit contenir au moins 8 caractères.']);
        }

        if ($motDePasseActuel === $nouveauMotDePasse) {
            return $this->json(['success' => false, 'message' => 'Le nouveau mot de passe doit être différent de l\'ancien.']);
        }

        // ── Hachage et persistance ───────────────────────────────────
        $nouveauHash = $passwordHasher->hashPassword($utilisateur, $nouveauMotDePasse);
        $utilisateur->setPassword($nouveauHash);
        $entityManager->flush();

        return $this->json(['success' => true]);
    }
}