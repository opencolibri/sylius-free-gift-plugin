<?php

declare(strict_types=1);

namespace OpenColibri\SyliusFreeGiftPlugin\Form\Type;

use Sylius\Bundle\AdminBundle\Form\Type\ProductVariantAutocompleteType;
use Sylius\Bundle\ResourceBundle\Form\DataTransformer\ResourceToIdentifierTransformer;
use Sylius\Component\Core\Model\ProductVariantInterface;
use Sylius\Resource\Doctrine\Persistence\RepositoryInterface;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\ReversedTransformer;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Range;

/**
 * The configuration of the free gift action: the variant offered, stored by code, and its quantity.
 *
 * @extends AbstractType<array{variant?: string, quantity?: int}>
 */
final class FreeGiftConfigurationType extends AbstractType
{
    /** @param RepositoryInterface<ProductVariantInterface> $productVariantRepository */
    public function __construct(private readonly RepositoryInterface $productVariantRepository)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('variant', ProductVariantAutocompleteType::class, [
                'label' => 'opencolibri_sylius_free_gift.form.free_gift_configuration.variant',
                'help' => 'opencolibri_sylius_free_gift.form.free_gift_configuration.variant_help',
                'constraints' => [new NotBlank(groups: ['sylius'])],
            ])
            ->add('quantity', IntegerType::class, [
                'label' => 'opencolibri_sylius_free_gift.form.free_gift_configuration.quantity',
                'empty_data' => '1',
                'constraints' => [
                    new NotBlank(groups: ['sylius']),
                    new Range(min: 1, max: 100, groups: ['sylius']),
                ],
            ])
        ;

        $builder->get('variant')->addModelTransformer(
            new ReversedTransformer(new ResourceToIdentifierTransformer($this->productVariantRepository, 'code')),
        );
    }

    public function getBlockPrefix(): string
    {
        return 'opencolibri_sylius_free_gift_configuration';
    }
}
