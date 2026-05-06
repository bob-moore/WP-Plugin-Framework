<?php
/**
 * Block processor tests.
 *
 * @package Placeholder_Plugin
 */

namespace Placeholder\Plugin\PHPUnit\Processors;

use Placeholder\Plugin\Processors\Blocks;
use WP_Mock;
use WP_Mock\Tools\TestCase;

/**
 * @covers \Placeholder\Plugin\Processors\Blocks
 */
final class BlocksTest extends TestCase
{
	/**
	 * @covers \Placeholder\Plugin\Processors\Blocks::processTimberContent
	 */
	public function testSupportedBlockContentCanCompileInlineTwig(): void
	{
		$processor = new Blocks( TEST_UNIT_PACKAGE_NAME );
		$content   = '<p>Hello {{ post.title }}</p>';
		$block     = [ 'blockName' => 'core/paragraph' ];

		WP_Mock::onFilter( 'placeholder_plugin_compile_string' )
			->with( $content, $block )
			->reply( '<p>Hello Sample Page</p>' );

		$this->assertSame(
			'<p>Hello Sample Page</p>',
			$processor->processTimberContent( $content, $block )
		);
	}

	/**
	 * @covers \Placeholder\Plugin\Processors\Blocks::processTimberContent
	 */
	public function testUnsupportedBlockContentIsNotCompiled(): void
	{
		$processor = new Blocks( TEST_UNIT_PACKAGE_NAME );
		$content   = '<div>{{ post.title }}</div>';

		$this->assertSame(
			$content,
			$processor->processTimberContent( $content, [ 'blockName' => 'core/group' ] )
		);
	}
}
