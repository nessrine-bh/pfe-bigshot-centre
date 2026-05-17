<?php

namespace App\Form;

use App\Entity\MessageContact;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class ContactType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('prenom', TextType::class, [
                'label'       => false,
                'constraints' => [new Assert\NotBlank(message: 'Le prénom est obligatoire.')],
            ])
            ->add('nom', TextType::class, [
                'label'       => false,
                'constraints' => [new Assert\NotBlank(message: 'Le nom est obligatoire.')],
            ])
            ->add('email', EmailType::class, [
                'label'       => false,
                'constraints' => [
                    new Assert\NotBlank(message: "L'email est obligatoire."),
                    new Assert\Email(message: "L'email n'est pas valide."),
                ],
            ])
            ->add('telephone', TelType::class, [
                'label'    => false,
                'required' => false,
            ])
            ->add('entreprise', TextType::class, [
                'label'    => false,
                'required' => false,
            ])
            ->add('sujet', ChoiceType::class, [
                'label'       => false,
                'placeholder' => 'Choisir un sujet',
                'choices'     => [
                    'Renseignement sur une formation' => 'Renseignement sur une formation',
                    'Demande de devis entreprise'     => 'Demande de devis entreprise',
                    'Inscription individuelle'        => 'Inscription individuelle',
                    'Financement FONAPRAM / FORCO'    => 'Financement FONAPRAM / FORCO',
                    'Partenariat'                     => 'Partenariat',
                    'Autre'                           => 'Autre',
                ],
                'constraints' => [new Assert\NotBlank(message: 'Veuillez choisir un sujet.')],
            ])
            ->add('message', TextareaType::class, [
                'label'       => false,
                'constraints' => [
                    new Assert\NotBlank(message: 'Le message est obligatoire.'),
                    new Assert\Length(min: 10, minMessage: 'Le message doit contenir au moins 10 caractères.'),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => MessageContact::class,
        ]);
    }
}