<?php

// src/Form/ProfilUtilisateurFormType.php

/**
 * ============================================================
 *  FORMULAIRE SYMFONY — Profil d'un utilisateur
 * ============================================================
 *
 * Ce FormType décrit le sous-formulaire des informations de profil.
 * Il est imbriqué dans InscriptionFormType via ->add('profil', ProfilUtilisateurFormType::class).
 *
 * Il est lié à l'entité ProfilUtilisateur : quand le formulaire est
 * soumis et valide, Symfony remplit automatiquement les propriétés
 * de l'objet ProfilUtilisateur avec les valeurs saisies.
 */

namespace App\Form;

// L'entité liée à ce formulaire.
use App\Entity\ProfilUtilisateur;
// Classe de base que tout FormType doit étendre.
use Symfony\Component\Form\AbstractType;
// --- Types de champs Symfony ---
use Symfony\Component\Form\Extension\Core\Type\TextType;    // <input type="text">
use Symfony\Component\Form\Extension\Core\Type\TelType;     // <input type="tel"> (numéro de téléphone)
use Symfony\Component\Form\Extension\Core\Type\DateType;    // Champ de date (plusieurs rendus possibles)
use Symfony\Component\Form\Extension\Core\Type\FileType;    // <input type="file"> (upload de fichier)
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;  // <select> ou boutons radio/checkbox
// Interface du "constructeur" de formulaire (pattern Builder).
use Symfony\Component\Form\FormBuilderInterface;
// Permet de configurer les options globales du formulaire (ex: data_class).
use Symfony\Component\OptionsResolver\OptionsResolver;
// --- Contraintes de validation ---
use Symfony\Component\Validator\Constraints\Image;    // Vérifie qu'un fichier uploadé est bien une image valide
use Symfony\Component\Validator\Constraints\NotBlank; // Le champ ne doit pas être vide

/**
 * FormType du profil utilisateur.
 *
 * Contient tous les champs liés aux informations personnelles :
 * prénom, nom, téléphone, date de naissance, civilité, photo, etc.
 */
class ProfilUtilisateurFormType extends AbstractType
{
    /**
     * buildForm() est la méthode principale du FormType.
     * On y déclare tous les champs du formulaire avec ->add().
     *
     * @param FormBuilderInterface $constructeur Le constructeur de formulaire fourni par Symfony
     * @param array                $options      Options transmises au formulaire (non utilisées ici)
     */
    public function buildForm(FormBuilderInterface $constructeur, array $options): void
    {
        $constructeur

            // ==============================================================
            //  CHAMP : Prénom
            // ==============================================================
            // TextType génère un <input type="text">.
            // 'constraints' => [new NotBlank(...)] rend le champ obligatoire côté serveur.
            ->add('prenom', TextType::class, [
                'label' => 'Prénom',
                'required' => true,
                'attr'  => [
                    'placeholder' => 'Votre prénom',
                    'class'       => 'form-input-custom',
                ],
                'constraints' => [
                    new NotBlank(message: 'Veuillez saisir votre prénom.'),
                ],
            ])

            // ==============================================================
            //  CHAMP : Nom
            // ==============================================================
            ->add('nom', TextType::class, [
                'label' => 'Nom',
                'required' => true,
                'attr'  => [
                    'placeholder' => 'Votre nom',
                    'class'       => 'form-input-custom',
                ],
                'constraints' => [
                    new NotBlank(message: 'Veuillez saisir votre nom.'),
                ],
            ])

            // ==============================================================
            //  CHAMP : Téléphone
            // ==============================================================
            // TelType génère un <input type="tel">, adapté aux claviers mobiles.
            // 'required' => false : le champ est facultatif (pas d'étoile, pas de contrainte NotBlank).
            ->add('telephone', TelType::class, [
                'label'    => 'Téléphone',
                'required' => false,
                'attr'     => [
                    'placeholder' => '+216 XX XXX XXX',
                    'class'       => 'form-input-custom',
                ],
            ])

            // ==============================================================
            //  CHAMP : Date de naissance
            // ==============================================================
            // DateType avec 'widget' => 'single_text' génère un <input type="date">
            // (le sélecteur de date natif du navigateur).
            // Sans 'single_text', Symfony génèrerait 3 listes déroulantes (jour/mois/année).
            ->add('dateNaissance', DateType::class, [
                'label'    => 'Date de naissance',
                'required' => false,
                'widget'   => 'single_text',
                'attr'     => [
                    'class' => 'form-input-custom',
                ],
            ])

            // ==============================================================
            //  CHAMP : Civilité
            // ==============================================================
            // ChoiceType génère un <select> avec les options définies dans 'choices'.
            // Format : 'Texte affiché' => 'valeur envoyée au serveur'.
            // 'placeholder' => 'Choisir...' ajoute une option vide en tête de liste.
            ->add('civilite', ChoiceType::class, [
                'label'    => 'Civilité',
                'required' => true,
                'choices'  => [
                    'M.'    => 'Monsieur',
                    'Mme'   => 'Madame',
                    'Melle' => 'Mademoiselle',
                ],
                'placeholder' => 'Choisir...',
                'attr'        => [
                    'class' => 'form-input-custom',
                ],
                'constraints' => [
                    new NotBlank(message: 'Veuillez choisir une civilité.'),
                ],
            ])

            // ==============================================================
            //  CHAMP : Photo de profil (upload)
            // ==============================================================
            // FileType génère un <input type="file">.
            //
            // 'mapped' => false : ce champ n'est PAS lié directement à une propriété
            //   de l'entité. On gère manuellement l'upload dans le contrôleur
            //   (déplacement du fichier, sauvegarde du chemin en BDD, etc.).
            //
            // Contrainte Image :
            //   maxSize: '2M'                → fichier limité à 2 mégaoctets
            //   mimeTypes: [...]             → seuls JPG et PNG sont acceptés
            //   mimeTypesMessage / maxSizeMessage → messages d'erreur personnalisés
            ->add('photoProfil', FileType::class, [
                'label'    => 'Photo de profil',
                'required' => false,
                'mapped'   => false,
                'attr'     => [
                    'accept' => 'image/jpeg,image/png',
                    'class'  => 'form-control',
                    'id'     => 'photoProfil',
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

            // ==============================================================
            //  CHAMP : Niveau d'études
            // ==============================================================
            // Liste déroulante avec les niveaux d'études courants.
            // 'required' => false : champ facultatif.
            ->add('niveauEtudes', ChoiceType::class, [
                'label'    => "Niveau d'études",
                'required' => false,
                'choices'  => [
                    'Sans diplôme'                              => 'sans_diplome',
                    'Primaire'                                  => 'primaire',
                    'Collège'                                   => 'college',
                    'Lycée'                                     => 'lycee',
                    'Bac'                                       => 'bac',
                    'Bac +2 (BTS, DUT, ...)'                   => 'bac2',
                    'Bac +3 (Licence)'                         => 'bac3',
                    "Bac +5 (Master, Diplôme d'ingénieur, ...)" => 'bac5',
                    'Master'                                    => 'master',
                    'Doctorat'                                  => 'doctorat',
                    'Autre'                                     => 'autre',
                ],
                'placeholder' => 'Choisir...',
                'attr'        => [
                    'class' => 'form-input-custom',
                ],
            ])

            // ==============================================================
            //  CHAMP : Profession
            // ==============================================================
            ->add('profession', TextType::class, [
                'label'    => 'Profession',
                'required' => false,
                'attr'     => [
                    'placeholder' => 'Ex: Responsable RH',
                    'class'       => 'form-input-custom',
                ],
            ])

            // ==============================================================
            //  CHAMP : Entreprise / Organisation
            // ==============================================================
            ->add('entreprise', TextType::class, [
                'label'    => 'Entreprise / Organisation',
                'required' => false,
                'attr'     => [
                    'placeholder' => 'Votre entreprise',
                    'class'       => 'form-input-custom',
                ],
            ])

            // ==============================================================
            //  CHAMP : Ville
            // ==============================================================
            ->add('ville', TextType::class, [
                'label'    => 'Ville',
                'required' => false,
                'attr'     => [
                    'placeholder' => 'Ex: Tunis, Sfax, Sousse...',
                    'class'       => 'form-input-custom',
                ],
            ])
        ;
    }

    /**
     * configureOptions() configure les options globales du formulaire.
     *
     * 'data_class' => ProfilUtilisateur::class : indique à Symfony que ce formulaire
     * est lié à l'entité ProfilUtilisateur. Les champs seront mappés automatiquement
     * sur les propriétés de cette entité.
     */
    public function configureOptions(OptionsResolver $resolveur): void
    {
        $resolveur->setDefaults([
            'data_class' => ProfilUtilisateur::class,
        ]);
    }
}
