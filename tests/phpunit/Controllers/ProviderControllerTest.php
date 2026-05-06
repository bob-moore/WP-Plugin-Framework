<?php
/**
 * Provider controller tests.
 *
 * @package Placeholder_Plugin
 */

namespace Placeholder\Plugin\PHPUnit\Controllers;

use Placeholder\Plugin\Controllers\ProviderController;
use Placeholder\Plugin\DI\Definition\Helper\AutowireDefinitionHelper;
use Placeholder\Plugin\Providers;
use WP_Mock;
use WP_Mock\Tools\TestCase;

/**
 * @covers \Placeholder\Plugin\Controllers\ProviderController
 */
final class ProviderControllerTest extends TestCase
{
	/**
	 * @covers \Placeholder\Plugin\Controllers\ProviderController::getServiceDefinitions
	 */
	public function testServiceDefinitionsIncludeExampleProviders(): void
	{
		$definitions = ProviderController::getServiceDefinitions();

		$this->assertInstanceOf( AutowireDefinitionHelper::class, $definitions[ Providers\Blocks::class ] );
		$this->assertInstanceOf( AutowireDefinitionHelper::class, $definitions[ Providers\Shortcodes::class ] );
		$this->assertInstanceOf( AutowireDefinitionHelper::class, $definitions[ Providers\Taxonomies::class ] );
	}

	/**
	 * @covers \Placeholder\Plugin\Controllers\ProviderController::mountBlocks
	 * @covers \Placeholder\Plugin\Controllers\ProviderController::mountShortcodes
	 * @covers \Placeholder\Plugin\Controllers\ProviderController::mountTaxonomies
	 */
	public function testMountMethodsRegisterExampleHooks(): void
	{
		$controller = new ProviderController( TEST_UNIT_PACKAGE_NAME );
		$blocks     = $this->getMockBuilder( Providers\Blocks::class )->disableOriginalConstructor()->getMock();
		$shortcodes = new Providers\Shortcodes( TEST_UNIT_PACKAGE_NAME );
		$taxonomies = new Providers\Taxonomies( TEST_UNIT_PACKAGE_NAME );

		WP_Mock::expectActionAdded( 'init', [ $blocks, 'registerBlocks' ] );
		WP_Mock::userFunction(
			'add_shortcode',
			[
				'args'  => [ 'timber', [ $shortcodes, 'renderTimberShortcode' ] ],
				'times' => 1,
			]
		);
		WP_Mock::expectActionAdded( 'init', [ $taxonomies, 'registerTaxonomies' ] );

		$controller->mountBlocks( $blocks );
		$controller->mountShortcodes( $shortcodes );
		$controller->mountTaxonomies( $taxonomies );

		$this->addToAssertionCount( 1 );
	}
}
