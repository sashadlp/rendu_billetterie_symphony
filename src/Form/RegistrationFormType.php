<?php

namespace App\Form;

use App\Entity\Utilisateur;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
//formulaire d'inscription d'un nouvel utilisateur (nom, prenom, mail et mot de passe)
class RegistrationFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', TextType::class, [
                'label' => 'compte.profil.champ.nom',
                'constraints' => [
                    new NotBlank(
                        message: 'profil.nom.vide',
                    ),
                ],
            ])
            ->add('prenom', TextType::class, [
                'label' => 'compte.profil.champ.prenom',
                'constraints' => [
                    new NotBlank(
                        message: 'profil.prenom.vide',
                    ),
                ],
            ])
            ->add('email', EmailType::class, [
                'label' => 'compte.profil.champ.email',
                'constraints' => [
                    new NotBlank(message: 'profil.email.vide'),
                    new Email(message: 'profil.email.invalide'),
                ],
            ])
            ->add('plainPassword', PasswordType::class, [
                'label' => 'inscription.mot_de_passe',
                'mapped' => false,
                'attr' => ['autocomplete' => 'new-password'],
                'constraints' => [
                    new NotBlank(
                        message: 'inscription.mot_de_passe.vide',
                    ),
                    new Length(
                        min: 6,
                        minMessage: 'inscription.mot_de_passe.trop_court',
                        max: 4096,
                    ),
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Utilisateur::class,
        ]);
    }
}