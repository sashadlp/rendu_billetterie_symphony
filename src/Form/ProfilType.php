<?php

namespace App\Form;

use App\Entity\Utilisateur;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\NotBlank;

class ProfilType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // formulaire pour modifier le profil de l'utilisateur connecté (uniquement nom prenom et mail)
        $builder
            ->add('nom', TextType::class, [
                'label' => 'compte.profil.champ.nom',
                'constraints' => [
                    new NotBlank(message: 'profil.nom.vide'),
                ],
            ])
            ->add('prenom', TextType::class, [
                'label' => 'compte.profil.champ.prenom',
                'constraints' => [
                    new NotBlank(message: 'profil.prenom.vide'),
                ],
            ])
            ->add('email', EmailType::class, [
                'label' => 'compte.profil.champ.email',
                'constraints' => [
                    new NotBlank(message: 'profil.email.vide'),
                    new Email(message: 'profil.email.invalide'),
                ],
            ])
            ->add('enregistrer', SubmitType::class, [
                'label' => 'compte.profil.action.enregistrer',
                'attr' => ['class' => 'btn btn-primary'],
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