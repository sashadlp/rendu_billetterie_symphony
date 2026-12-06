<?php

namespace App\Form;

use App\Entity\Reservation;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Positive;

class ReservationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        //formulaire de reservation du nombre de places pour un evenement
        $builder
            ->add('nbPlaces', IntegerType::class, [
                'label' => 'evenement.champ.nb_places',
                'attr' => [
                    'min' => 1,
                ],
                'constraints' => [
                    new NotBlank(message: 'reservation.nb_places.vide'),
                    new Positive(message: 'reservation.nb_places.positif'),
                ],
            ])
            ->add('reserver', SubmitType::class, [
                'label' => 'evenement.action.reserver',
                'attr' => ['class' => 'btn btn-primary'],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Reservation::class,
        ]);
    }
}