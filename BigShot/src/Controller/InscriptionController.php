<?php

// src/Controller/InscriptionController.php

/**
 * ============================================================
 *  CONTRÔLEUR — Inscription et vérification d'email
 * ============================================================
 *
 * Ce contrôleur gère deux étapes du parcours d'inscription :
 *
 *  1. /inscription      → Affiche et traite le formulaire d'inscription.
 *                         Crée le compte, hache le mot de passe, gère l'upload de la photo,
 *
 *  2. /verification/email → Traite le clic sur le lien reçu par email.
 *                           Valide la signature du lien et marque le
 *                           compte comme vérifié en base de données.
 */

namespace App\Controller;

use App\Entity\Utilisateur;                                         // Entité représentant un utilisateur en BDD
use App\Entity\ProfilUtilisateur;                                   // Entité représentant le profil (prénom, nom, photo…)
use App\Form\InscriptionFormType;                                   // Classe du formulaire d'inscription
use Doctrine\ORM\EntityManagerInterface;                            // Service Doctrine pour lire/écrire en BDD
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;  // Classe de base des contrôleurs Symfony
use Symfony\Component\HttpFoundation\File\UploadedFile;            // Représente un fichier uploadé par l'utilisateur
use Symfony\Component\HttpFoundation\Request;                      // Contient toutes les données de la requête HTTP
use Symfony\Component\HttpFoundation\Response;                     // Représente la réponse HTTP renvoyée au navigateur
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface; // Service pour hacher les mots de passe
use Symfony\Component\Routing\Attribute\Route;                    // Attribut pour déclarer une route (URL)
use Symfony\Contracts\Translation\TranslatorInterface;             // Service de traduction des messages

class InscriptionController extends AbstractController
{
    public function __construct()
    {
    }

    /**
     * -------------------------------------------------------
     *  Formulaire d'inscription : GET et POST /inscription
     * -------------------------------------------------------
     * - GET  : affiche le formulaire vide
     * - POST : traite les données soumises, crée le compte
     *
     * @param Request                       $requete            La requête HTTP (contient les données POST du formulaire)
     * @param UserPasswordHasherInterface   $hacheurMotDePasse  Service pour hacher le mot de passe avant stockage
     * @param EntityManagerInterface        $gestionnaireEntites Service Doctrine pour persister et flush en BDD
     */
    #[Route('/inscription', name: 'app_inscription')]
    public function inscrire(
        Request $requete,
        UserPasswordHasherInterface $hacheurMotDePasse,
        EntityManagerInterface $gestionnaireEntites
    ): Response {

        // On crée un nouvel utilisateur vide — il sera rempli par le formulaire
        $utilisateur = new Utilisateur();

        /**
         * On crée également un profil vide et on l'associe à l'utilisateur.
         * Grâce à l'option cascade: ['persist'] sur la relation en base,
         * sauvegarder l'utilisateur sauvegarde automatiquement le profil aussi.
         */
        $profil = new ProfilUtilisateur();
        $utilisateur->setProfil($profil);

        /**
         * createForm() crée un objet formulaire à partir de la classe InscriptionFormType.
         * On lui passe $utilisateur : Symfony le "lie" au formulaire.
         * Quand le formulaire sera soumis, il mettra à jour les propriétés de
         * $utilisateur automatiquement (email, profil, etc.).
         */
        $formulaire = $this->createForm(InscriptionFormType::class, $utilisateur);

        /**
         * handleRequest() analyse la requête HTTP :
         *  - Si GET (premier affichage) : rien ne se passe, le formulaire reste vide
         *  - Si POST (soumission)        : les données sont injectées dans $utilisateur
         *                                  et la validation est déclenchée
         */
        $formulaire->handleRequest($requete);

        /**
         * isSubmitted() → le formulaire a-t-il été envoyé ?
         * isValid()     → toutes les contraintes de validation sont-elles respectées ?
         *                 (email bien formé, mot de passe assez long, champs requis, etc.)
         */
        if ($formulaire->isSubmitted() && $formulaire->isValid()) {

            /**
             * Le champ "plainPassword" est déclaré avec mapped: false dans le FormType.
             * Cela signifie que Symfony ne l'associe PAS automatiquement à une propriété
             * de l'entité — on doit le récupérer manuellement ici.
             */
            $motDePasseClair = $formulaire->get('plainPassword')->getData();

            /**
             * On hache le mot de passe avant de le stocker.
             * hashPassword() applique l'algorithme configuré dans security.yaml
             * (bcrypt, argon2i, etc.) et retourne une chaîne illisible.
             * On ne stocke JAMAIS un mot de passe en clair en base de données.
             */
            $utilisateur->setPassword(
                $hacheurMotDePasse->hashPassword($utilisateur, $motDePasseClair)
            );

            // Rôle par défaut : tous les nouveaux inscrits sont des apprenants
            $utilisateur->setRoles(['ROLE_APPRENANT']);

            // Par défaut, le compte est vérifié
            $utilisateur->setIsVerified(true);
            $utilisateur->setIsActive(true); // Le compte est actif dès sa création
            
            /**
             * Gestion de l'upload de la photo de profil.
             * Le champ photo est dans le sous-formulaire "profil",
             * d'où le double get() : get('profil')->get('photoProfil').
             *
             * @var UploadedFile|null $fichierPhoto
             */
            $fichierPhoto = $formulaire->get('profil')->get('photoProfil')->getData();

            if ($fichierPhoto) {
                /**
                 * uniqid() génère un identifiant unique basé sur le temps (ex: 64f3a2b1c8e4d).
                 * guessExtension() détermine l'extension à partir du type MIME du fichier
                 * (ex: "image/jpeg" → "jpg").
                 * On combine les deux pour créer un nom de fichier unique et sans conflit.
                 */
                $nomFichier = uniqid() . '.' . $fichierPhoto->guessExtension();

                /**
                 * move() déplace le fichier depuis son emplacement temporaire
                 * vers le dossier de destination dans public/.
                 * getParameter('kernel.project_dir') retourne le chemin absolu
                 * vers la racine du projet Symfony.
                 */
                $fichierPhoto->move(
                    $this->getParameter('kernel.project_dir') . '/public/uploads/photos',
                    $nomFichier
                );

                // On stocke uniquement le nom du fichier (pas le chemin complet) en BDD
                $profil->setPhotoProfil($nomFichier);
            } else {
                // Aucune photo fournie → on assigne l'avatar par défaut
                $source      = $this->getParameter('kernel.project_dir') . '/public/assets/avatar-placeholder.png';
                $destination = $this->getParameter('kernel.project_dir') . '/public/uploads/photos/avatar-placeholder.png';

                if (!file_exists($destination)) {
                    copy($source, $destination);
                }

                $profil->setPhotoProfil('avatar-placeholder.png');
            }

            /**
             * persist() dit à Doctrine : "surveille cet objet, il faudra l'insérer en BDD".
             * L'objet n'a pas encore d'ID à ce stade.
             */
            $gestionnaireEntites->persist($utilisateur);

            /**
             * flush() exécute toutes les opérations en attente (INSERT, UPDATE, DELETE)
             * en une seule transaction SQL.
             * Après flush(), l'utilisateur possède un ID généré par la base de données,
             * et le profil est également sauvegardé grâce au cascade persist.
             */
            $gestionnaireEntites->flush();

            /**
             * Inscription réussie : on réaffiche la page avec un formulaire vide
             * et le flag inscriptionReussie à true.
             * Le template Twig utilise ce flag pour masquer le formulaire
             * et afficher un message de succès à la place.
             *
             * On crée un NOUVEAU formulaire vide pour éviter la re-soumission
             * accidentelle des données si l'utilisateur recharge la page (F5).
             */
            return $this->render('pages/inscription/inscription.html.twig', [
                'inscriptionForm'    => $this->createForm(InscriptionFormType::class),
                'inscriptionReussie' => true,
            ]);
        }

        /**
         * Formulaire non soumis (GET) ou invalide (POST avec erreurs) :
         * on affiche la page avec le formulaire.
         * Si des erreurs de validation existent, Symfony les injecte
         * automatiquement dans $formulaire, et Twig les affichera.
         */
        return $this->render('pages/inscription/inscription.html.twig', [
            'inscriptionForm'    => $formulaire,
            'inscriptionReussie' => false,
        ]);
    }
}
