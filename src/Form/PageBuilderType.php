<?php

declare(strict_types=1);

namespace NRamos\CelebrimborBundle\Form;

use NRamos\CelebrimborBundle\Enum\PageBuilderFormat;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Form field mounting the `<my-page-builder>` editor wired to the
 * `celebrimbor--page-builder` Stimulus controller.
 *
 * The model value is the document as an array; the field transforms it to/from
 * the JSON string the web component reads (`value`) and writes back through its
 * synced hidden `<textarea name="...">` on submit.
 *
 * Options:
 * - `format`         {@see PageBuilderFormat} or string — defaults to portable
 * - `preview_url`    URL embedded in the editor preview pane (nullable)
 * - `editor_element` custom element tag name (default `my-page-builder`)
 */
final class PageBuilderType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $format = $this->resolveFormat($options['format']);

        $builder->addViewTransformer(new CallbackTransformer(
            function (mixed $value) use ($format): string {
                if (!is_array($value) || $value === []) {
                    return '';
                }

                $payload = $format === PageBuilderFormat::Portable ? array_values($value) : $value;

                return json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
            },
            function (mixed $value): ?array {
                if (!is_string($value) || $value === '') {
                    return null;
                }

                $decoded = json_decode($value, true);

                return is_array($decoded) ? $decoded : null;
            },
        ));
    }

    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $view->vars['format'] = $this->resolveFormat($options['format'])->value;
        $view->vars['preview_url'] = $options['preview_url'];
        $view->vars['editor_element'] = $options['editor_element'];
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'format' => PageBuilderFormat::Portable,
            'preview_url' => null,
            'editor_element' => 'my-page-builder',
            'compound' => false,
        ]);

        $resolver->setAllowedTypes('format', [PageBuilderFormat::class, 'string']);
        $resolver->setAllowedTypes('preview_url', ['null', 'string']);
        $resolver->setAllowedTypes('editor_element', 'string');
    }

    public function getBlockPrefix(): string
    {
        return 'celebrimbor_page_builder';
    }

    private function resolveFormat(PageBuilderFormat|string $format): PageBuilderFormat
    {
        return $format instanceof PageBuilderFormat ? $format : PageBuilderFormat::from($format);
    }
}
