<?php

namespace App\Form;

use App\Entity\Membre;
use App\Entity\TypeAbonnement;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class MembreType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', TextType::class, [
                'label' => 'Nom complet',
            ])
            ->add('email', EmailType::class, [
                'label' => 'Email',
            ])
            ->add('typeAbonnement', EntityType::class, [
                'class' => TypeAbonnement::class,
                'choice_label' => 'libelle',
                'label' => "Type d'abonnement",
                'placeholder' => 'Choisir un type',
            ])
            ->add('duree', ChoiceType::class, [
                'label' => "Durée de l'abonnement",
                'choices' => Membre::DUREES,
            ])
            ->add('dateInscription', DateType::class, [
                'label' => "Date d'inscription",
                'widget' => 'single_text',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Membre::class,
        ]);
    }
}