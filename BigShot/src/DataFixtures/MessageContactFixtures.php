<?php

namespace App\DataFixtures;

use App\Entity\MessageContact;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class MessageContactFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $messages = [
            [
                'prenom'    => 'Ahmed',
                'nom'       => 'Ben Ali',
                'email'     => 'ahmed.benali@gmail.com',
                'telephone' => '+216 22 345 678',
                'entreprise'=> 'TechCorp Tunisia',
                'sujet'     => 'Demande d\'information sur les formations',
                'message'   => 'Bonjour, je souhaite obtenir plus d\'informations sur vos formations en développement web. Quels sont les prérequis et les modalités d\'inscription ?',
                'estLu'    => true,
                'createdAt' => new \DateTimeImmutable('-5 days'),
            ],
            [
                'prenom'    => 'Sonia',
                'nom'       => 'Trabelsi',
                'email'     => 'sonia.trabelsi@outlook.com',
                'telephone' => null,
                'entreprise'=> null,
                'sujet'     => 'Question sur les tarifs',
                'message'   => 'Bonsoir, pourriez-vous m\'envoyer une grille tarifaire pour vos formations ? Je suis particulièrement intéressée par la formation en gestion de projet.',
                'estLu'    => false,
                'createdAt' => new \DateTimeImmutable('-3 days'),
            ],
            [
                'prenom'    => 'Mohamed',
                'nom'       => 'Chaabane',
                'email'     => 'mohamed.chaabane@entreprise.tn',
                'telephone' => '+216 55 987 654',
                'entreprise'=> 'Groupe Chaabane & Associés',
                'sujet'     => 'Partenariat formation entreprise',
                'message'   => 'Bonjour, notre entreprise souhaite proposer des formations à ses employés. Proposez-vous des formations sur mesure pour les entreprises ? Nous avons une équipe de 30 personnes.',
                'estLu'    => false,
                'createdAt' => new \DateTimeImmutable('-2 days'),
            ],
            [
                'prenom'    => 'Leila',
                'nom'       => 'Mansouri',
                'email'     => 'leila.mansouri@yahoo.fr',
                'telephone' => '+216 98 123 456',
                'entreprise'=> null,
                'sujet'     => 'Demande de certificat',
                'message'   => 'Bonjour, j\'ai terminé la formation en comptabilité le mois dernier mais je n\'ai pas encore reçu mon certificat. Pourriez-vous me le faire parvenir ?',
                'estLu'    => true,
                'createdAt' => new \DateTimeImmutable('-1 day'),
            ],
            [
                'prenom'    => 'Karim',
                'nom'       => 'Bouaziz',
                'email'     => 'k.bouaziz@gmail.com',
                'telephone' => '+216 27 654 321',
                'entreprise'=> 'StartUp Sfax',
                'sujet'     => 'Réclamation concernant une formation',
                'message'   => 'Bonjour, je souhaite déposer une réclamation concernant la formation en marketing digital. Le contenu ne correspondait pas à ce qui était annoncé dans le programme.',
                'estLu'    => false,
                'createdAt' => new \DateTimeImmutable('-12 hours'),
            ],
            [
                'prenom'    => 'Fatma',
                'nom'       => 'Jelassi',
                'email'     => 'fatma.jelassi@hotmail.com',
                'telephone' => null,
                'entreprise'=> 'École Privée El Amel',
                'sujet'     => 'Collaboration pédagogique',
                'message'   => 'Bonjour, je suis directrice d\'un établissement scolaire privé. Nous cherchons à collaborer avec des centres de formation pour proposer des activités parascolaires à nos élèves.',
                'estLu'    => false,
                'createdAt' => new \DateTimeImmutable('-2 hours'),
            ],
        ];

        foreach ($messages as $donnees) {
            $message = new MessageContact();
            $message->setPrenom($donnees['prenom']);
            $message->setNom($donnees['nom']);
            $message->setEmail($donnees['email']);
            $message->setTelephone($donnees['telephone']);
            $message->setEntreprise($donnees['entreprise']);
            $message->setSujet($donnees['sujet']);
            $message->setMessage($donnees['message']);
            $message->setEstLu($donnees['estLu']);
            $message->setCreatedAt($donnees['createdAt']);

            $manager->persist($message);
        }

        $manager->flush();
    }
}