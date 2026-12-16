<?php
/**
 * Limits the remote content the directory loads to what pattern previews need.
 *
 * @package WordPressdotorg\Pattern_Directory
 */

declare( strict_types = 1 );

namespace WordPressdotorg\Pattern_Directory\Remote_Requests;

add_filter( 'rest_endpoints', __NAMESPACE__ . '\remove_url_details_endpoint' );
add_filter( 'pre_render_block', __NAMESPACE__ . '\skip_rss_block', 10, 2 );
add_filter( 'pre_oembed_result', __NAMESPACE__ . '\skip_oembed_discovery', 20, 2 );

/**
 * Removes the endpoint behind rich link previews in the editor.
 *
 * @param array $endpoints The registered REST routes.
 *
 * @return array The routes without the URL details endpoint.
 */
function remove_url_details_endpoint( array $endpoints ): array {
	unset( $endpoints['/wp-block-editor/v1/url-details'] );

	return $endpoints;
}

/**
 * Renders the RSS block as nothing, as patterns can't use it.
 *
 * @param string|null $pre_render   The pre-rendered content. Default null.
 * @param array       $parsed_block The block being rendered.
 *
 * @return string|null Empty string for an RSS block, otherwise the passed value.
 */
function skip_rss_block( ?string $pre_render, array $parsed_block ): ?string {
	return 'core/rss' === $parsed_block['blockName'] ? '' : $pre_render;
}

/**
 * Embeds only from registered oEmbed providers.
 *
 * @param null|string|false $result The embed HTML, or null to let core retrieve it.
 * @param string            $url    The URL to embed.
 *
 * @return null|string|false False for a URL no registered provider handles, otherwise the passed value.
 */
function skip_oembed_discovery( $result, string $url ) {
	if ( null !== $result ) {
		return $result;
	}

	return _wp_oembed_get_object()->get_provider( $url, array( 'discover' => false ) ) ? null : false;
}
