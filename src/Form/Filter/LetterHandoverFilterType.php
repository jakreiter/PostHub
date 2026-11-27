<?php

namespace App\Form\Filter;

use SortDirection;
use App\Entity\Organization;
use App\Entity\LetterStatus;
use App\Repository\OrganizationRepository;
use App\Repository\LetterStatusRepository;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;

class LetterHandoverFilterType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('organization', EntityType::class, [
                'class' => Organization::class,
                'query_builder' => function (OrganizationRepository $er) {
                    return $er->createQueryBuilder('o')
                        ->orderBy('o.name', SortDirection::Ascending)
                        ->setMaxResults(5);
                },
                'choice_label' => function (Organization $organization) {
                    return $organization->getName() . ' ' . ($organization->getScan() ? '📷' : '🔒');
                },
                'multiple' => false,
                'expanded' => false,
                'required' => true,
                'placeholder' => '',
                'attr' => array(
                    'class' => 'organization-ajax-filter-select'
                )
            ])
            ->add('statuses', EntityType::class, [
                'class' => LetterStatus::class,
                'label' => 'Statuses',
                'query_builder' => function (LetterStatusRepository $er) {
                    return $er->createQueryBuilder('o')
                        ->orderBy('o.name', SortDirection::Ascending);
                },
                'choice_label' => function (LetterStatus $letterStatus) {
                    return $letterStatus->getName();
                },
                'multiple' => true,
                'expanded' => true,
                'required' => false,
                'placeholder' => '',
                'attr' => array(
                    'class' => ''
                )
            ])
            ->addEventListener(
                FormEvents::PRE_SUBMIT,
                function (FormEvent $event) {
                    $form = $event->getForm();

                    $data = $event->getData();
                    $submittedOrganizationId = $data['organization'];
                    if ($submittedOrganizationId) {
                        $form->add('organization', EntityType::class, [
                            'class' => Organization::class,
                            'query_builder' => function (OrganizationRepository $er) use ($submittedOrganizationId) {
                                return $er->createQueryBuilder('o')
                                    ->andWhere('o.id = :submittedOrganizationId')
                                    ->setParameter('submittedOrganizationId', $submittedOrganizationId);
                            },
                            'choice_label' => function (Organization $organization) {
                                return $organization->getName() . ' ' . ($organization->getScan() ? '📷' : '🔒');
                            },
                            'multiple' => false,
                            'expanded' => false,
                            'required' => false,
                            'placeholder' => '',
                            'attr' => array(
                                'class' => 'organization-ajax-filter-select'
                            )
                        ]);
                    }

                }
            );

        if ($_ENV['USE_BARCODES']) {
            $builder->add('barcodes', TextareaType::class, [
                'required' => false,
                'attr' => [
                    'rows' => 3
                ]
            ]);
        }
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
