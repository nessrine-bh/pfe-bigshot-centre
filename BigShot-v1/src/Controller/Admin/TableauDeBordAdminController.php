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

        $totalResponsables = $depotUtilisateurs->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->where('u.roles LIKE :role')
            ->setParameter('role', '%ROLE_RESPONSABLE_FORMATION%')
            ->getQuery()
            ->getSingleScalarResult();

        $totalAdmins = $depotUtilisateurs->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->where('u.roles LIKE :role')
            ->setParameter('role', '%ROLE_ADMIN%')
            ->getQuery()
            ->getSingleScalarResult();

        // Ces compteurs sont mis à 0 en attendant la création des entités correspondantes.
        $totalFormations   = 0; // TODO : à remplacer quand l'entité Formation sera créée
        $totalInscriptions = 0; // TODO : à remplacer quand l'entité Inscription sera créée
        $totalMessages     = 0; // TODO : à remplacer quand l'entité Message sera créée

        // render() génère la réponse HTML à partir d'un template Twig.
        // Le tableau passé en 2e argument contient les variables disponibles dans le template.
        return $this->render('admin/tableau-de-bord.html.twig', [
            'totalUtilisateurs' => $totalUtilisateurs,
            'totalApprenants'   => $totalApprenants,
            'totalResponsables' => $totalResponsables,
            'totalAdmins'       => $totalAdmins,
            'totalFormations'   => $totalFormations,
            'totalInscriptions' => $totalInscriptions,
            'totalMessages'     => $totalMessages,
            'utilisateurs'      => $utilisateurs,
        ]);
    }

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

            $this->addFlash('success', 'Profil complété avec succès. Bienvenue !');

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
}
