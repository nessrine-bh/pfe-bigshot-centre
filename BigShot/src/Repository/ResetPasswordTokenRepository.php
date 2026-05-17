<?php

// src/Repository/ResetPasswordTokenRepository.php

namespace App\Repository;

use App\Entity\ResetPasswordToken;
use App\Entity\Utilisateur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ResetPasswordTokenRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ResetPasswordToken::class);
    }

    /**
     * Trouve un token valide (non expiré) par sa valeur.
     */
    public function findValidToken(string $token): ?ResetPasswordToken
    {
        return $this->createQueryBuilder('t')
            ->where('t.token = :token')
            ->andWhere('t.expiresAt > :now')
            ->setParameter('token', $token)
            ->setParameter('now', new \DateTimeImmutable())
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Supprime tous les tokens (expirés ou non) d'un utilisateur.
     * Utile avant d'en créer un nouveau.
     */
    public function deleteByUtilisateur(Utilisateur $utilisateur): void
    {
        $this->createQueryBuilder('t')
            ->delete()
            ->where('t.utilisateur = :user')
            ->setParameter('user', $utilisateur)
            ->getQuery()
            ->execute();
    }

    /**
     * Nettoie les tokens expirés de toute la table (à appeler via un cron).
     */
    public function purgeExpired(): int
    {
        return $this->createQueryBuilder('t')
            ->delete()
            ->where('t.expiresAt < :now')
            ->setParameter('now', new \DateTimeImmutable())
            ->getQuery()
            ->execute();
    }
}