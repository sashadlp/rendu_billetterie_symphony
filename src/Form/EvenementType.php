<?php

namespace App\Form;

use App\Entity\Categorie;
use App\Entity\Evenement;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;

class EvenementType extends AbstractType
{
    //formulaire de création et de modification d'un événement
    
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('titre', TextType::class, ['label' => 'evenement.champ.titre'])
            ->add('categorie', EntityType::class, [
                'label' => 'evenement.champ.categorie',
                'class' => Categorie::class,
                'choice_label' => 'nom',
                'choice_translation_domain' => false,
                'placeholder' => 'evenement.choisir_categorie',
            ])
            ->add('description', TextareaType::class, ['label' => 'evenement.champ.description'])
            ->add('dateEvenement', DateTimeType::class, [
                'label' => 'evenement.champ.date',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
            ])
            ->add('lieu', TextType::class, ['label' => 'evenement.champ.lieu'])
            ->add('nbPlaces', IntegerType::class, ['label' => 'evenement.champ.places'])
            ->add('prix', NumberType::class, [
                'label' => 'evenement.champ.prix',
                'html5' => true,
                'scale' => 2,
            ])
            // Non associé à l'entité : le controller enregistre le fichier puis son nom
            ->add('affiche', FileType::class, [
                'label' => 'evenement.champ.affiche',
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new File(
                        maxSize: '1024k',
                        mimeTypes: ['image/jpeg', 'image/png'],
                    ),
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Evenement::class,
            'translation_domain' => 'admin',
        ]);
    }
}
