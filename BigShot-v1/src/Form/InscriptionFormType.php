<?php

// src/Form/InscriptionFormType.php

/**
 * ============================================================
 *  FORMULAIRE SYMFONY — Inscription d'un nouvel utilisateur
 * ============================================================
 *
 * Dans Symfony, on ne crée pas les formulaires HTML à la main.
 * On les décrit dans des classes PHP appelées "FormType".
 * Symfony génère ensuite le HTML, gère la soumission, et
 * valide les données automatiquement.
 *
 * Ce FormType décrit le formulaire d'inscription complet :
 *   - Email et mot de passe (données de connexion)
 *   - Informations du profil (via ProfilUtilisateurFormType imbriqué)
 *   - Case à cocher pour les conditions générales
 *
 * Il est lié à l'entité Utilisateur : quand le formulaire est
 * soumis et valide, Symfony remplit automatiquement les propriétés
 * de l'objet Utilisateur avec les valeurs saisies.
 */

namespace App\Form;

use App\Entity\Utilisateur;          // Entité liée à ce formulaire (data_class)
use App\Entity\ProfilUtilisateur;    // Entité liée au sous-formulaire imbriqué
use Symfony\Component\Form\AbstractType; // Classe de base de tout FormType Symfony
// --- Types de champs Symfony ---
// Chaque type correspond à un champ HTML différent avec son comportement propre.
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;  // <input type="checkbox">
use Symfony\Component\Form\Extension\Core\Type\PasswordType;  // <input type="password"> (valeur masquée)
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;  // Deux champs identiques à confirmer (ex : mot de passe + confirmation)
use Symfony\Component\Form\FormBuilderInterface;       // Interface du "constructeur" de formulaire
use Symfony\Component\OptionsResolver\OptionsResolver; // Permet de configurer les options par défaut du formulaire
// --- Contraintes de validation ---
// Les contraintes vérifient les données soumises et génèrent des messages d'erreur.
use Symfony\Component\Validator\Constraints\IsTrue;   // La valeur doit être vraie (pour les cases à cocher obligatoires)
use Symfony\Component\Validator\Constraints\Length;   // Longueur min/max d'une chaîne
use Symfony\Component\Validator\Constraints\NotBlank; // Le champ ne doit pas être vide
use Symfony\Component\Validator\Constraints\Email;    // La valeur doit être un email valide

class InscriptionFormType extends AbstractType
{
    /**
     * buildForm() est la méthode principale d'un FormType.
     * Elle est appelée automatiquement par Symfony quand on crée le formulaire
     * dans un contrôleur avec : $this->createForm(InscriptionFormType::class, $utilisateur)
     *
     * @param FormBuilderInterface $builder  Le constructeur de formulaire : on lui "ajoute"
     *                                       des champs avec ->add(). C'est le pattern Builder.
     * @param array                $options  Options passées au formulaire (rarement utilisées ici).
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder

            // ==============================================================
            //  CHAMP : Email
            // ==============================================================
            /**
             * ->add('email', null, [...])
             *
             * Premier argument  : nom de la propriété dans l'entité Utilisateur.
             *                     Symfony cherchera $utilisateur->getEmail() / setEmail().
             * Deuxième argument : type du champ. "null" = Symfony détecte automatiquement
             *                     le type selon le type PHP de la propriété (string → TextType).
             * Troisième argument : tableau d'options du champ.
             *
             * 'label'  : texte affiché au-dessus du champ dans le HTML.
             * 'attr'   : attributs HTML ajoutés à la balise <input>.
             *            'placeholder' = texte grisé affiché quand le champ est vide.
             *            'class'       = classes CSS Tailwind/custom appliquées au champ.
             * 'constraints' : règles de validation appliquées à ce champ.
             *   - NotBlank : erreur si le champ est vide à la soumission.
             *   - Email    : erreur si la valeur n'est pas une adresse email valide.
             */
            ->add('email', null, [
                'label' => 'Adresse email',
                'attr'  => [
                    'placeholder' => 'votre@email.tn',
                    'class'       => 'form-input-custom',
                ],
                'constraints' => [
                    new NotBlank(message: 'Veuillez saisir votre email.'),
                    new Email(message: 'Veuillez saisir un email valide.'),
                ],
            ])

            // ==============================================================
            //  CHAMP : Mot de passe (double saisie)
            // ==============================================================
            /**
             * RepeatedType génère DEUX champs identiques que l'utilisateur
             * doit remplir pareil (ex : "Mot de passe" + "Confirmer le mot de passe").
             * Si les deux valeurs diffèrent, Symfony affiche invalid_message.
             *
             * 'mapped' => false : ce champ n'est PAS lié à une propriété de l'entité.
             *   Pourquoi ? Parce qu'on ne stocke jamais le mot de passe en clair.
             *   On récupère la valeur manuellement dans le contrôleur, on la hache,
             *   puis on appelle $utilisateur->setPassword($motDePasseHaché).
             *
             * 'type' => PasswordType::class : les deux sous-champs seront de type
             *   <input type="password"> (caractères masqués).
             *
             * 'first_options' / 'second_options' : options propres à chaque sous-champ.
             *
             * 'autocomplete' => 'new-password' : indique au navigateur de ne pas
             *   proposer d'autocomplétion pour ce champ (sécurité).
             *
             * Contraintes Length :
             *   min: 8          → minimum 8 caractères
             *   max: 4096       → maximum 4096 (limite technique des hacheurs bcrypt/argon)
             *   {{ limit }}     → Symfony remplace ce placeholder par la valeur min/max
             *                     dans le message d'erreur.
             */
            ->add('plainPassword', RepeatedType::class, [
                'mapped'         => false,
                'type'           => PasswordType::class,
                'first_options'  => [
                    'label' => 'Mot de passe',
                    'attr'  => [
                        'placeholder'  => 'Minimum 8 caractères',
                        'class'        => 'form-input-custom',
                        'autocomplete' => 'new-password',
                    ],
                ],
                'second_options' => [
                    'label' => 'Confirmer le mot de passe',
                    'attr'  => [
                        'placeholder' => 'Répétez votre mot de passe',
                        'class'       => 'form-input-custom',
                    ],
                ],
                'invalid_message' => 'Les mots de passe ne correspondent pas.',
                'constraints'     => [
                    new NotBlank(message: 'Veuillez saisir un mot de passe.'),
                    new Length(
                        min: 8,
                        minMessage: 'Votre mot de passe doit contenir au moins {{ limit }} caractères.',
                        max: 4096,
                    ),
                ],
            ])

            // ==============================================================
            //  SOUS-FORMULAIRE : Profil utilisateur
            // ==============================================================
            /**
             * On imbrique ici un autre FormType : ProfilUtilisateurFormType.
             * Symfony traite cette imbrication transparentement :
             *   - Il liera automatiquement ce sous-formulaire à la propriété $profil
             *     de l'entité Utilisateur (via getProfil() / setProfil()).
             *   - Toutes les contraintes de validation du sous-formulaire
             *     seront également vérifiées lors de la soumission.
             *
             * 'label' => false : on n'affiche pas de label pour ce groupe de champs
             *   (le template Twig gère lui-même les titres de sections).
             */
            ->add('profil', ProfilUtilisateurFormType::class, [
                'label' => false,
            ])

            // ==============================================================
            //  CHAMP : Acceptation des conditions générales
            // ==============================================================
            /**
             * CheckboxType génère une case à cocher <input type="checkbox">.
             *
             * 'mapped' => false : cette case n'est PAS liée à une propriété de
             *   l'entité Utilisateur (il n'y a pas de champ "conditions" en BDD).
             *   C'est uniquement une validation côté formulaire.
             *
             * Contrainte IsTrue : la valeur doit être true (case cochée).
             *   Si l'utilisateur soumet le formulaire sans cocher, une erreur s'affiche.
             */
            ->add('conditions', CheckboxType::class, [
                'mapped'      => false,
                'label'       => "J'accepte les conditions générales d'utilisation *",
                'constraints' => [
                    new IsTrue(message: 'Vous devez accepter les conditions générales.'),
                ],
            ])
        ;
    }

    /**
     * configureOptions() est appelée par Symfony pour configurer les options
     * globales du formulaire.
     *
     * 'data_class' => Utilisateur::class : dit à Symfony que ce formulaire
     * est lié à l'entité Utilisateur.
     * Quand on fait $this->createForm(InscriptionFormType::class, $utilisateur),
     * Symfony sait que les champs doivent être mappés sur les propriétés de $utilisateur.
     */
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Utilisateur::class,
        ]);
    }
}
