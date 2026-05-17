<?php
// src/Entity/Utilisateur.php
/**
 * ============================================================
 *  ENTITÉ DOCTRINE — Utilisateur
 * ============================================================
 *
 * Cette entité représente un compte utilisateur de l'application.
 * Elle joue un double rôle :
 *
 *  1. ENTITÉ DOCTRINE : chaque instance correspond à une ligne
 *     dans la table SQL "utilisateur" (email, mot de passe haché,
 *     rôles, statut de vérification…).
 *
 *  2. ENTITÉ DE SÉCURITÉ SYMFONY : elle implémente deux interfaces
 *     du composant Security qui permettent à Symfony de gérer
 *     l'authentification automatiquement.
 *
 * Relation avec ProfilUtilisateur :
 *   Utilisateur ←→ ProfilUtilisateur  (OneToOne, bidirectionnelle)
 *   Utilisateur est le côté "propriétaire" : c'est lui qui porte
 *   la clé étrangère profil_id en base de données.
 */
namespace App\Entity;
use App\Repository\UtilisateurRepository;                                    // Repository associé pour les requêtes personnalisées
use Doctrine\ORM\Mapping as ORM;                                             // Attributs de mapping Doctrine
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;              // Contrainte de validation : unicité en BDD
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface; // Interface pour les utilisateurs avec mot de passe
use Symfony\Component\Security\Core\User\UserInterface;                      // Interface de base pour tout utilisateur Symfony
/**
 * #[ORM\Entity] → cette classe est une entité Doctrine (table en BDD).
 *
 * #[ORM\UniqueConstraint] → crée une contrainte d'unicité SQL sur la colonne email.
 *   C'est une contrainte au niveau de la BDD (empêche deux lignes avec le même email).
 *   Le nom 'UNIQ_IDENTIFIER_EMAIL' est l'identifiant de cette contrainte en SQL.
 *
 * #[UniqueEntity] → contrainte de validation Symfony au niveau du formulaire.
 *   Avant même d'aller en BDD, Symfony vérifie que l'email n'existe pas déjà
 *   et affiche le message d'erreur si c'est le cas.
 *   Les deux niveaux (BDD + formulaire) sont complémentaires.
 */
#[ORM\Entity(repositoryClass: UtilisateurRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_EMAIL', fields: ['email'])]
#[UniqueEntity(fields: ['email'], message: 'Un compte existe déjà avec cette adresse email.')]
class Utilisateur implements UserInterface, PasswordAuthenticatedUserInterface
{
    /**
     * Clé primaire auto-incrémentée.
     * Null avant la première sauvegarde en BDD (avant flush()).
     */
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /**
     * Adresse email de l'utilisateur.
     * length: 180 → VARCHAR(180) en SQL (légèrement plus court que 255
     * car les emails doivent rester indexables efficacement).
     * C'est aussi l'identifiant de connexion (voir getUserIdentifier()).
     */
    #[ORM\Column(length: 180)]
    private ?string $email = null;

    /**
     * Liste des rôles de l'utilisateur.
     *
     * #[ORM\Column] sans type explicite → Doctrine utilise JSON par défaut
     * pour les tableaux PHP. En BDD, la colonne stocke quelque chose comme :
     *   ["ROLE_ADMIN"] ou ["ROLE_APPRENANT", "ROLE_USER"]
     *
     * @var list<string>  Annotation de type PHPDoc : tableau de chaînes indexé
     *                    séquentiellement (0, 1, 2…), pas un tableau associatif.
     */
    #[ORM\Column]
    private array $roles = [];

    /**
     * Mot de passe haché (jamais en clair).
     * Ce champ est annoté @var string pour rappeler qu'on ne stocke ici
     * que le résultat du hachage, jamais le mot de passe original.
     *
     * @var string The hashed password
     */
    #[ORM\Column]
    private ?string $password = null;

    /**
     * Relation OneToOne vers le profil de l'utilisateur.
     *
     * C'est le côté PROPRIÉTAIRE de la relation (owning side) :
     * c'est dans la table "utilisateur" qu'existe la colonne profil_id
     * (clé étrangère vers la table "profil_utilisateur").
     *
     * inversedBy: 'utilisateur' → indique que le côté inverse de cette
     * relation est la propriété $utilisateur dans ProfilUtilisateur.
     *
     * cascade: ['persist', 'remove'] :
     *   - 'persist' : sauvegarder l'utilisateur sauvegarde aussi son profil
     *   - 'remove'  : supprimer l'utilisateur supprime aussi son profil
     */
    #[ORM\OneToOne(inversedBy: 'utilisateur', targetEntity: ProfilUtilisateur::class, cascade: ['persist', 'remove'])]
    private ?ProfilUtilisateur $profil = null;

    /**
     * Indique si l'utilisateur a confirmé son adresse email.
     * Vaut true par défaut : le compte est créé et vérifié.
     */
    #[ORM\Column]
    private bool $isVerified = false;

    /**
     * Indique si l'utilisateur est actif.
     * Vaut true par défaut : le compte est créé et actif.
     */
    #[ORM\Column]
    private bool $isActive = true;

    // =========================================================
    //  GETTERS ET SETTERS STANDARDS
    // =========================================================

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;
        return $this;
    }

    // =========================================================
    //  MÉTHODES DE L'INTERFACE UserInterface
    // =========================================================
    //
    // Ces méthodes sont imposées par l'interface UserInterface de Symfony.
    // Le composant Security les appelle pour authentifier l'utilisateur,
    // vérifier ses droits, et gérer sa session.

    /**
     * Retourne l'identifiant unique de l'utilisateur utilisé pour la connexion.
     * Symfony appelle cette méthode pour savoir "qui" est connecté.
     * Ici on utilise l'email comme identifiant (configuré dans security.yaml).
     *
     * @see UserInterface
     */
    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    /**
     * Retourne la liste des rôles de l'utilisateur.
     *
     * La ligne $roles[] = 'ROLE_USER' garantit que tout utilisateur
     * authentifié possède AU MOINS ROLE_USER, même si aucun rôle
     * n'a été explicitement assigné.
     *
     * array_unique() supprime les doublons si ROLE_USER était
     * déjà présent dans le tableau stocké en BDD.
     *
     * @see UserInterface
     */
    public function getRoles(): array
    {
        $roles = $this->roles;
        $roles[] = 'ROLE_USER'; // Rôle de base garanti pour tous les utilisateurs connectés

        return array_unique($roles);
    }

    /**
     * @param list<string> $roles
     */
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;
        return $this;
    }

    // =========================================================
    //  MÉTHODES DE L'INTERFACE PasswordAuthenticatedUserInterface
    // =========================================================

    /**
     * Retourne le mot de passe haché stocké en BDD.
     * Symfony compare ce hash avec le mot de passe saisi lors de la connexion.
     *
     * @see PasswordAuthenticatedUserInterface
     */
    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;
        return $this;
    }

    // =========================================================
    //  SÉRIALISATION POUR LA SESSION
    // =========================================================

    /**
     * Contrôle ce qui est stocké en session PHP pour cet utilisateur.
     *
     * Par défaut, Symfony sérialise toute l'entité en session (cookie/fichier).
     * Stocker le mot de passe haché en clair dans la session serait un risque
     * si la session était compromise.
     *
     * Cette méthode remplace le hash complet par son empreinte CRC32C
     * (une valeur courte et non réversible). Ainsi :
     *   - La session ne contient pas le vrai hash du mot de passe
     *   - Symfony peut toujours détecter si le mot de passe a changé
     *     (et invalider la session en conséquence)
     *
     * hash('crc32c', ...) est disponible depuis Symfony 7.3.
     * La clé "\0".self::class."\0password" est le nom interne de la
     * propriété privée sérialisée par PHP (format natif PHP pour les
     * propriétés privées).
     */
    public function __serialize(): array
    {
        $donnees = (array) $this;
        $donnees["\0".self::class."\0password"] = hash('crc32c', $this->password);

        return $donnees;
    }

    // =========================================================
    //  RELATION AVEC PROFILUTILISATEUR
    // =========================================================

    public function getProfil(): ?ProfilUtilisateur
    {
        return $this->profil;
    }

    public function setProfil(?ProfilUtilisateur $profil): static
    {
        $this->profil = $profil;
        return $this;
    }

    // =========================================================
    //  VÉRIFICATION EMAIL
    // =========================================================

    public function isVerified(): bool
    {
        return $this->isVerified;
    }

    public function setIsVerified(bool $isVerified): static
    {
        $this->isVerified = $isVerified;
        return $this;
    }

    // =========================================================
    //  STATUT ACTIF
    // =========================================================
    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): static
    {
        $this->isActive = $isActive;
        return $this;
    }
}
