<?php

// src/Controller/ContactController.php

/**
 * ============================================================
 *  CONTRÔLEUR — Page de contact
 * ============================================================
 *
 * Contrôleur simple : il répond à l'URL /contact et retourne
 * une page HTML statique (pas de données envoyées à la vue).
 *
 * Si un formulaire de contact est ajouté plus tard, c'est ici
 * que la logique de traitement (envoi d'email, validation…)
 * sera implémentée.
 */

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController; // Classe de base des contrôleurs Symfony
use Symfony\Component\HttpFoundation\Response;                    // Représente la réponse HTTP
use Symfony\Component\HttpFoundation\Request;                     // Représente la requête HTTP
use Doctrine\ORM\EntityManagerInterface;                          // Interface pour interagir avec la base de données
use App\Entity\MessageContact;                                    // Entité représentant un message de contact
use App\Form\ContactType;                                         // Formulaire de contact
use Symfony\Component\Routing\Attribute\Route;                   // Attribut pour déclarer la route (URL)


/**
 * "final" indique que cette classe ne peut pas être étendue (héritée).
 * C'est une bonne pratique pour les contrôleurs simples sans logique
 * à surcharger.
 */
final class ContactController extends AbstractController
{
    /**
     * Répond à GET /contact et affiche la page de contact.
     * Le paramètre "name" de la route permet de générer le lien
     * dans Twig avec : {{ path('app_contact') }}
     */
    #[Route('/contact', name: 'app_contact', methods: ['GET', 'POST'])]
    public function index(Request $request, EntityManagerInterface $em): Response
    {
        $contact = new MessageContact();
        $contact->setCreatedAt(new \DateTimeImmutable()); // Enregistre la date de création du message
        $form    = $this->createForm(ContactType::class, $contact);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($contact);
            $em->flush();

            $this->addFlash('success', 'Votre message a bien été envoyé !');

            return $this->redirectToRoute('app_contact'); // PRG pattern
        }

        return $this->render('pages/contact/contact.html.twig', [
            'form' => $form,
        ]);
    }

    
}
