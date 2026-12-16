<?php
/**
 * Test the remote content the directory loads.
 *
 * @package WordPress\Pattern_Directory
 */

declare( strict_types = 1 );

namespace WordPressdotorg\Pattern_Directory\Tests;

use const WordPressdotorg\Pattern_Directory\Pattern_Post_Type\POST_TYPE;

/**
 * Link previews, feeds and embeds from unknown providers stay off.
 *
 * @group remote-requests
 */
class Remote_Requests_Test extends \WP_UnitTestCase {
	/**
	 * A network user without a role on this site.
	 *
	 * @var int
	 */
	protected static $user_id;

	/**
	 * A draft pattern owned by that user.
	 *
	 * @var int
	 */
	protected static $pattern_id;

	/**
	 * Set up shared fixtures.
	 *
	 * @param \WP_UnitTest_Factory $factory Factory for shared test fixtures.
	 */
	public static function wpSetUpBeforeClass( \WP_UnitTest_Factory $factory ): void {
		self::$user_id = $factory->user->create();
		remove_user_from_blog( self::$user_id, get_current_blog_id() );

		self::$pattern_id = $factory->post->create(
			array(
				'post_type'   => POST_TYPE,
				'post_status' => 'draft',
				'post_author' => self::$user_id,
			)
		);
	}

	/**
	 * Log in as the network user.
	 */
	public function set_up(): void {
		parent::set_up();
		wp_set_current_user( self::$user_id );
	}

	/**
	 * Link previews are off.
	 */
	public function test_url_details_endpoint_is_not_registered(): void {
		$this->assertArrayNotHasKey( '/wp-block-editor/v1/url-details', rest_get_server()->get_routes() );
	}

	/**
	 * The RSS block renders empty in the editor too.
	 */
	public function test_block_renderer_does_not_render_rss_block(): void {
		$request = new \WP_REST_Request( 'GET', '/wp/v2/block-renderer/core/rss' );
		$request->set_param( 'context', 'edit' );
		$request->set_param( 'post_id', self::$pattern_id );
		$request->set_param( 'attributes', array( 'feedURL' => 'http://192.0.2.1/feed/' ) );

		$response = rest_do_request( $request );

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( '', $response->get_data()['rendered'] );
	}

	/**
	 * Data provider: URLs the Embed and Cover blocks pass to oEmbed, and whether core may retrieve them.
	 *
	 * @return array[]
	 */
	public function data_oembed_urls(): array {
		return array(
			'registered provider' => array( 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', null ),
			'any other page'      => array( 'http://192.0.2.1/', false ),
		);
	}

	/**
	 * Only registered providers are embedded.
	 *
	 * @dataProvider data_oembed_urls
	 *
	 * @param string     $url      The URL to embed.
	 * @param null|false $expected Null to let core retrieve the embed, false to skip it.
	 */
	public function test_oembed_retrieves_only_registered_providers( string $url, ?bool $expected ): void {
		$this->assertSame( $expected, apply_filters( 'pre_oembed_result', null, $url, array() ) );
	}

	/**
	 * Embed previews in the editor are limited to registered providers, even when asked to look further.
	 */
	public function test_oembed_proxy_does_not_discover(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );

		$request = new \WP_REST_Request( 'GET', '/oembed/1.0/proxy' );
		$request->set_param( 'url', 'http://192.0.2.1/' );
		$request->set_param( 'discover', true );

		rest_do_request( $request );

		$this->assertFalse( $request->get_param( 'discover' ) );
	}
}
