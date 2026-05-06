<?php
/**
 * Compiler Service Definition
 *
 * PHP Version 8.2
 *
 * @package placeholder_plugin
 * @author  Plugin Author <author@example.com>
 * @license GPL-2.0+ <http://www.gnu.org/licenses/gpl-2.0.txt>
 * @link    https://example.com
 * @since   1.0.0
 */

namespace Placeholder\Plugin\Services;

use Placeholder\Plugin\Bmd\WPFramework\Abstracts;
use Placeholder\Plugin\Bmd\WPFramework\Services\FilePathResolver;

use Placeholder\Plugin\Timber\Timber,
	Placeholder\Plugin\Timber\Loader;

use Placeholder\Plugin\Twig\Error\SyntaxError;

/**
 * Service class for timber/twig compiler
 *
 * @subpackage Services
 */
class Compiler extends Abstracts\Module
{
	/**
	 * Cached context array for timber to use when rendering templates
	 *
	 * @var array<string, mixed>
	 */
	protected array $context = [];
	/**
	 * Cached template locations for timber to search for templates
	 *
	 * @var array<string>
	 */
	protected array $template_locations = [];
	/**
	 * Public constructor
	 *
	 * @param FilePathResolver $file_path_resolver Instance of the FilePathResolver Class.
	 * @param string           $package            Package name, optional.
	 */
	public function __construct(
		protected FilePathResolver $file_path_resolver,
		string $package = ''
	) {
		parent::__construct( $package );
	}
	/**
	 * Add the 'post' to context, if not already present.
	 *
	 * @param array<string, mixed> $extra Optional context to merge.
	 *
	 * @return array<int, string>
	 */
	public function context( array $extra = [] ): array
	{

		if ( empty( $this->context ) ) {
			$this->context = apply_filters(
				"{$this->package}_timber_context",
				Timber::context_global()
			);
		}

		global $post;

		if ( $post ) {
			if (
				! isset( $this->context['post'] )
				|| ! $this->context['post']->ID !== $post->ID )
			{
				$this->context['post'] = Timber::get_post( $post->ID );
			}
		}

		if ( ( is_category() || is_tag() || is_tax() ) && ! isset( $this->context['term'] ) ) {
			$this->context['term'] = Timber::get_term();
		}

		if ( is_search() && ! isset( $this->context['search_query'] ) ) {
			$this->context['search_query'] = get_search_query();
		}

		if ( is_author() && ! isset( $this->context['author'] ) ) {
			$this->context['author'] = Timber::get_user( get_query_var( 'author' ) );
		}

		return array_merge( $this->context, $extra );
	}
	/**
	 * Filters the default locations array for twig to search for templates.
	 *
	 * @param array<string,mixed> $locations Array of absolute paths to available templates.
	 *
	 * @return array<string,mixed> $locations
	 */
	public function templateLocations( array $locations ): array
	{
		if ( empty( $this->template_locations ) ) {
			$template_directories = $locations['__main__'];

			array_push(
				$template_directories,
				trailingslashit( get_theme_file_path( '/views' ) ),
				trailingslashit( get_theme_file_path( '/twig' ) ),
				trailingslashit( $this->file_path_resolver->resolve( '/templates' ) ),
			);

			$template_directories = array_filter( $template_directories, [ $this, 'shouldIncludeDir' ] );

			$locations[ $this->package ] = array_unique( $template_directories );

			$this->template_locations = $locations;
		}

		return $this->template_locations;
	}
	/**
	 * Array filter to remove directories that should not be included
	 *
	 * @param string $dir Directory path to check.
	 *
	 * @return boolean
	 */
	protected function shouldIncludeDir( string $dir ): bool
	{
		return ( trailingslashit( __DIR__ ) !== trailingslashit( $dir ) )
			&& is_dir( trailingslashit( $dir ) )
			&& ! empty( untrailingslashit( $dir ) );
	}
	/**
	 * Compile a twig/html template file using Timber
	 *
	 * @param string|array<int, string> $template_file Relative path to template file.
	 * @param array<string, mixed>      $context       Additional context to pass to twig.
	 *
	 * @return string
	 */
	public function compile( $template_file, array $context = [] ): string
	{
		try {
			$template_file = is_array( $template_file ) ? $template_file : [ $template_file ];

			ob_start();

			Timber::render( $template_file, $this->context( $context ), 600, Loader::CACHE_NONE );

			$contents = ob_get_contents();

			return apply_filters( "{$this->package}_compiled", $contents );
		} catch ( SyntaxError | \Error $e ) {
			return esc_html( $e->getMessage() );
		} finally {
			ob_end_clean();
		}
	}
	/**
	 * Compile a string with timber/twig
	 *
	 * @param string               $content String content to compile.
	 * @param array<string, mixed> $context Additional context to pass to twig.
	 *
	 * @return string
	 */
	public function compileString( string $content, array $context = [] ): string
	{
		try {
			ob_start();
			Timber::render_string( trim( $content ), $this->context( $context ) );
			return apply_filters( "{$this->package}_compiled", ob_get_contents() );
		} catch ( SyntaxError | \Error $e ) {
			error_log( $e->getMessage() );
			return $content;
		} finally {
			ob_end_clean();
		}
	}
	/**
	 * Render a frontend twig template with timber/twig
	 *
	 * @param string|array<int, string> $template_file File to render.
	 * @param array<string, mixed>      $context       Additional context to pass to twig.
	 *
	 * @return void
	 */
	public function render( $template_file, array $context = [] ): void
	{
        // phpcs:ignore
        echo $this->compile( $template_file, $context );
	}
	/**
	 * Render a string with timber/twig
	 *
	 * @param string               $content String content to compile.
	 * @param array<string, mixed> $context Additional context to pass to twig.
	 *
	 * @return void
	 */
	public function renderString( string $content, array $context = [] ): void
	{
        // phpcs:ignore
        echo $this->compileString( $content, $context );
	}
}
