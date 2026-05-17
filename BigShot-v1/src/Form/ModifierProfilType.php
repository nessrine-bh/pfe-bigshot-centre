<?php

// src/Form/ModifierProfilType.php

/**
 * ============================================================
 *  FORMULAIRE — Modification du profil utilisateur
 * ============================================================
 *
 * Ce FormType contient TOUS les champs du profil modifiables
 * par l'utilisateur connecté :
 *   - Informations personnelles : civilité, prénom, nom,
 *     date de naissance, téléphone, ville
 *   - Informations professionnelles : niveau d'études,
 *     profession, entreprise
 *   - Photo de profil (upload fichier image)
 *
 * Il est utilisé dans ProfilUtilisateurControleur::modifier().
 * Il est directement lié à l'entité ProfilUtilisateur.
 *
 * DIFFÉRENCE AVEC ProfilUtilisateurFormType :
 * ProfilUtilisateurFormType est un SOUS-formulaire imbriqué
 * dans le formulaire d'inscription. Il dépend de l'entité Utilisateur.
 * ModifierProfilType est un formulaire AUTONOME, directement lié
 * à ProfilUtilisateur, utilisé uniquement sur la page de modification.
 ============================================================= */

namespace App\Form;

// ── Imports ───────────────────────────────────────────────────────────────────

use App\Entity\ProfilUtilisateur;                                   // L'entité que ce formulaire va remplir
use Symfony\Component\Form\AbstractType;                            // Classe de base de tout FormType Symfony
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;          // Champ <select> (liste déroulante)
use Symfony\Component\Form\Extension\Core\Type\DateType;            // Champ de date
use Symfony\Component\Form\Extension\Core\Type\FileType;            // Champ upload de fichier
use Symfony\Component\Form\Extension\Core\Type\TelType;             // Champ numéro de téléphone
use Symfony\Component\Form\Extension\Core\Type\TextType;            // Champ texte simple
use Symfony\Component\Form\FormBuilderInterface;                    // Interface du constructeur de formulaire
use Symfony\Component\OptionsResolver\OptionsResolver;              // Configure les options globales du formulaire
use Symfony\Component\Validator\Constraints\Image;                  // Contrainte : fichier doit être une image valide
use Symfony\Component\Validator\Constraints\NotBlank;               // Contrainte : champ ne doit pas être vide

// ── Déclaration de la classe ──────────────────────────────────────────────────

class ModifierProfilType extends AbstractType
{
    // =========================================================================
    //  MÉTHODE — Construction du formulaire
    // =========================================================================

    /**
     * buildForm() est appelée automatiquement par Symfony quand on fait
     * $this->createForm(ModifierProfilType::class, $profil) dans le contrôleur.
     *
     * $constructeur : objet qui permet d'ajouter des champs avec ->add()
     * $options      : options globales transmises au formulaire (non utilisées ici)
     */
    public function buildForm(FormBuilderInterface $constructeur, array $options): void
    {
        $constructeur

            // ==============================================================
            //  SECTION : Informations personnelles
            // ==============================================================

            // ── Champ : Civilité ──────────────────────────────────────────
            // ChoiceType génère un <select> avec les options définies dans 'choices'.
            // Format : 'Texte affiché dans le select' => 'valeur stockée en BDD'.
            // 'placeholder' ajoute une option vide en tête de liste.
            ->add('civilite', ChoiceType::class, [
                'label'   => 'Civilité',
                'empty_data'  => '',
                'required' => true,
                'choices' => [
                    'M.'    => 'Monsieur',
                    'Mme'   => 'Madame',
                    'Melle' => 'Mademoiselle',
                ],
                'placeholder' => 'Choisir...',
                'attr'        => ['class' => 'form-input-custom'],
                'constraints' => [
                    new NotBlank(message: 'Veuillez choisir une civilité.'),
                ],
            ])

            // ── Champ : Prénom ────────────────────────────────────────────
            // TextType génère un <input type="text">.
            // Symfony appelle automatiquement getPrenom() pour pré-remplir
            // et setPrenom() pour sauvegarder après soumission.
            ->add('prenom', TextType::class, [
                'label' => 'Prénom',
                'required' => true,
                'empty_data'  => '',
                'attr'  => [
                    'placeholder' => 'Votre prénom',
                    'class'       => 'form-input-custom',
                ],
                'constraints' => [
                    new NotBlank(message: 'Veuillez saisir votre prénom.'),
                ],
            ])

            // ── Champ : Nom ───────────────────────────────────────────────
            ->add('nom', TextType::class, [
                'label' => 'Nom',
                'required' => true,
                'empty_data'  => '',
                'attr'  => [
                    'placeholder' => 'Votre nom',
                    'class'       => 'form-input-custom',
                ],
                'constraints' => [
                    new NotBlank(message: 'Veuillez saisir votre nom.'),
                ],
            ])

            // ── Champ : Date de naissance ─────────────────────────────────
            // 'widget' => 'single_text' génère un <input type="date">
            // (le sélecteur de date natif du navigateur).
            // Sans cette option, Symfony génèrerait 3 listes déroulantes séparées.
            ->add('dateNaissance', DateType::class, [
                'label'    => 'Date de naissance',
                'required' => false,
                'widget'   => 'single_text',
                'attr'     => ['class' => 'form-input-custom'],
            ])

            // ── Champ : Téléphone ─────────────────────────────────────────
            // TelType génère un <input type="tel">, qui affiche un clavier
            // numérique sur les appareils mobiles.
            ->add('telephone', TelType::class, [
                'label'    => 'Téléphone',
                'required' => false,
                'attr'     => [
                    'placeholder' => '+216 XX XXX XXX',
                    'class'       => 'form-input-custom',
                ],
            ])

            // ── Champ : Ville ─────────────────────────────────────────────
            ->add('ville', TextType::class, [
                'label'    => 'Ville',
                'required' => false,
                'attr'     => [
                    'placeholder' => 'Ex: Tunis, Sfax, Sousse...',
                    'class'       => 'form-input-custom',
                ],
            ])

            // ==============================================================
            //  SECTION : Informations professionnelles
            // ==============================================================

            // ── Champ : Niveau d'études ───────────────────────────────────
            // Les clés du tableau sont les textes affichés dans le <select>,
            // les valeurs sont ce qui est stocké en base de données.
            ->add('niveauEtudes', ChoiceType::class, [
                'label'    => "Niveau d'études",
                'required' => false,
                'choices'  => [
                    'Sans diplôme'                               => 'sans_diplome',
                    'Primaire'                                   => 'primaire',
                    'Collège'                                    => 'college',
                    'Lycée'                                      => 'lycee',
                    'Bac'                                        => 'bac',
                    'Bac +2 (BTS, DUT, ...)'                    => 'bac2',
                    'Bac +3 (Licence)'                          => 'bac3',
                    "Bac +5 (Master, Diplôme d'ingénieur, ...)" => 'bac5',
                    'Master'                                     => 'master',
                    'Doctorat'                                   => 'doctorat',
                    'Autre'                                      => 'autre',
                ],
                'placeholder' => 'Choisir...',
                'attr'        => ['class' => 'form-input-custom'],
            ])

            // ── Champ : Profession ────────────────────────────────────────
            ->add('profession', TextType::class, [
                'label'    => 'Profession',
                'required' => false,
                'attr'     => [
                    'placeholder' => 'Ex: Responsable RH',
                    'class'       => 'form-input-custom',
                ],
            ])

            // ── Champ : Entreprise ────────────────────────────────────────
            ->add('entreprise', TextType::class, [
                'label'    => 'Entreprise / Organisation',
                'required' => false,
                'attr'     => [
                    'placeholder' => 'Votre entreprise',
                    'class'       => 'form-input-custom',
                ],
            ])

            // ==============================================================
            //  SECTION : Photo de profil (upload)
            // ==============================================================

            // ── Champ : Photo ─────────────────────────────────────────────
            // FileType génère un <input type="file">.
            //
            // 'mapped' => false : IMPORTANT — ce champ n'est PAS lié à une propriété
            //   de l'entité. ProfilUtilisateur stocke uniquement le NOM du fichier
            //   (une chaîne), pas le fichier lui-même.
            //   On gère l'upload manuellement dans le contrôleur.
            //
            // 'required' => false : l'utilisateur peut ne pas changer sa photo.
            //   Si le champ est vide, l'ancienne photo est conservée.
            //
            // On utilise la contrainte Image (plus précise que File) :
            //   elle vérifie que le fichier est bien une image valide,
            //   en plus de contrôler la taille et le type MIME.
            ->add('fichierPhoto', FileType::class, [
                'label'    => 'Photo de profil (JPG ou PNG — 2 Mo max)',
                'mapped'   => false,
                'required' => false,
                'attr'     => [
                    'accept' => 'image/jpeg,image/png',
                    'class'  => 'form-control',
                    'id'     => 'fichierPhoto',
                ],
                'constraints' => [
                    new Image(
                        maxSize: '2M',
                        mimeTypes: ['image/jpeg', 'image/png'],
                        mimeTypesMessage: 'Seuls les formats JPG et PNG sont acceptés.',
                        maxSizeMessage: 'La photo ne doit pas dépasser 2 Mo.',
                    ),
                ],
            ])
        ;
    }

    // =========================================================================
    //  MÉTHODE — Configuration des options du formulaire
    // =========================================================================

    /**
     * configureOptions() indique à Symfony quelle entité est liée à ce formulaire.
     * Grâce à 'data_class', Symfony sait qu'il doit appeler les setters de
     * ProfilUtilisateur (setPrenom(), setNom(), etc.) quand le formulaire est soumis.
     */
    public function configureOptions(OptionsResolver $options): void
    {
        $options->setDefaults([
            'data_class' => ProfilUtilisateur::class,
        ]);
    }
}
