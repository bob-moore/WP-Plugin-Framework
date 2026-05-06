<?php
/**
 * Shortcodes provider tests.
 *
 * @package Placeholder_Plugin
 */

namespace Placeholder\Plugin\PHPUnit\Providers;

use Placeholder\Plugin\Providers\Shortcodes;
use WP_Mock;
use WP_Mock\Tools\TestCase;

/**
 * @covers \Placeholder\Plugin\Providers\Shortcodes
 */
final class ShortcodesTest extends TestCase
{
	/**
	 * @covers \Placeholder\Plugin\Providers\Shortcodes::renderTimberShortcode
	 */
	public function testTimberShortcodeCompilesContentThroughFilter(): void
	{
		$provider   = new Shortcodes( TEST_UNIT_PACKAGE_NAME );
		$content    = 'Hello {{ site.name }}';
		$attributes = [ 'tone' => 'example' ];
		$context    = [
			'attributes' => $attributes,
			'shortcode'  => 'timber',
		];

		WP_Mock::onFilter( 'placeholder_plugin_compile_string' )
			->with( $content, $context )
			->reply( 'Hello Example Site' );

		$this->assertSame(
			'Hello Example Site',
			$provider->renderTimberShortcode( $attributes, $content, 'timber' )
		);
	}
}
