<?php

namespace App\DataFixtures;

use App\Entity\Formateur;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class FormateursFixtures extends Fixture
{
    private const FORMATEURS = [
        ['Amine',    'Bouazizi',  'amine.bouazizi@example.com',  '+216 22 111 222', 'Développement Web'           ],
        ['Sarra',    'Khelifa',   'sarra.khelifa@example.com',   '+216 55 333 444', 'Data Science & IA'         ],
        ['Mohamed',  'Trabelsi',  'med.trabelsi@example.com',    '+216 98 555 666', 'Cybersécurité'              ],
        ['Fatma',    'Ben Ali',   'fatma.benali@example.com',    '+216 71 777 888', 'UX/UI Design'                ],
        ['Karim',    'Hamdi',     'karim.hamdi@example.com',     '+216 20 999 000', 'Cloud & DevOps'             ],
        ['Asma',     'Rekik',     'asma.rekik@example.com',      null,              'Marketing Digital'         ],         
        ['Yassine',  'Gharbi',    'yassine.gharbi@example.com',  '+216 23 121 314', 'Développement Mobile'       ],
        ['Nour',     'Mansouri',  'nour.mansouri@example.com',   '+216 55 151 617', 'Gestion de Projet Agile'     ],
        ['Riadh',    'Chabbi',    'riadh.chabbi@example.com',    '+216 98 181 920', 'Réseaux & Télécoms'       ],
        ['Emna',     'Zouari',    'emna.zouari@example.com',     '+216 20 212 223', 'Intelligence Artificielle'   ],
    ];

    public function load(ObjectManager $manager): void
    {
        foreach (self::FORMATEURS as $i => [$prenom, $nom, $email, $tel, $spec]) {
            $f = new Formateur();
            $f->setPrenom($prenom)
              ->setNom($nom)
              ->setEmail($email)
              ->setTelephone($tel)
              ->setSpecialite($spec)
              ->setBiographie("Formateur expert en {$spec} avec plus de " . rand(2, 15) . " années d'expérience dans le domaine.");

            $manager->persist($f);
        }

        $manager->flush();
    }
}