<?php

namespace App\DataFixtures;

use App\Entity\ProfilUtilisateur;
use App\Entity\Utilisateur;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UtilisateursFixtures extends Fixture
{
    public function __construct(
        private UserPasswordHasherInterface $hasher
    ) {}

    public function load(ObjectManager $manager): void
    {
        $utilisateurs = [
            // ── 3 vérifiés et actifs ──────────────────────────────────
            [
                'email'      => 'ahmed.benali@gmail.com',
                'isVerified' => true,
                'isActive'   => true,
                'roles'      => ['ROLE_APPRENANT'],
                'profil'     => [
                    'civilite'      => 'M.',
                    'prenom'        => 'Ahmed',
                    'nom'           => 'Ben Ali',
                    'telephone'     => '+216 22 345 678',
                    'dateNaissance' => new \DateTime('1995-03-14'),
                    'niveauEtudes'  => 'Bac+3',
                    'profession'    => 'Développeur web',
                    'entreprise'    => 'TechCorp Tunisia',
                    'ville'         => 'Tunis',
                ],
            ],
            [
                'email'      => 'sonia.trabelsi@outlook.com',
                'isVerified' => true,
                'isActive'   => true,
                'roles'      => ['ROLE_APPRENANT'],
                'profil'     => [
                    'civilite'      => 'Mme',
                    'prenom'        => 'Sonia',
                    'nom'           => 'Trabelsi',
                    'telephone'     => '+216 55 987 654',
                    'dateNaissance' => new \DateTime('1992-07-22'),
                    'niveauEtudes'  => 'Bac+5',
                    'profession'    => 'Chef de projet',
                    'entreprise'    => null,
                    'ville'         => 'Sfax',
                ],
            ],
            [
                'email'      => 'mohamed.chaabane@entreprise.tn',
                'isVerified' => true,
                'isActive'   => true,
                'roles'      => ['ROLE_APPRENANT'],
                'profil'     => [
                    'civilite'      => 'M.',
                    'prenom'        => 'Mohamed',
                    'nom'           => 'Chaabane',
                    'telephone'     => '+216 98 123 456',
                    'dateNaissance' => new \DateTime('1988-11-05'),
                    'niveauEtudes'  => 'Bac+2',
                    'profession'    => 'Responsable RH',
                    'entreprise'    => 'Groupe Chaabane & Associés',
                    'ville'         => 'Sousse',
                ],
            ],
            // ── 1 non vérifié et inactif ──────────────────────────────
            [
                'email'      => 'leila.mansouri@yahoo.fr',
                'isVerified' => false,
                'isActive'   => false,
                'roles'      => ['ROLE_APPRENANT'],
                'profil'     => [
                    'civilite'      => 'Mme',
                    'prenom'        => 'Leila',
                    'nom'           => 'Mansouri',
                    'telephone'     => null,
                    'dateNaissance' => new \DateTime('2000-01-30'),
                    'niveauEtudes'  => 'Bac',
                    'profession'    => null,
                    'entreprise'    => null,
                    'ville'         => 'Bizerte',
                ],
            ],
            // ── 1 vérifié mais inactif ────────────────────────────────
            [
                'email'      => 'karim.bouaziz@gmail.com',
                'isVerified' => true,
                'isActive'   => false,
                'roles'      => ['ROLE_APPRENANT'],
                'profil'     => [
                    'civilite'      => 'M.',
                    'prenom'        => 'Karim',
                    'nom'           => 'Bouaziz',
                    'telephone'     => '+216 27 654 321',
                    'dateNaissance' => new \DateTime('1997-09-18'),
                    'niveauEtudes'  => 'Bac+4',
                    'profession'    => 'Comptable',
                    'entreprise'    => 'StartUp Sfax',
                    'ville'         => 'Sfax',
                ],
            ],
        ];

        foreach ($utilisateurs as $donnees) {
            $utilisateur = new Utilisateur();
            $utilisateur->setEmail($donnees['email']);
            $utilisateur->setRoles($donnees['roles']);
            $utilisateur->setIsVerified($donnees['isVerified']);
            $utilisateur->setIsActive($donnees['isActive']);

            $motDePasse = $this->hasher->hashPassword($utilisateur, 'Password123!');
            $utilisateur->setPassword($motDePasse);

            $profil = new ProfilUtilisateur();
            $profil->setCivilite($donnees['profil']['civilite']);
            $profil->setPrenom($donnees['profil']['prenom']);
            $profil->setNom($donnees['profil']['nom']);
            $profil->setTelephone($donnees['profil']['telephone']);
            $profil->setDateNaissance($donnees['profil']['dateNaissance']);
            $profil->setNiveauEtudes($donnees['profil']['niveauEtudes']);
            $profil->setProfession($donnees['profil']['profession']);
            $profil->setEntreprise($donnees['profil']['entreprise']);
            $profil->setVille($donnees['profil']['ville']);

            $utilisateur->setProfil($profil);

            $manager->persist($utilisateur);
        }

        $manager->flush();
    }
}