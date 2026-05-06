<?php
/**
 * Shortcodes Provider
 *
 * PHP Version 8.2
 *
 * @package    Placeholder_Plugin
 * @subpackage Providers
 * @author     Plugin Author <author@example.com>
 * @license    GPL-2.0+ <http://www.gnu.org/licenses/gpl-2.0.txt>
 * @link       https://example.com
 * @since      1.0.0
 */

namespace Placeholder\Plugin\Providers;

use Placeholder\Plugin\Bmd\WPFramework\Abstracts;

/**
 * Registers example shortcodes.
 *
 * @subpackage Providers
 */
class Shortcodes extends Abstracts\Module
{
	/**
	 * Render shortcode content through the scoped Timber/Twig compiler.
	 *
	 * Example: [timber]Hello {{ site.name }}[/timber]
	 *
	 * @param array<string, mixed>|string $attributes Shortcode attributes.
	 * @param string|null                 $content    Shortcode content.
	 * @param string                      $tag        Shortcode tag.
	 *
	 * @return string
	 */
	public function renderTimberShortcode( array|string $attributes = [], ?string $content = null, string $tag = '' ): string
	{
		$attributes = is_array( $attributes ) ? $attributes : [];
		$content    = $content ?? '';

		return apply_filters(
			"{$this->package}_compile_string",
			$content,
			[
				'attributes' => $attributes,
				'shortcode'  => $tag,
			]
		);
	}
}
