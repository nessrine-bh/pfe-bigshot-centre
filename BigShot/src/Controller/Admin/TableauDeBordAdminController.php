<?php

// src/Controller/Admin/TableauDeBordAdminController.php

/**
 * ============================================================
 *  CONTRÔLEUR SYMFONY — Tableau de bord administrateur
 * ============================================================
 *
 * Dans Symfony, un contrôleur est une classe PHP qui reçoit
 * une requête HTTP et retourne une réponse (page HTML, JSON, etc.).
 *
 * Ce contrôleur gère trois pages de l'espace administrateur :
 *   1. Le tableau de bord principal (/admin/)
 *   2. La complétion du profil (/admin/profil/completer)
 *   3. L'affichage du profil (/admin/profil)
 *
 * Toutes ces pages sont protégées : seuls les utilisateurs ayant
 * le rôle ROLE_ADMIN peuvent y accéder (voir #[IsGranted] plus bas).
 */

namespace App\Controller\Admin;

// Entités Doctrine utilisées dans ce contrôleur
use App\Entity\ProfilUtilisateur;
use App\Entity\Utilisateur;
use App\Entity\MessageContact;

// Formulaire pour compléter le profil
use App\Form\ProfilUtilisateurFormType;
// Service Doctrine pour interagir avec la base de données
use Doctrine\ORM\EntityManagerInterface;
// Classe de base que tout contrôleur Symfony doit étendre
// Elle fournit des raccourcis comme render(), redirectToRoute(), addFlash()...
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
// Représente la requête HTTP reçue (données POST, GET, fichiers uploadés, etc.)
use Symfony\Component\HttpFoundation\Request;
// Représente la réponse HTTP renvoyée au navigateur
use Symfony\Component\HttpFoundation\Response;
// Attribut PHP 8 qui permet de définir une route directement sur la méthode
use Symfony\Component\Routing\Attribute\Route;
// Attribut qui restreint l'accès à un rôle précis (sinon → erreur 403 Accès refusé)
use Symfony\Component\Security\Http\Attribute\IsGranted;
// Classe pour retourner une réponse JSON (utile pour les actions AJAX)
use Symfony\Component\HttpFoundation\JsonResponse;
// Service pour hacher les mots de passe de manière sécurisée
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Toutes les routes de ce contrôleur commencent par /admin.
 * C'est le préfixe défini sur la classe entière avec #[Route('/admin')].
 *
 * Seuls les utilisateurs avec le rôle ROLE_ADMIN peuvent accéder
 * à n'importe quelle action de ce contrôleur.
 */
#[Route('/admin')]
#[IsGranted('ROLE_ADMIN')]
class TableauDeBordAdminController extends AbstractController
{
    /**
     * Injection de dépendances via le constructeur.
     *
     * Symfony injecte automatiquement EntityManagerInterface,
     * le service principal de Doctrine pour lire/écrire en base de données.
     *
     * La syntaxe "private EntityManagerInterface $gestionnaireEntites"
     * est du "constructor promotion" PHP 8 : elle déclare ET initialise
     * la propriété en une seule ligne.
     *
     * @param EntityManagerInterface $gestionnaireEntites Gestionnaire Doctrine (injecté par Symfony)
     */
    public function __construct(
        private EntityManagerInterface $gestionnaireEntites,
    ) {
    }

    /**
     * Page principale du tableau de bord : /admin/
     *
     * Affiche les statistiques globales (nombre d'utilisateurs par rôle,
     * formations, inscriptions, messages) et la liste de tous les utilisateurs.
     *
     * Si l'admin n'a pas encore complété son profil, il est redirigé
     * vers la page de complétion avant de pouvoir accéder au tableau de bord.
     */
    #[Route('/', name: 'admin_tableau_de_bord')]
    public function index(): Response
    {
        // getUser() retourne l'objet de l'utilisateur actuellement connecté.
        // Le commentaire @var indique à l'IDE que c'est bien un objet Utilisateur
        // (et non juste UserInterface), pour bénéficier de l'autocomplétion.
        /** @var Utilisateur $admin */
        $admin = $this->getUser();

        // On récupère le profil lié à cet administrateur.
        $profil = $admin->getProfil();

        // Garde-fou : si le profil est absent ou incomplet (pas de prénom/nom),
        // on redirige vers la page de complétion avec un message d'avertissement.
        // addFlash() stocke un message temporaire en session, affiché une seule fois.
        if (!$profil || !$profil->getPrenom() || !$profil->getNom()) {
            $this->addFlash('warning', 'Veuillez compléter votre profil avant de continuer.');
            return $this->redirectToRoute('admin_profil_completer');
        }

        // On récupère le repository de l'entité Utilisateur.
        // Un repository est l'objet qui sait comment interroger la BDD pour une entité donnée.
        $depotUtilisateurs = $this->gestionnaireEntites->getRepository(Utilisateur::class);

        // count([]) compte tous les enregistrements de la table utilisateur sans filtre.
        $totalUtilisateurs = $depotUtilisateurs->count([]);

        // findAll() retourne un tableau avec TOUS les objets Utilisateur de la base.
        $utilisateurs = $depotUtilisateurs->findAll();

        // createQueryBuilder('u') crée un constructeur de requête DQL (langage de requête de Doctrine).
        // 'u' est l'alias qu'on donnera à l'entité Utilisateur dans la requête (comme un alias SQL).
        // LIKE '%ROLE_APPRENANT%' cherche dans le champ JSON "roles" si le rôle est présent.
        $totalApprenants = $depotUtilisateurs->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->where('u.roles LIKE :role')
            ->setParameter('role', '%ROLE_APPRENANT%')
            ->getQuery()
            ->getSingleScalarResult(); // Retourne une seule valeur scalaire (le nombre)

        $totalAdmins = $depotUtilisateurs->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->where('u.roles LIKE :role')
            ->setParameter('role', '%ROLE_ADMIN%')
            ->getQuery()
            ->getSingleScalarResult();

        // Ces compteurs sont mis à 0 en attendant la création des entités correspondantes.
        $totalFormations   = 0; // TODO : à remplacer quand l'entité Formation sera créée
        $totalInscriptions = 0; // TODO : à remplacer quand l'entité Inscription sera créée
        $totalCertificats  = 0; // TODO : à remplacer quand l'entité Certificat sera créée

        // Récupération des messages de contact
        $depotMessages = $this->gestionnaireEntites->getRepository(MessageContact::class);
        $totalMessages = $depotMessages->count([]);
        $messages      = $depotMessages->findBy([], ['createdAt' => 'DESC']);

        // render() génère la réponse HTML à partir d'un template Twig.
        // Le tableau passé en 2e argument contient les variables disponibles dans le template.
        return $this->render('admin/tableau-de-bord.html.twig', [
            'totalUtilisateurs' => $totalUtilisateurs,
            'totalApprenants'   => $totalApprenants,
            'totalAdmins'       => $totalAdmins,
            'totalFormations'   => $totalFormations,
            'totalInscriptions' => $totalInscriptions,
            'totalMessages'     => $totalMessages,
            'totalCertificats'  => $totalCertificats,
            'utilisateurs'      => $utilisateurs,
            'messages'          => $messages,
        ]);
    }

    /* ===========================
     * GESTION DU PROFIL ADMINISTRATEUR
     * ============================
     *
     * Ces méthodes permettent à l'administrateur de compléter son profil
     * avec des informations personnelles, d'afficher ces informations, et
     * de modifier son mot de passe.
     */

    /**
     * Page de complétion du profil administrateur : /admin/profil/completer
     *
     * Affiche un formulaire permettant à l'admin de renseigner
     * ses informations personnelles (prénom, nom, photo, etc.).
     * Gère aussi la soumission et la sauvegarde en base de données.
     *
     * @param Request $requete La requête HTTP (contient les données POST si le formulaire est soumis)
     */
    #[Route('/profil/completer', name: 'admin_profil_completer')]
    public function completerProfil(Request $requete): Response
    {
        /** @var Utilisateur $admin */
        $admin = $this->getUser();

        // Opérateur "null coalescent" (??) : si getProfil() retourne null,
        // on crée un nouveau ProfilUtilisateur vide plutôt que de planter.
        $profil = $admin->getProfil() ?? new ProfilUtilisateur();

        // On crée le formulaire Symfony en lui passant l'objet $profil à remplir.
        // Symfony va automatiquement lier les champs du formulaire aux propriétés de $profil.
        $formulaire = $this->createForm(ProfilUtilisateurFormType::class, $profil);

        // handleRequest() lit les données de la requête HTTP (POST) et les injecte dans le formulaire.
        // Si la requête n'est pas POST (simple affichage), le formulaire reste vide.
        $formulaire->handleRequest($requete);

        // isSubmitted() : le formulaire a-t-il été envoyé ?
        // isValid() : les données respectent-elles toutes les contraintes de validation ?
        // On vérifie les deux ensemble pour éviter de sauvegarder des données invalides.
        if ($formulaire->isSubmitted() && $formulaire->isValid()) {

            // Récupération du fichier uploadé pour la photo de profil.
            // getData() retourne un objet UploadedFile ou null si aucun fichier n'a été envoyé.
            /** @var \Symfony\Component\HttpFoundation\File\UploadedFile|null $fichier */
            $fichier = $formulaire->get('photoProfil')->getData();

            if ($fichier) {
                // uniqid() génère un identifiant unique pour éviter les conflits de noms de fichiers.
                // guessExtension() détecte automatiquement l'extension (.jpg, .png, etc.).
                $nomFichier = uniqid() . '.' . $fichier->guessExtension();

                // move() déplace le fichier temporaire vers le dossier de destination définitif.
                // kernel.project_dir est un paramètre Symfony qui pointe vers la racine du projet.
                $fichier->move(
                    $this->getParameter('kernel.project_dir') . '/public/uploads/photos',
                    $nomFichier
                );

                // On sauvegarde uniquement le nom du fichier en base (pas le chemin complet).
                $profil->setPhotoProfil($nomFichier);
            }

            // On associe le profil à l'administrateur connecté.
            $admin->setProfil($profil);

            // persist() signale à Doctrine qu'il doit suivre cet objet.
            $this->gestionnaireEntites->persist($profil);

            // flush() exécute réellement les requêtes SQL (INSERT ou UPDATE) en base.
            $this->gestionnaireEntites->flush();

            $this->addFlash('success', 'Profil complété avec succès!');

            return $this->redirectToRoute('admin_profil');
        }

        // Si le formulaire n'a pas encore été soumis (ou est invalide),
        // on affiche simplement le template avec le formulaire.
        // createView() convertit l'objet formulaire en objet affichable dans Twig.
        return $this->render('admin/completer-profil.html.twig', [
            'formulaire' => $formulaire,
        ]);
    }

    /**
     * Page d'affichage du profil administrateur : /admin/profil
     *
     * Simple page de lecture qui affiche les informations du profil
     * de l'administrateur connecté.
     */
    #[Route('/profil', name: 'admin_profil')]
    public function profil(): Response
    {
        /** @var Utilisateur $admin */
        $admin = $this->getUser();

        return $this->render('admin/profil-admin.html.twig', [
            // On passe le profil au template Twig pour l'afficher.
            'profil' => $admin->getProfil(),
        ]);
    }


    /**
     * Action pour modifier le mot de passe de l'administrateur (route POST)
     * L'administrateur peut changer son mot de passe en fournissant son mot de passe actuel,
     * le nouveau mot de passe, et une confirmation du nouveau mot de passe.
     */
    #[Route('/profil/modifier-mot-de-passe', name: 'admin_modifier_mot_de_passe', methods: ['POST'])]
    public function modifierMotDePasse(Request $requete, UserPasswordHasherInterface $hasher): JsonResponse
    {
        /** @var Utilisateur $admin */
        $admin = $this->getUser();

        $donnees = json_decode($requete->getContent(), true);

        $actuel       = $donnees['motDePasseActuel']  ?? '';
        $nouveau      = $donnees['nouveauMotDePasse'] ?? '';
        $confirmation = $donnees['confirmation']      ?? '';

        if (!$hasher->isPasswordValid($admin, $actuel)) {
            return new JsonResponse(['success' => false, 'message' => 'Mot de passe actuel incorrect.']);
        }

        if (strlen($nouveau) < 8) {
            return new JsonResponse(['success' => false, 'message' => 'Le mot de passe doit contenir au moins 8 caractères.']);
        }

        if ($nouveau !== $confirmation) {
            return new JsonResponse(['success' => false, 'message' => 'Les mots de passe ne correspondent pas.']);
        }

        $admin->setPassword($hasher->hashPassword($admin, $nouveau));
        $this->gestionnaireEntites->flush();

        return new JsonResponse(['success' => true]);
    }

    /* ===========================
     * GESTION DES UTILISATEURS
     * ============================
     *
     * Ces méthodes permettent à l'administrateur de consulter la liste
     * de tous les utilisateurs, d'afficher les détails d'un utilisateur,
     * de modifier les informations d'un utilisateur, et d'activer/désactiver
     * un compte utilisateur.
     */
    #[Route('/utilisateurs', name: 'admin_utilisateurs')]
    public function utilisateurs(): Response
    {
        $depot          = $this->gestionnaireEntites->getRepository(Utilisateur::class);
        $utilisateurs   = $depot->findAll();
        $totalApprenants = $depot->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->where('u.roles LIKE :role')
            ->setParameter('role', '%ROLE_APPRENANT%')
            ->getQuery()->getSingleScalarResult();
        $totalAdmins = $depot->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->where('u.roles LIKE :role')
            ->setParameter('role', '%ROLE_ADMIN%')
            ->getQuery()->getSingleScalarResult();

        return $this->render('admin/gestion/utilisateurs.html.twig', [
            'utilisateurs'    => $utilisateurs,
            'totalUtilisateurs' => count($utilisateurs),
            'totalApprenants' => $totalApprenants,
            'totalAdmins'     => $totalAdmins,
        ]);
    }

    /**
     * Page de détails d'un utilisateur : /admin/utilisateur/{id}
     * Affiche les informations d'un utilisateur spécifique.
     */
    #[Route('/utilisateur/{id}', name: 'admin_details_utilisateur')]
    public function detailsUtilisateur(Utilisateur $utilisateur): Response
    {

        // Un admin ne peut pas modifier un autre admin, et si c'est lui-même, on affiche une indication dans le template.
        $estAdminCible  = in_array('ROLE_ADMIN', $utilisateur->getRoles());
        $estLeMemeAdmin = $utilisateur->getId() === $this->getUser()->getId();
        $peutModifier   = !$estAdminCible;

        return $this->render('admin/gestion/details-utilisateur.html.twig', [
            'utilisateur' => $utilisateur,
            'peutModifier' => $peutModifier,
            'estLeMemeAdmin' => $estLeMemeAdmin,
        ]);
    }

    /**
     * Action pour modifier les informations d'un utilisateur (route POST)
     * L'administrateur peut modifier les informations personnelles d'un utilisateur
     * (prénom, nom, téléphone, etc.).
     */
    #[Route('/utilisateur/{id}/modifier', name: 'admin_modifier_utilisateur', methods: ['POST'])]
    public function modifierUtilisateur(Utilisateur $utilisateur, Request $requete): JsonResponse
    {
        $donnees = json_decode($requete->getContent(), true);

        $profil = $utilisateur->getProfil() ?? new ProfilUtilisateur();

        isset($donnees['civilite'])     && $profil->setCivilite($donnees['civilite']);
        isset($donnees['prenom'])       && $profil->setPrenom($donnees['prenom']);
        isset($donnees['nom'])          && $profil->setNom($donnees['nom']);
        isset($donnees['telephone'])    && $profil->setTelephone($donnees['telephone']);
        isset($donnees['ville'])        && $profil->setVille($donnees['ville']);
        isset($donnees['niveauEtudes']) && $profil->setNiveauEtudes($donnees['niveauEtudes']);
        isset($donnees['profession'])   && $profil->setProfession($donnees['profession']);
        isset($donnees['entreprise'])   && $profil->setEntreprise($donnees['entreprise']);

        if (isset($donnees['dateNaissance']) && $donnees['dateNaissance']) {
            $profil->setDateNaissance(new \DateTime($donnees['dateNaissance']));
        }

        $utilisateur->setProfil($profil);
        $this->gestionnaireEntites->persist($profil);
        $this->gestionnaireEntites->flush();

        return new JsonResponse(['success' => true]);
    }

    /**
     * Action pour activer/désactiver un compte utilisateur (route POST)
     * L'administrateur peut activer ou désactiver un compte utilisateur.
     */
    #[Route('/utilisateur/{id}/modifier-utilisateur-actif', name: 'admin_modifier_utilisateur_actif', methods: ['POST'])]
    public function toggleActifUtilisateur(Utilisateur $utilisateur): JsonResponse
    {
        // Sécurité : un admin ne peut pas se désactiver lui-même
        if ($utilisateur === $this->getUser()) {
            return new JsonResponse(['success' => false, 'message' => 'Action impossible sur votre propre compte.'], 403);
        }

        $utilisateur->setIsActive(!$utilisateur->isActive());
        $this->gestionnaireEntites->flush();

        return new JsonResponse(['success' => true, 'isActive' => $utilisateur->isActive()]);
    }
    

    /* ===========================
     * GESTION DES MESSAGES DE CONTACT
     * ============================
     *
     * Ces méthodes permettent à l'administrateur de consulter les messages
     * envoyés via le formulaire de contact, de les marquer comme lus/non lus,
     * et d'afficher les détails de chaque message.
     */

    /**
     * Page de gestion des messages de contact : /admin/messages
     * Affiche la liste de tous les messages reçus, avec des indicateurs de statut
     */
    #[Route('/messages', name: 'admin_messages')]
    public function messages(): Response
    {
        $depot    = $this->gestionnaireEntites->getRepository(MessageContact::class);
        $messages = $depot->findBy([], ['createdAt' => 'DESC']);

        $totalLus    = $depot->count(['estLu' => true]);
        $totalNonLus = $depot->count(['estLu' => false]);

        return $this->render('admin/gestion/messages.html.twig', [
            'messages'    => $messages,
            'totalLus'    => $totalLus,
            'totalNonLus' => $totalNonLus,
        ]);
    }

    #[Route('/message/{id}', name: 'admin_message_details')]
    public function detailsMessage(MessageContact $message): Response
    {
        if (!$message->estLu()) {
            $message->setEstLu(true);
            $this->gestionnaireEntites->flush();
        }

        return $this->render('admin/gestion/details-message-contact.html.twig', [
            'message' => $message,
        ]);
    }

    #[Route('/message/{id}/toggle-lu', name: 'admin_message_toggle_lu', methods: ['POST'])]
    public function toggleLuMessage(MessageContact $message): JsonResponse
    {
        $message->setEstLu(!$message->estLu());
        $this->gestionnaireEntites->flush();

        return new JsonResponse([
            'success' => true,
            'estLu'  => $message->estLu(),
        ]);
    }

    /* ===========================
    * GESTION DES FORMATIONS
    * ============================
    * 
    */
    #[Route('/formations', name: 'admin_formations')]
    public function formations(): Response
    {
        return $this->render('admin/gestion/formations.html.twig');
    }

    /* ===========================
    * GESTION DES INSCRIPTIONS
    * ============================
    * 
    */
    #[Route('/inscriptions', name: 'admin_inscriptions')]
    public function inscriptions(): Response
    {
        return $this->render('admin/gestion/inscriptions.html.twig');
    }

    /* ===========================
    * GESTION DES CERTIFICATS
    * ============================
    * 
    */
    #[Route('/certificats', name: 'admin_certificats')]
    public function certificats(): Response
    {
        return $this->render('admin/gestion/certificats.html.twig');
    }
}
