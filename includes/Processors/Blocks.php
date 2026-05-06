<?php
/**
 * Router Service Definition
 *
 * PHP Version 8.2
 *
 * @package placeholder_plugin
 * @author  Plugin Author <author@example.com>
 * @license GPL-2.0+ <http://www.gnu.org/licenses/gpl-2.0.txt>
 * @link    https://example.com
 * @since   1.0.0
 */

namespace Placeholder\Plugin\Processors;

use Placeholder\Plugin\Bmd\WPFramework\Abstracts;
use Placeholder\Plugin\Bmd\WPFramework\Helpers;

/**
 * Service class for router actions
 *
 * @subpackage Processors
 */
class Blocks extends Abstracts\Module
{
	/**
	 * Process block content for timber/twig inline templates.
	 *
	 * @param string               $block_content : html output of the block.
	 * @param array<string, mixed> $block : parsed block.
	 *
	 * @return string
	 */
	public function processTimberContent( string $block_content, array $block ): string
	{
		$supported_blocks = [
			'core/paragraph',
			'core/heading',
		];

		if ( ! in_array( $block['blockName'], $supported_blocks ) ) {
			return $block_content;
		}

		if ( ! str_contains( $block_content, '{{' ) ) {
			return $block_content;
		}
		
		return apply_filters( "{$this->package}_compile_string", $block_content, $block );
	}

	/**
	 * Process the core/cover block for dynamic cover image functionality.
	 *
	 * @param string               $block_content : html output of the block.
	 * @param array<string, mixed> $block : parsed block.
	 *
	 * @return string
	 */
	public function processDynamicCoverImage( string $block_content, array $block ): string
	{
		if ( 
			empty( $block['attrs']['dynamicCoverImage']['enabled'] ?? null )
			|| empty( $block['attrs']['dynamicCoverImage']['source'] ?? null )
		) {
			return $block_content;
		}

		$src = $block['attrs']['dynamicCoverImage']['source'] ?? '';
		$key = $block['attrs']['dynamicCoverImage']['key'] ?? '';

		$img = match ( $src ) {
			'featured' => get_post_thumbnail_id( get_the_ID() ),
			'postmeta' => $this->getMetaImageField( $key ),
			'filter'   => apply_filters( $key, null ),
			default    => null,
		};
		
		if ( ! empty( $img ) ) {
			$processor = new \WP_HTML_Tag_Processor( $block_content );
			
			if ( true === $processor->next_tag( [
				'tag_name' => 'img', 
				'class_name' => 'wp-block-cover__image-background'
				] ) 
			) {

				if ( is_numeric( $img ) ) {

					$img_p = new \WP_HTML_Tag_Processor( 
						wp_get_attachment_image( $img, 'full' )
					);

					if ( $img_p->next_tag( ['tag_name' => 'img'] ) ) {
						$attributes = [
							'src' => $img_p->get_attribute( 'src' ),
							'srcset' => $img_p->get_attribute( 'srcset' ),
							'width' => $img_p->get_attribute( 'width' ),
							'height' => $img_p->get_attribute( 'height' ),
						];
						$processor->set_attribute( 'src', esc_url( $attributes['src'] ) );
						$processor->set_attribute( 'srcset', esc_attr( $attributes['srcset'] ) );
						$processor->set_attribute( 'width', esc_attr( $attributes['width'] ) );
						$processor->set_attribute( 'height', esc_attr( $attributes['height'] ) );
						$block_content = $processor->get_updated_html();
					}
					
				}
			}
		}
		return $block_content;
	}

	/**
	 * Add frontend focus/hover color variables to the core/button wrapper.
	 *
	 * @param string               $block_content : html output of the block.
	 * @param array<string, mixed> $block : parsed block.
	 *
	 * @return string
	 */
	public function processButtonFocusColors( string $block_content, array $block ): string
	{
		$focus_color            = $block['attrs']['placeholderFocusColor'] ?? '';
		$focus_background_color = $block['attrs']['placeholderFocusBackgroundColor'] ?? '';

		if ( empty( $focus_color ) && empty( $focus_background_color ) ) {
			return $block_content;
		}

		$processor = new \WP_HTML_Tag_Processor( $block_content );

		if ( ! $processor->next_tag( [ 'class_name' => 'wp-block-button' ] ) ) {
			return $block_content;
		}

		$classes = array_filter(
			array_unique(
				array_merge(
					array_filter(
						preg_split( '/\s+/', (string) $processor->get_attribute( 'class' ) ) ?: [],
						static fn ( string $class_name ): bool => 'has-focus-colors' !== $class_name
					),
					[
						! empty( $focus_color ) ? 'has-focus-color' : '',
						! empty( $focus_background_color ) ? 'has-focus-background-color' : '',
					]
				)
			)
		);

		$existing_style = trim( (string) $processor->get_attribute( 'style' ) );

		if ( '' !== $existing_style && ! str_ends_with( $existing_style, ';' ) ) {
			$existing_style .= ';';
		}

		$styles = array_filter(
			[
				$existing_style,
				! empty( $focus_color )
					? sprintf( '--placeholder-button-focus-color:%s;', sanitize_text_field( $focus_color ) )
					: '',
				! empty( $focus_background_color )
					? sprintf( '--placeholder-button-focus-background-color:%s;', sanitize_text_field( $focus_background_color ) )
					: '',
			]
		);

		$processor->set_attribute( 'class', implode( ' ', $classes ) );
		$processor->set_attribute( 'style', implode( '', $styles ) );

		return $processor->get_updated_html();
	}

	/**
	 * Get the image URL for the dynamic cover image, based on the source type.
	 *
	 * @param array<string, mixed> $settings : settings for the dynamic cover image source.
	 *
	 * @return string|null
	 */
	protected function getMetaImageField( string $metaKey ): ?string
	{
		return match( true ) {
			is_singular() => get_post_meta( get_the_ID(), $metaKey, true ),
			is_archive()  => get_term_meta( get_queried_object_id(), $metaKey, true ),
			default       => null,
		};
	}
}
