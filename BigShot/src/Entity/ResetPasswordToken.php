<?php

// src/Entity/ResetPasswordToken.php

namespace App\Entity;

use App\Repository\ResetPasswordTokenRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ResetPasswordTokenRepository::class)]
#[ORM\Table(name: 'reset_password_token')]
class ResetPasswordToken
{
    /**
     * Durée de validité du token : 1 heure (3600 secondes).
     */
    public const TOKEN_LIFETIME = 3600;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /**
     * Relation vers l'utilisateur.
     * onDelete CASCADE : si l'utilisateur est supprimé, ses tokens le sont aussi.
     */
    #[ORM\ManyToOne(targetEntity: Utilisateur::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Utilisateur $utilisateur = null;

    /**
     * Token hexadécimal de 64 caractères — généré par bin2hex(random_bytes(32)).
     */
    #[ORM\Column(length: 64, unique: true)]
    private ?string $token = null;

    /**
     * Date d'expiration : now() + 3600 secondes à la création.
     */
    #[ORM\Column]
    private ?\DateTimeImmutable $expiresAt = null;

    /**
     * Date de création (pour audit).
     */
    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->expiresAt = new \DateTimeImmutable('+' . self::TOKEN_LIFETIME . ' seconds');
    }

    // ── Getters & Setters ────────────────────────────────────

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUtilisateur(): ?Utilisateur
    {
        return $this->utilisateur;
    }

    public function setUtilisateur(?Utilisateur $utilisateur): static
    {
        $this->utilisateur = $utilisateur;
        return $this;
    }

    public function getToken(): ?string
    {
        return $this->token;
    }

    public function setToken(string $token): static
    {
        $this->token = $token;
        return $this;
    }

    public function getExpiresAt(): ?\DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function setExpiresAt(\DateTimeImmutable $expiresAt): static
    {
        $this->expiresAt = $expiresAt;
        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    // ── Méthodes utilitaires ─────────────────────────────────

    /**
     * Retourne true si le token n'est pas encore expiré.
     */
    public function isValid(): bool
    {
        return $this->expiresAt > new \DateTimeImmutable();
    }
}