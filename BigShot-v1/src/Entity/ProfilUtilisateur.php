<?php

// src/Entity/ProfilUtilisateur.php

/**
 * ============================================================
 *  ENTITÉ DOCTRINE — ProfilUtilisateur
 * ============================================================
 *
 * Une "entité" en Symfony/Doctrine est une classe PHP ordinaire
 * dont chaque instance correspond à UNE LIGNE dans une table
 * de la base de données.
 *
 * Doctrine utilise les attributs PHP (#[ORM\...]) placés au-dessus
 * des propriétés pour savoir comment faire la correspondance entre
 * la classe PHP et la table SQL. C'est ce qu'on appelle le mapping
 * objet-relationnel (ORM = Object-Relational Mapping).
 *
 * Cette entité représente les informations complémentaires d'un
 * utilisateur (prénom, nom, photo, ville…). Elle est séparée de
 * l'entité Utilisateur pour garder les données d'authentification
 * (email, mot de passe) distinctes des données de profil.
 *
 * Relation avec Utilisateur :
 *   ProfilUtilisateur ←→ Utilisateur  (OneToOne, bidirectionnelle)
 *   Un profil appartient à un seul utilisateur, et vice-versa.
 */

namespace App\Entity;

use App\Repository\ProfilUtilisateurRepository; // Repository associé (classe pour requêter cette entité en BDD)
use Doctrine\DBAL\Types\Types;                  // Constantes pour les types SQL spéciaux (DATE, TEXT, etc.)
use Doctrine\ORM\Mapping as ORM;               // Namespace des attributs Doctrine (ORM\Column, ORM\Id, etc.)

/**
 * #[ORM\Entity] indique à Doctrine que cette classe est une entité
 * et lui précise quel Repository utiliser pour les requêtes personnalisées.
 *
 * Doctrine génèrera (ou vérifiera) une table SQL nommée "profil_utilisateur"
 * (nom déduit automatiquement du nom de la classe en snake_case).
 */
#[ORM\Entity(repositoryClass: ProfilUtilisateurRepository::class)]
class ProfilUtilisateur
{
    /**
     * Clé primaire de la table.
     *
     * #[ORM\Id]          → cette colonne est la clé primaire (PRIMARY KEY)
     * #[ORM\GeneratedValue] → la valeur est générée automatiquement par la BDD (AUTO_INCREMENT)
     * #[ORM\Column]      → cette propriété correspond à une colonne SQL
     *
     * Le type ?int signifie que la valeur peut être null (avant que l'entité
     * soit sauvegardée en BDD, l'ID n'existe pas encore).
     */
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /**
     * Prénom de l'utilisateur.
     * length: 255 → colonne VARCHAR(255) en SQL.
     * ?string      → peut être null en PHP (avant d'être renseigné).
     */
    #[ORM\Column(length: 255)]
    private ?string $prenom = null;

    /** Nom de famille. */
    #[ORM\Column(length: 255)]
    private ?string $nom = null;

    /**
     * Numéro de téléphone.
     * nullable: true → la colonne SQL accepte NULL (champ facultatif).
     */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $telephone = null;

    /**
     * Date de naissance.
     * Types::DATE_MUTABLE → colonne de type DATE en SQL (sans l'heure).
     * \DateTime est la classe PHP représentant une date/heure.
     * nullable: true → champ facultatif.
     */
    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTime $dateNaissance = null;

    /**
     * Civilité (ex : "M.", "Mme").
     * length: 30 → colonne VARCHAR(30), suffisant pour une civilité courte.
     * Non nullable : ce champ est obligatoire.
     */
    #[ORM\Column(length: 30)]
    private ?string $civilite = null;

    /** Niveau d'études (ex : "Bac+3", "Master"…). Champ facultatif. */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $niveauEtudes = null;

    /** Profession actuelle de l'utilisateur. Champ facultatif. */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $profession = null;

    /** Nom de l'entreprise de l'utilisateur. Champ facultatif. */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $entreprise = null;

    /** Ville de résidence. Champ facultatif. */
    #[ORM\Column(length: 150, nullable: true)]
    private ?string $ville = null;

    /**
     * Nom du fichier de la photo de profil (ex : "64f3a2b1.jpg").
     * On stocke uniquement le NOM du fichier, pas son chemin complet.
     * Le chemin complet est reconstruit dans les templates Twig :
     *   /uploads/photos/{{ profil.photoProfil }}
     */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $photoProfil = null;

    /**
     * Relation inverse de la relation OneToOne avec Utilisateur.
     *
     * Dans une relation bidirectionnelle Doctrine, il y a :
     *   - Le côté "propriétaire" (owning side) : celui qui a la clé étrangère
     *     en base de données. Ici c'est Utilisateur (il a la colonne profil_id).
     *   - Le côté "inverse" (inverse side) : celui qui "miroir" la relation
     *     sans avoir de colonne en BDD. C'est ce ProfilUtilisateur.
     *
     * mappedBy: 'profil' → indique que c'est la propriété $profil dans
     * l'entité Utilisateur qui "possède" vraiment cette relation.
     *
     * cascade: ['persist', 'remove'] :
     *   - 'persist' : si on sauvegarde le profil, l'utilisateur lié est aussi sauvegardé
     *   - 'remove'  : si on supprime le profil, l'utilisateur lié est aussi supprimé
     */
    #[ORM\OneToOne(mappedBy: 'profil', cascade: ['persist', 'remove'])]
    private ?Utilisateur $utilisateur = null;

    // =========================================================
    //  GETTERS ET SETTERS
    // =========================================================
    //
    // En PHP orienté objet, les propriétés privées ne sont pas
    // accessibles directement depuis l'extérieur de la classe.
    // Les getters (get...) permettent de les lire,
    // les setters (set...) permettent de les modifier.
    //
    // Doctrine (et Symfony en général) utilisent ces méthodes
    // pour lire et écrire les données de l'entité.
    //
    // Le type de retour "static" dans les setters permet le
    // chaînage de méthodes :
    //   $profil->setPrenom('Alice')->setNom('Dupont')->setVille('Paris');

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPrenom(): ?string
    {
        return $this->prenom;
    }

    public function setPrenom(string $prenom): static
    {
        $this->prenom = $prenom;
        return $this;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = $nom;
        return $this;
    }

    public function getTelephone(): ?string
    {
        return $this->telephone;
    }

    public function setTelephone(?string $telephone): static
    {
        $this->telephone = $telephone;
        return $this;
    }

    public function getDateNaissance(): ?\DateTime
    {
        return $this->dateNaissance;
    }

    public function setDateNaissance(?\DateTime $dateNaissance): static
    {
        $this->dateNaissance = $dateNaissance;
        return $this;
    }

    public function getCivilite(): ?string
    {
        return $this->civilite;
    }

    public function setCivilite(string $civilite): static
    {
        $this->civilite = $civilite;
        return $this;
    }

    public function getNiveauEtudes(): ?string
    {
        return $this->niveauEtudes;
    }

    public function setNiveauEtudes(?string $niveauEtudes): static
    {
        $this->niveauEtudes = $niveauEtudes;
        return $this;
    }

    public function getProfession(): ?string
    {
        return $this->profession;
    }

    public function setProfession(?string $profession): static
    {
        $this->profession = $profession;
        return $this;
    }

    public function getEntreprise(): ?string
    {
        return $this->entreprise;
    }

    public function setEntreprise(?string $entreprise): static
    {
        $this->entreprise = $entreprise;
        return $this;
    }

    public function getVille(): ?string
    {
        return $this->ville;
    }

    public function setVille(?string $ville): static
    {
        $this->ville = $ville;
        return $this;
    }

    public function getPhotoProfil(): ?string
    {
        return $this->photoProfil;
    }

    public function setPhotoProfil(?string $photoProfil): static
    {
        $this->photoProfil = $photoProfil;
        return $this;
    }

    public function getUtilisateur(): ?Utilisateur
    {
        return $this->utilisateur;
    }

    /**
     * Setter de la relation inverse OneToOne.
     *
     * Ce setter est plus complexe que les autres car Doctrine exige
     * que les deux côtés d'une relation bidirectionnelle soient
     * synchronisés manuellement en PHP (la BDD, elle, ne gère qu'une
     * seule clé étrangère — côté Utilisateur).
     *
     * Ce code suit le pattern recommandé par Doctrine :
     *
     * Cas 1 — on RETIRE le lien ($utilisateur = null) :
     *   Si le profil avait un utilisateur lié, on retire aussi la
     *   référence au profil côté utilisateur (setProfil(null)).
     *   Sinon on aurait une incohérence : le profil ne pointe plus
     *   vers l'utilisateur, mais l'utilisateur pointe encore vers le profil.
     *
     * Cas 2 — on DÉFINIT un lien ($utilisateur != null) :
     *   Si l'utilisateur ne pointe pas encore vers CE profil,
     *   on appelle setProfil($this) pour synchroniser le côté propriétaire.
     *   Cela garantit que les deux entités sont cohérentes en mémoire.
     */
    public function setUtilisateur(?Utilisateur $utilisateur): static
    {
        // Cas 1 : on supprime le lien → on retire aussi la référence côté utilisateur
        if ($utilisateur === null && $this->utilisateur !== null) {
            $this->utilisateur->setProfil(null);
        }

        // Cas 2 : on crée le lien → on synchronise le côté propriétaire (Utilisateur)
        if ($utilisateur !== null && $utilisateur->getProfil() !== $this) {
            $utilisateur->setProfil($this);
        }

        $this->utilisateur = $utilisateur;
        return $this;
    }
}
