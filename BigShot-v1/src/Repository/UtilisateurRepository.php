<?php

// Ce fichier fait partie de l'espace de noms "App\Repository".
// Les repositories (dépôts) sont des classes qui servent à récupérer des données
// depuis la base de données pour une entité donnée.

namespace App\Repository;

// On importe l'entité Utilisateur que ce repository va gérer.
use App\Entity\Utilisateur;
// ServiceEntityRepository est la classe parente fournie par Doctrine (l'ORM de Symfony).
// Elle fournit déjà des méthodes de base comme find(), findAll(), findBy(), etc.
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
// ManagerRegistry permet d'accéder au gestionnaire d'entités de Doctrine.
use Doctrine\Persistence\ManagerRegistry;
// Exception levée quand on essaie d'utiliser un type d'utilisateur non supporté.
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
// Interface que doit implémenter tout utilisateur dont le mot de passe peut être haché.
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
// Interface à implémenter pour activer la mise à jour automatique du hachage du mot de passe.
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;

/**
 * Repository de l'entité Utilisateur.
 *
 * Cette classe hérite de ServiceEntityRepository, ce qui lui donne accès
 * automatiquement à des méthodes utiles pour interroger la base de données :
 *   - find($id)         → récupère un Utilisateur par son identifiant
 *   - findAll()         → récupère tous les Utilisateur
 *   - findBy([...])     → récupère plusieurs Utilisateur selon des critères
 *   - findOneBy([...])  → récupère un seul Utilisateur selon des critères
 *
 * Elle implémente aussi PasswordUpgraderInterface, ce qui permet à Symfony
 * de mettre à jour automatiquement le hachage du mot de passe d'un utilisateur
 * lors de sa connexion (si l'algorithme de hachage a changé).
 *
 * @extends ServiceEntityRepository<Utilisateur>
 */
class UtilisateurRepository extends ServiceEntityRepository implements PasswordUpgraderInterface
{
    /**
     * Constructeur du repository.
     *
     * Il appelle le constructeur parent en lui indiquant :
     *   - $registre : le gestionnaire de connexions Doctrine (injecté automatiquement par Symfony)
     *   - Utilisateur::class : l'entité que ce repository gère
     *
     * @param ManagerRegistry $registre Le registre de Doctrine (injecté par Symfony automatiquement)
     */
    public function __construct(ManagerRegistry $registre)
    {
        // On appelle le constructeur de ServiceEntityRepository avec l'entité concernée.
        parent::__construct($registre, Utilisateur::class);
    }

    /**
     * Met à jour (re-hache) automatiquement le mot de passe d'un utilisateur.
     *
     * ⚠️ IMPORTANT — Pourquoi ce nom n'est pas francisé ?
     * Cette méthode implémente l'interface PasswordUpgraderInterface de Symfony,
     * qui impose le nom exact "upgradePassword". Si on le renomme, PHP lève une
     * erreur fatale car la classe n'implémente plus correctement l'interface.
     * C'est une contrainte technique qu'on ne peut pas contourner.
     *
     * Cette méthode est appelée automatiquement par Symfony lors de la connexion
     * d'un utilisateur, si l'algorithme de hachage configuré a évolué depuis
     * la dernière connexion. Cela permet de renforcer la sécurité progressivement
     * sans forcer tous les utilisateurs à changer leur mot de passe.
     *
     * @param PasswordAuthenticatedUserInterface $utilisateur            L'utilisateur dont le mot de passe doit être mis à jour
     * @param string                             $nouveauMotDePasseHache Le nouveau mot de passe déjà haché par Symfony
     *
     * @throws UnsupportedUserException Si l'objet passé n'est pas une instance de Utilisateur
     */
    public function upgradePassword(PasswordAuthenticatedUserInterface $utilisateur, string $nouveauMotDePasseHache): void
    {
        // On vérifie que l'objet reçu est bien un Utilisateur de notre application.
        // Si ce n'est pas le cas, on lève une exception pour signaler l'erreur.
        if (!$utilisateur instanceof Utilisateur) {
            throw new UnsupportedUserException(
                sprintf('Les instances de "%s" ne sont pas prises en charge.', $utilisateur::class)
            );
        }

        // On met à jour le mot de passe haché dans l'objet Utilisateur.
        $utilisateur->setPassword($nouveauMotDePasseHache);

        // persist() indique à Doctrine de "surveiller" cet objet pour l'enregistrer.
        $this->getEntityManager()->persist($utilisateur);

        // flush() exécute réellement la requête SQL UPDATE en base de données.
        $this->getEntityManager()->flush();
    }

    // ---------------------------------------------------------------------
    // Tu peux ajouter ici tes propres méthodes de recherche personnalisées.
    //
    // Exemple : récupérer un utilisateur par son adresse e-mail :
    //
    //   public function trouverParEmail(string $email): ?Utilisateur
    //   {
    //       return $this->createQueryBuilder('u')
    //           ->andWhere('u.email = :email')
    //           ->setParameter('email', $email)
    //           ->getQuery()
    //           ->getOneOrNullResult();
    //   }
    // ---------------------------------------------------------------------
}
