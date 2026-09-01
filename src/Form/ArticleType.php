<?php

namespace App\Form;

use App\Entity\Article;
use App\Entity\Fournisseur;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;

class ArticleType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('photoFile', FileType::class, [
                'label' => 'Photo de l\'article',
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new File(
                        maxSize: '2M',
                        mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
                        mimeTypesMessage: 'Merci de choisir une image valide (JPG, PNG, WEBP).',
                    ),
                ],
            ])
            ->add('reference', TextType::class, [
                'label' => 'Référence',
                'attr' => ['placeholder' => 'Ex: SW-2960-24P'],
            ])
            ->add('designation', TextType::class, [
                'label' => 'Désignation',
                'attr' => ['placeholder' => 'Ex: Switch Cisco 24 ports'],
            ])
            ->add('categorie', ChoiceType::class, [
                'label' => 'Catégorie',
                'choices' => array_flip(Article::CATEGORIES),
            ])
            ->add('fournisseur', EntityType::class, [
                'label' => 'Fournisseur',
                'class' => Fournisseur::class,
                'choice_label' => 'nom',
                'required' => false,
                'placeholder' => 'Aucun fournisseur assigné',
            ])
            ->add('prixAchat', MoneyType::class, [
                'label' => 'Prix d\'achat (DT)',
                'currency' => false,
                'scale' => 3,
            ])
            ->add('prixVente', MoneyType::class, [
                'label' => 'Prix de vente (DT)',
                'currency' => false,
                'scale' => 3,
            ])
            ->add('quantiteStock', IntegerType::class, [
                'label' => 'Quantité en stock',
                'attr' => ['min' => 0],
            ])
            ->add('seuilAlerte', IntegerType::class, [
                'label' => 'Seuil d\'alerte',
                'attr' => ['min' => 0],
                'help' => 'Une alerte s\'affichera quand le stock descend à ce niveau ou en dessous.',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Article::class,
        ]);
    }
}