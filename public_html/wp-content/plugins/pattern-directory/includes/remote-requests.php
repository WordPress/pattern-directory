<?php
/**
 * Limits the remote content the directory loads to what pattern previews need.
 *
 * @package WordPressdotorg\Pattern_Directory
 */

declare( strict_types = 1 );

namespace WordPressdotorg\Pattern_Directory\Remote_Requests;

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
add_filter( 'rest_endpoints', __NAMESPACE__ . '\remove_url_details_endpoint' );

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
add_filter( 'pre_render_block', __NAMESPACE__ . '\skip_rss_block', 10, 2 );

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
add_filter( 'pre_oembed_result', __NAMESPACE__ . '\skip_oembed_discovery', 20, 2 );

/**
 * Keeps embed previews in the editor to registered oEmbed providers too.
 *
 * @param array $endpoints The registered REST routes.
 *
 * @return array The routes, with discovery always off for the oEmbed proxy.
 */
function skip_oembed_proxy_discovery( array $endpoints ): array {
	$endpoints['/oembed/1.0/proxy'][0]['args']['discover']['default']           = false;
	$endpoints['/oembed/1.0/proxy'][0]['args']['discover']['sanitize_callback'] = '__return_false';

	return $endpoints;
}
add_filter( 'rest_endpoints', __NAMESPACE__ . '\skip_oembed_proxy_discovery' );
