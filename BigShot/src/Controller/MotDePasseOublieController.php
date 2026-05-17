<?php

// src/Controller/MotDePasseOublieController.php

namespace App\Controller;

use App\Entity\ResetPasswordToken;
use App\Repository\ResetPasswordTokenRepository;
use App\Repository\UtilisateurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class MotDePasseOublieController extends AbstractController
{
    // =========================================================
    //  ÉTAPE 1 — Formulaire saisie email
    // =========================================================

    #[Route('/mot-de-passe-oublie', name: 'app_mot_de_passe_oublie', methods: ['GET', 'POST'])]
    public function motDePasseOublie(
        Request                    $request,
        UtilisateurRepository      $utilisateurRepo,
        ResetPasswordTokenRepository $tokenRepo,
        EntityManagerInterface     $em,
        MailerInterface            $mailer
    ): Response {

        // Utilisateur déjà connecté → inutile
        if ($this->getUser()) {
            return $this->redirectToRoute('app_accueil');
        }

        $erreur = null;
        $succes = false;

        if ($request->isMethod('POST')) {

            $emailSaisi = trim((string) $request->request->get('email', ''));

            if (empty($emailSaisi) || !filter_var($emailSaisi, FILTER_VALIDATE_EMAIL)) {
                $erreur = 'Veuillez saisir une adresse email valide.';
            } else {

                $utilisateur = $utilisateurRepo->findOneBy(['email' => $emailSaisi]);

                /*
                 * SÉCURITÉ ANTI-ENUMÉRATION :
                 * On n'indique jamais si l'email existe ou non en base.
                 * On affiche TOUJOURS le même message de succès.
                 */
                if ($utilisateur !== null && $utilisateur->isActive()) {

                    // 1. Supprimer les anciens tokens de cet utilisateur
                    $tokenRepo->deleteForUser($utilisateur);

                    // 2. Générer un token cryptographiquement sûr (64 chars hex)
                    $tokenValeur = bin2hex(random_bytes(32));

                    // 3. Persister le token en BDD
                    $resetToken = new ResetPasswordToken();
                    $resetToken->setUtilisateur($utilisateur);
                    $resetToken->setToken($tokenValeur);
                    $em->persist($resetToken);
                    $em->flush();

                    // 4. Construire le lien absolu
                    $lien = $this->generateUrl(
                        'app_reinitialiser_mot_de_passe',
                        ['token' => $tokenValeur],
                        UrlGeneratorInterface::ABSOLUTE_URL
                    );

                    // 5. Préparer le prénom à afficher dans l'email
                    $prenom = $utilisateur->getProfil()?->getPrenom() ?? $utilisateur->getEmail();

                    // 6. Envoyer l'email via Mailpit (port 1025)
                    $email = (new Email())
                        ->from(new Address('noreply@bigshot-learning.tn', 'Big Shot Learning Center'))
                        ->to(new Address($utilisateur->getEmail()))
                        ->subject('Réinitialisation de votre mot de passe — Big Shot Learning Center')
                        ->html(
                            $this->renderView('emails/reset_password.html.twig', [
                                'lien'       => $lien,
                                'prenom'     => $prenom,
                                'expiration' => ResetPasswordToken::TOKEN_LIFETIME / 60,
                            ])
                        );

                    $mailer->send($email);
                }

                // Toujours afficher le succès (même si email inexistant)
                $succes = true;
            }
        }

        return $this->render('pages/mot_de_passe_oublie.html.twig', [
            'erreur' => $erreur,
            'succes' => $succes,
        ]);
    }

    // =========================================================
    //  ÉTAPE 2 — Formulaire nouveau mot de passe
    // =========================================================

    #[Route('/reinitialiser-mot-de-passe/{token}', name: 'app_reinitialiser_mot_de_passe', methods: ['GET', 'POST'])]
    public function reinitialiserMotDePasse(
        string                       $token,
        Request                      $request,
        ResetPasswordTokenRepository $tokenRepo,
        EntityManagerInterface       $em,
        UserPasswordHasherInterface  $passwordHasher
    ): Response {

        // Vérifier que le token existe et n'est pas expiré
        $resetToken = $tokenRepo->findValidToken($token);

        if ($resetToken === null) {
            $this->addFlash('error', 'Ce lien de réinitialisation est invalide ou a expiré. Veuillez recommencer.');
            return $this->redirectToRoute('app_mot_de_passe_oublie');
        }

        $erreurs = [];

        if ($request->isMethod('POST')) {

            $mdp       = (string) $request->request->get('password', '');
            $mdpConfirm = (string) $request->request->get('password_confirm', '');

            // Validation côté serveur
            if (strlen($mdp) < 8) {
                $erreurs[] = 'Le mot de passe doit contenir au moins 8 caractères.';
            }
            if (!preg_match('/[A-Z]/', $mdp)) {
                $erreurs[] = 'Le mot de passe doit contenir au moins une lettre majuscule.';
            }
            if (!preg_match('/[0-9]/', $mdp)) {
                $erreurs[] = 'Le mot de passe doit contenir au moins un chiffre.';
            }
            if ($mdp !== $mdpConfirm) {
                $erreurs[] = 'Les deux mots de passe ne correspondent pas.';
            }

            if (empty($erreurs)) {

                $utilisateur = $resetToken->getUtilisateur();

                // Hacher et sauvegarder le nouveau mot de passe
                $utilisateur->setPassword(
                    $passwordHasher->hashPassword($utilisateur, $mdp)
                );

                // Supprimer le token (usage unique !)
                $em->remove($resetToken);
                $em->flush();

                $this->addFlash(
                    'success',
                    'Votre mot de passe a été réinitialisé avec succès. Connectez-vous avec votre nouveau mot de passe.'
                );

                return $this->redirectToRoute('app_connexion');
            }
        }

        return $this->render('pages/reinitialiser_mot_de_passe.html.twig', [
            'token'   => $token,
            'erreurs' => $erreurs,
        ]);
    }
}