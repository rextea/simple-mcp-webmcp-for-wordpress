<?php
/**
 * REST API class.
 *
 * @package Rextea_SMWFW
 */

defined( 'ABSPATH' ) || exit;

/**
 * Exposes plugin configuration via REST.
 */
class Rextea_SMWFW_REST extends WP_REST_Controller {

	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			REXTEA_SMWFW_REST_NAMESPACE,
			'/config',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_config' ),
					'permission_callback' => '__return_true',
				),
			)
		);
	}

	/**
	 * Return public configuration for JS bridge.
	 *
	 * @param WP_REST_Request $request Request instance.
	 *
	 * @return WP_REST_Response
	 */
	public function get_config( WP_REST_Request $request ) {
		$cached = get_transient( REXTEA_SMWFW_CONFIG_TRANSIENT );
		if ( false !== $cached ) {
			return rest_ensure_response( $cached );
		}

		$settings          = wp_parse_args( get_option( REXTEA_SMWFW_OPTION_KEY, array() ), Rextea_SMWFW_Admin::get_default_settings() );
		$enabled_post_type = $this->get_enabled_post_types( $settings );
		$taxonomies        = $this->get_enabled_taxonomies( $enabled_post_type );
		$has_woocommerce   = class_exists( 'WooCommerce' );

		$response = array(
			'site_name'                  => get_bloginfo( 'name' ),
			'site_description'           => ! empty( $settings['custom_site_description'] ) ? $settings['custom_site_description'] : get_bloginfo( 'description' ),
			'site_url'                   => home_url(),
			'enabled_tools'              => $this->get_enabled_tools( $settings, $has_woocommerce ),
			'has_woocommerce'            => $has_woocommerce,
			'woocommerce_enabled'        => ! empty( $settings['woocommerce_enabled'] ) && $has_woocommerce,
			'enabled_post_types'         => array_values( $enabled_post_type ),
			'taxonomies'                 => array_values( $taxonomies ),
			'max_results'                => (int) $settings['max_results'],
			'strip_html'                 => ! empty( $settings['strip_html_content'] ),
			'exclude_password_protected' => ! empty( $settings['exclude_password_protected'] ),
		);

		set_transient( REXTEA_SMWFW_CONFIG_TRANSIENT, $response, 5 * MINUTE_IN_SECONDS );

		return rest_ensure_response( $response );
	}

	/**
	 * Compile enabled post types list.
	 *
	 * @param array<string, mixed> $settings Saved settings.
	 *
	 * @return array<string, array<string, string>>
	 */
	private function get_enabled_post_types( $settings ) {
		$all_post_types   = get_post_types(
			array(
				'public'       => true,
				'show_in_rest' => true,
			),
			'objects'
		);
		$selected         = isset( $settings['enabled_post_types'] ) && is_array( $settings['enabled_post_types'] ) ? $settings['enabled_post_types'] : array();
		$enabled_mappings = array();

		foreach ( $all_post_types as $post_type ) {
			if ( 'attachment' === $post_type->name ) {
				continue;
			}

			if ( in_array( $post_type->name, $selected, true ) ) {
				$enabled_mappings[ $post_type->name ] = array(
					'name'      => $post_type->name,
					'label'     => $post_type->labels->name,
					'rest_base' => ! empty( $post_type->rest_base ) ? $post_type->rest_base : $post_type->name,
				);
			}
		}

		return $enabled_mappings;
	}

	/**
	 * Compile taxonomies for selected post types.
	 *
	 * @param array<string, array<string, string>> $enabled_post_types Enabled post types.
	 *
	 * @return array<string, array<string, string>>
	 */
	private function get_enabled_taxonomies( $enabled_post_types ) {
		$collected = array();

		foreach ( array_keys( $enabled_post_types ) as $post_type_name ) {
			$post_type_taxonomies = get_object_taxonomies( $post_type_name, 'objects' );

			foreach ( $post_type_taxonomies as $taxonomy ) {
				if ( empty( $taxonomy->show_in_rest ) || empty( $taxonomy->public ) ) {
					continue;
				}

				$collected[ $taxonomy->name ] = array(
					'name'      => $taxonomy->name,
					'label'     => $taxonomy->labels->name,
					'rest_base' => ! empty( $taxonomy->rest_base ) ? $taxonomy->rest_base : $taxonomy->name,
				);
			}
		}

		return $collected;
	}

	/**
	 * Build enabled tools list from settings.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @param bool                 $has_woocommerce WC active.
	 *
	 * @return array<int, string>
	 */
	private function get_enabled_tools( $settings, $has_woocommerce ) {
		$enabled_tools = array();
		$core_map      = array(
			'tool_search_content' => 'search_content',
			'tool_get_content'    => 'get_content',
			'tool_list_taxonomies'=> 'list_terms',
			'tool_get_site_info'  => 'get_site_info',
			'tool_get_menu'       => 'get_menu',
			'tool_list_archives'  => 'list_archives',
		);

		foreach ( $core_map as $setting_key => $tool_name ) {
			if ( ! empty( $settings[ $setting_key ] ) ) {
				$enabled_tools[] = $tool_name;
			}
		}

		if ( $has_woocommerce && ! empty( $settings['woocommerce_enabled'] ) ) {
			$wc_map = array(
				'tool_search_products'          => 'search_products',
				'tool_get_product'              => 'get_product',
				'tool_get_cart'                 => 'get_cart',
				'tool_get_product_categories'   => 'get_product_categories',
			);

			foreach ( $wc_map as $setting_key => $tool_name ) {
				if ( ! empty( $settings[ $setting_key ] ) ) {
					$enabled_tools[] = $tool_name;
				}
			}
		}

		return $enabled_tools;
	}
}
