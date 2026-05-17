<?php

// Ce fichier fait partie de l'espace de noms "App\Repository".
// Les repositories (dépôts) sont des classes qui servent à récupérer des données
// depuis la base de données pour une entité donnée.

namespace App\Repository;

// On importe l'entité ProfilUtilisateur que ce repository va gérer.
use App\Entity\ProfilUtilisateur;
// ServiceEntityRepository est la classe parente fournie par Doctrine (l'ORM de Symfony).
// Elle fournit déjà des méthodes de base comme find(), findAll(), findBy(), etc.
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
// ManagerRegistry permet d'accéder au gestionnaire d'entités de Doctrine.
use Doctrine\Persistence\ManagerRegistry;

/**
 * Repository de l'entité ProfilUtilisateur.
 *
 * Cette classe hérite de ServiceEntityRepository, ce qui lui donne accès
 * automatiquement à des méthodes utiles pour interroger la base de données :
 *   - find($id)         → récupère un ProfilUtilisateur par son identifiant
 *   - findAll()         → récupère tous les ProfilUtilisateur
 *   - findBy([...])     → récupère plusieurs ProfilUtilisateur selon des critères
 *   - findOneBy([...])  → récupère un seul ProfilUtilisateur selon des critères
 *
 * Tu peux aussi ajouter ici tes propres méthodes de requêtes personnalisées.
 *
 * @extends ServiceEntityRepository<ProfilUtilisateur>
 */
class ProfilUtilisateurRepository extends ServiceEntityRepository
{
    /**
     * Constructeur du repository.
     *
     * Il appelle le constructeur parent en lui indiquant :
     *   - $registre : le gestionnaire de connexions Doctrine (injecté automatiquement par Symfony)
     *   - ProfilUtilisateur::class : l'entité que ce repository gère
     *
     * @param ManagerRegistry $registre Le registre de Doctrine (injecté par Symfony automatiquement)
     */
    public function __construct(ManagerRegistry $registre)
    {
        // On appelle le constructeur de ServiceEntityRepository avec l'entité concernée.
        parent::__construct($registre, ProfilUtilisateur::class);
    }

    // ---------------------------------------------------------------------
    // Tu peux ajouter ici tes propres méthodes de recherche personnalisées.
    //
    // Exemple : récupérer tous les profils d'un utilisateur donné :
    //
    //   public function trouverParUtilisateur(int $idUtilisateur): array
    //   {
    //       return $this->createQueryBuilder('p')
    //           ->andWhere('p.utilisateur = :id')
    //           ->setParameter('id', $idUtilisateur)
    //           ->orderBy('p.id', 'ASC')
    //           ->getQuery()
    //           ->getResult();
    //   }
    // ---------------------------------------------------------------------
}
