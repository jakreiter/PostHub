<?php

namespace App\Form\Filter;

use SortDirection;
use App\Entity\LetterStatus;
use App\Repository\LetterStatusRepository;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class LetterUserFilterType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, ['required' => false])
            ->add('status', EntityType::class, [
                'class' => LetterStatus::class,
                'query_builder' => function (LetterStatusRepository $er) {
                    return $er->createQueryBuilder('o')
                        ->orderBy('o.name', SortDirection::Ascending);
                },
                'choice_label' => function (LetterStatus $letterStatus) {
                    return $letterStatus->getName();
                },
                'multiple' => false,
                'expanded' => false,
                'required' => false,
                'placeholder' => '',
                'attr' => array(),
                'choice_translation_domain' => true
            ]);
        if ($_ENV['USE_BARCODES']) {
            $builder->add('barcodeNumber', TextType::class, ['required' => false]);
        };
    }

    public function getBlockPrefix(): string
    {
        return 'fi';
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => null,
        ]);
    }
}
