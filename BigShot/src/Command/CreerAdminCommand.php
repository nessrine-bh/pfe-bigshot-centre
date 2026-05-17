<?php

// src/Command/CreerAdminCommand.php

/**
 * ============================================================
 *  COMMANDE CONSOLE SYMFONY — Création d'un administrateur
 * ============================================================
 *
 * Dans Symfony, on peut créer des commandes exécutables en
 * ligne de commande (terminal), comme :
 *   php bin/console app:creer-admin
 *
 * C'est utile pour des tâches d'administration qui ne passent
 * pas par l'interface web : initialiser des données, créer un
 * compte admin, purger des fichiers, etc.
 *
 * Ce fichier crée une telle commande pour ajouter un compte
 * administrateur directement en base de données.
 */

namespace App\Command;

// --- Entités Doctrine (les objets que l'on va sauvegarder en BDD) ---
use App\Entity\Utilisateur;        // Représente un utilisateur de l'application
use App\Entity\ProfilUtilisateur;  // Représente les infos complémentaires du profil
// --- Services Doctrine et Symfony ---
use Doctrine\ORM\EntityManagerInterface;                          // Permet d'interagir avec la BDD (persist, flush, repository)
use Symfony\Component\Console\Attribute\AsCommand;                // Attribut PHP qui déclare la commande (son nom et sa description)
use Symfony\Component\Console\Command\Command;                    // Classe de base dont toute commande hérite
use Symfony\Component\Console\Input\InputInterface;               // Représente les données entrées par l'utilisateur (options, arguments)
use Symfony\Component\Console\Input\InputOption;                  // Permet de définir des options facultatives (ex: --email=xxx)
use Symfony\Component\Console\Output\OutputInterface;             // Permet d'afficher des messages dans le terminal
use Symfony\Component\Console\Style\SymfonyStyle;                 // Fournit une mise en forme élégante pour les sorties console (tableaux, questions, succès, erreurs...)
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface; // Service qui hache (encode) les mots de passe de façon sécurisée

/**
 * L'attribut #[AsCommand] est une annotation PHP moderne (PHP 8+).
 * Il dit à Symfony : "cette classe est une commande console".
 *   - name        : le nom utilisé dans le terminal (php bin/console app:creer-admin)
 *   - description : texte affiché dans la liste des commandes (php bin/console list)
 */
#[AsCommand(
    name: 'app:creer-admin',
    description: 'Crée un compte administrateur',
)]
class CreerAdminCommand extends Command
{
    /**
     * Le constructeur reçoit les services nécessaires par injection de dépendances.
     *
     * L'injection de dépendances, c'est le fait que Symfony fournit
     * automatiquement les objets dont la classe a besoin, sans qu'on
     * ait à les instancier manuellement avec "new ...".
     *
     * Ici on a besoin de deux services :
     *   - $gestionnaireEntites : pour lire/écrire en base de données
     *   - $hacheurMotDePasse   : pour sécuriser le mot de passe avant stockage
     *
     * Le mot-clé "private" dans les paramètres est un raccourci PHP 8 :
     * il crée ET assigne automatiquement les propriétés de la classe.
     */
    public function __construct(
        private EntityManagerInterface $gestionnaireEntites,
        private UserPasswordHasherInterface $hacheurMotDePasse,
    ) {
        // On appelle le constructeur de la classe parente (Command),
        // ce qui est obligatoire pour que Symfony initialise correctement la commande.
        parent::__construct();
    }

    /**
     * configure() est appelée automatiquement par Symfony lors de l'enregistrement
     * de la commande. Elle sert à déclarer les options et arguments acceptés.
     *
     * Une "option" est facultative et se passe avec "--nom=valeur".
     * Ex: php bin/console app:creer-admin --email=admin@site.fr --mot-de-passe=secret
     *
     * Si ces options ne sont pas fournies, on les demandera interactivement
     * dans la méthode execute() ci-dessous.
     */
    protected function configure(): void
    {
        $this
            // Déclare l'option --email (facultative, accepte une valeur)
            ->addOption('email', null, InputOption::VALUE_OPTIONAL, 'Email de l\'administrateur')
            // Déclare l'option --mot-de-passe (facultative, accepte une valeur)
            ->addOption('mot-de-passe', null, InputOption::VALUE_OPTIONAL, 'Mot de passe');
    }

    /**
     * execute() est le cœur de la commande. C'est ici que la logique s'exécute
     * lorsque l'utilisateur lance la commande dans le terminal.
     *
     * @param InputInterface  $entree  Donne accès aux options/arguments passés
     * @param OutputInterface $sortie  Permet d'afficher des messages dans le terminal
     *
     * @return int  On retourne Command::SUCCESS ou Command::FAILURE pour indiquer
     *              si la commande s'est bien déroulée (utile pour les scripts bash).
     */
    protected function execute(InputInterface $entree, OutputInterface $sortie): int
    {
        // SymfonyStyle améliore l'affichage console : messages colorés,
        // tableaux, questions interactives, barres de progression, etc.
        $io = new SymfonyStyle($entree, $sortie);

        // On récupère l'email : soit depuis l'option --email, soit en le demandant
        // interactivement à l'utilisateur via $io->ask() (affiche une question dans le terminal).
        // L'opérateur "??" signifie "si la valeur de gauche est null, utilise celle de droite".
        $email = $entree->getOption('email') ?? $io->ask('Email de l\'administrateur');

        // Même logique pour le mot de passe, mais avec askHidden() qui masque
        // la saisie dans le terminal (comme un vrai champ de mot de passe).
        $motDePasse = $entree->getOption('mot-de-passe') ?? $io->askHidden('Mot de passe');

        // --- Vérification : l'email est-il déjà utilisé ? ---
        // getRepository() retourne le "dépôt" de l'entité Utilisateur,
        // c'est-à-dire l'objet qui sait comment chercher des utilisateurs en BDD.
        // findOneBy() cherche UN seul enregistrement correspondant aux critères donnés.
        $existant = $this->gestionnaireEntites->getRepository(Utilisateur::class)->findOneBy(['email' => $email]);

        if ($existant) {
            // $io->error() affiche un message d'erreur encadré en rouge dans le terminal.
            $io->error("Un utilisateur avec cet email existe déjà.");

            // On retourne FAILURE pour signaler l'échec (code de retour non-zéro).
            return Command::FAILURE;
        }

        // --- Création du profil utilisateur ---
        // Le profil sera vide pour l'instant : l'admin le complétera
        // lui-même lors de sa première connexion à l'interface web.
        $profil = new ProfilUtilisateur();
        $profil->setPrenom('');   // Prénom vide par défaut
        $profil->setNom('');      // Nom vide par défaut
        $profil->setCivilite(''); // Civilité vide par défaut

        // --- Création du compte administrateur ---
        $admin = new Utilisateur();
        $admin->setEmail($email);

        // Les rôles dans Symfony sont des tableaux de chaînes de caractères.
        // ROLE_ADMIN donne tous les droits administrateur dans l'application.
        // Note : ROLE_USER est implicitement accordé à tout utilisateur authentifié.
        $admin->setRoles(['ROLE_ADMIN']);

        // On ne stocke JAMAIS un mot de passe en clair en base de données.
        // hashPassword() applique un algorithme de hachage sécurisé (bcrypt, argon2…)
        // configuré dans security.yaml. Le résultat est une chaîne illisible.
        $admin->setPassword(
            $this->hacheurMotDePasse->hashPassword($admin, $motDePasse)
        );

        // On marque le compte comme vérifié (pas besoin de validation par email
        // pour un admin créé manuellement en console).
        $admin->setIsVerified(true);
        $admin->setIsActive(true); // Le compte est actif dès sa création
        
        // On lie le profil vide à cet utilisateur.
        $admin->setProfil($profil);

        // --- Persistance en base de données ---
        // persist() dit à Doctrine : "surveille cet objet, il faudra le sauvegarder".
        // C'est comme préparer une requête INSERT, mais sans l'exécuter encore.
        $this->gestionnaireEntites->persist($admin);

        // flush() envoie TOUTES les opérations en attente vers la base de données
        // en une seule transaction. C'est ici que l'INSERT SQL est réellement exécuté.
        $this->gestionnaireEntites->flush();

        // $io->success() affiche un message de succès encadré en vert dans le terminal.
        $io->success("Compte administrateur créé avec succès : $email");

        // On retourne SUCCESS pour signaler que tout s'est bien passé (code de retour 0).
        return Command::SUCCESS;
    }
}
