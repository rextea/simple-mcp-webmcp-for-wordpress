<?php
/**
 * Admin functionality.
 *
 * @package Rextea_SMWFW
 */

defined( 'ABSPATH' ) || exit;

/**
 * Handles admin settings UI and sanitization.
 */
class Rextea_SMWFW_Admin {

	/**
	 * Return plugin default settings.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_default_settings() {
		return array(
			'enabled'                    => true,
			'custom_site_description'    => '',
			'load_polyfill'              => true,
			'enabled_post_types'         => array( 'post', 'page' ),
			'tool_search_content'        => true,
			'tool_get_content'           => true,
			'tool_list_taxonomies'       => true,
			'tool_get_site_info'         => true,
			'tool_get_menu'              => true,
			'tool_list_archives'         => false,
			'woocommerce_enabled'        => false,
			'tool_search_products'       => true,
			'tool_get_product'           => true,
			'tool_get_cart'              => true,
			'tool_get_product_categories'=> true,
			'max_results'                => 10,
			'strip_html_content'         => true,
			'exclude_password_protected' => true,
		);
	}

	/**
	 * Add admin styles on settings page only.
	 *
	 * @param string $hook_suffix Current screen hook.
	 *
	 * @return void
	 */
	public function enqueue_styles( $hook_suffix ) {
		if ( 'settings_page_simple-mcp-webmcp-for-wordpress' !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style(
			'rextea-smwfw-admin',
			REXTEA_SMWFW_PLUGIN_URL . 'admin/css/rextea-smwfw-admin.css',
			array(),
			REXTEA_SMWFW_VERSION
		);
	}

	/**
	 * Register options page.
	 *
	 * @return void
	 */
	public function add_plugin_admin_menu() {
		add_options_page(
			esc_html__( 'Simple MCP - WebMCP for WordPress', 'simple-mcp-webmcp-for-wordpress' ),
			esc_html__( 'Simple MCP - WebMCP for WordPress', 'simple-mcp-webmcp-for-wordpress' ),
			'manage_options',
			'simple-mcp-webmcp-for-wordpress',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Register settings and fields.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			'rextea_smwfw_settings_group',
			REXTEA_SMWFW_OPTION_KEY,
			array( $this, 'sanitize_settings' )
		);

		add_settings_section( 'rextea_smwfw_general', esc_html__( 'General', 'simple-mcp-webmcp-for-wordpress' ), '__return_false', 'simple-mcp-webmcp-for-wordpress' );
		add_settings_section( 'rextea_smwfw_content', esc_html__( 'Content Tools', 'simple-mcp-webmcp-for-wordpress' ), '__return_false', 'simple-mcp-webmcp-for-wordpress' );
		add_settings_section( 'rextea_smwfw_navigation', esc_html__( 'Navigation & Structure', 'simple-mcp-webmcp-for-wordpress' ), '__return_false', 'simple-mcp-webmcp-for-wordpress' );
		add_settings_section( 'rextea_smwfw_woocommerce', esc_html__( 'WooCommerce', 'simple-mcp-webmcp-for-wordpress' ), '__return_false', 'simple-mcp-webmcp-for-wordpress' );
		add_settings_section( 'rextea_smwfw_advanced', esc_html__( 'Advanced', 'simple-mcp-webmcp-for-wordpress' ), '__return_false', 'simple-mcp-webmcp-for-wordpress' );

		$this->add_checkbox_field( 'enabled', 'rextea_smwfw_general', esc_html__( 'Enable WebMCP bridge', 'simple-mcp-webmcp-for-wordpress' ) );
		$this->add_textarea_field( 'custom_site_description', 'rextea_smwfw_general', esc_html__( 'Custom site description', 'simple-mcp-webmcp-for-wordpress' ) );
		$this->add_checkbox_field( 'load_polyfill', 'rextea_smwfw_general', esc_html__( 'Load MCP-B polyfill from CDN', 'simple-mcp-webmcp-for-wordpress' ) );

		add_settings_field(
			'enabled_post_types',
			esc_html__( 'Enabled post types', 'simple-mcp-webmcp-for-wordpress' ),
			array( $this, 'render_enabled_post_types_field' ),
			'simple-mcp-webmcp-for-wordpress',
			'rextea_smwfw_content'
		);
		$this->add_checkbox_field( 'tool_search_content', 'rextea_smwfw_content', esc_html__( 'Enable search_content', 'simple-mcp-webmcp-for-wordpress' ) );
		$this->add_checkbox_field( 'tool_get_content', 'rextea_smwfw_content', esc_html__( 'Enable get_content', 'simple-mcp-webmcp-for-wordpress' ) );
		$this->add_checkbox_field( 'tool_list_taxonomies', 'rextea_smwfw_content', esc_html__( 'Enable list_terms', 'simple-mcp-webmcp-for-wordpress' ) );
		$this->add_checkbox_field( 'tool_get_site_info', 'rextea_smwfw_content', esc_html__( 'Enable get_site_info', 'simple-mcp-webmcp-for-wordpress' ) );

		$this->add_checkbox_field( 'tool_get_menu', 'rextea_smwfw_navigation', esc_html__( 'Enable get_menu', 'simple-mcp-webmcp-for-wordpress' ) );
		$this->add_checkbox_field( 'tool_list_archives', 'rextea_smwfw_navigation', esc_html__( 'Enable list_archives', 'simple-mcp-webmcp-for-wordpress' ) );

		$this->add_checkbox_field( 'woocommerce_enabled', 'rextea_smwfw_woocommerce', esc_html__( 'Enable WooCommerce tools', 'simple-mcp-webmcp-for-wordpress' ) );
		$this->add_checkbox_field( 'tool_search_products', 'rextea_smwfw_woocommerce', esc_html__( 'Enable search_products', 'simple-mcp-webmcp-for-wordpress' ), true );
		$this->add_checkbox_field( 'tool_get_product', 'rextea_smwfw_woocommerce', esc_html__( 'Enable get_product', 'simple-mcp-webmcp-for-wordpress' ), true );
		$this->add_checkbox_field( 'tool_get_cart', 'rextea_smwfw_woocommerce', esc_html__( 'Enable get_cart', 'simple-mcp-webmcp-for-wordpress' ), true );
		$this->add_checkbox_field( 'tool_get_product_categories', 'rextea_smwfw_woocommerce', esc_html__( 'Enable get_product_categories', 'simple-mcp-webmcp-for-wordpress' ), true );

		add_settings_field(
			'max_results',
			esc_html__( 'Max search results', 'simple-mcp-webmcp-for-wordpress' ),
			array( $this, 'render_number_field' ),
			'simple-mcp-webmcp-for-wordpress',
			'rextea_smwfw_advanced',
			array(
				'key' => 'max_results',
				'min' => 1,
				'max' => 50,
			)
		);
		$this->add_checkbox_field( 'strip_html_content', 'rextea_smwfw_advanced', esc_html__( 'Strip HTML from content responses', 'simple-mcp-webmcp-for-wordpress' ) );
		$this->add_checkbox_field( 'exclude_password_protected', 'rextea_smwfw_advanced', esc_html__( 'Exclude password-protected posts', 'simple-mcp-webmcp-for-wordpress' ) );
	}

	/**
	 * Sanitize all settings.
	 *
	 * @param array<string, mixed> $input Raw values.
	 *
	 * @return array<string, mixed>
	 */
	public function sanitize_settings( $input ) {
		$defaults = self::get_default_settings();
		$input    = is_array( $input ) ? $input : array();
		$current  = wp_parse_args( get_option( REXTEA_SMWFW_OPTION_KEY, array() ), $defaults );
		$output   = $current;

		$boolean_keys = array(
			'enabled',
			'load_polyfill',
			'tool_search_content',
			'tool_get_content',
			'tool_list_taxonomies',
			'tool_get_site_info',
			'tool_get_menu',
			'tool_list_archives',
			'woocommerce_enabled',
			'tool_search_products',
			'tool_get_product',
			'tool_get_cart',
			'tool_get_product_categories',
			'strip_html_content',
			'exclude_password_protected',
		);

		foreach ( $boolean_keys as $key ) {
			if ( array_key_exists( $key, $input ) ) {
				$output[ $key ] = ! empty( $input[ $key ] );
			}
		}

		if ( array_key_exists( 'custom_site_description', $input ) ) {
			$output['custom_site_description'] = sanitize_textarea_field( $input['custom_site_description'] );
		}

		if ( array_key_exists( 'max_results', $input ) ) {
			$max_results = absint( $input['max_results'] );
			$output['max_results'] = max( 1, min( 50, $max_results ) );
		}

		$public_post_types = get_post_types(
			array(
				'public' => true,
			),
			'names'
		);
		unset( $public_post_types['attachment'] );

		if ( isset( $input['enabled_post_types_present'] ) ) {
			$selected_post_types = isset( $input['enabled_post_types'] ) && is_array( $input['enabled_post_types'] ) ? array_map( 'sanitize_key', $input['enabled_post_types'] ) : array();
			$selected_post_types = array_values( array_intersect( $selected_post_types, array_keys( $public_post_types ) ) );
			$output['enabled_post_types'] = ! empty( $selected_post_types ) ? $selected_post_types : $defaults['enabled_post_types'];
		}

		return $output;
	}

	/**
	 * Render settings page.
	 *
	 * @return void
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$tabs       = $this->get_settings_tabs();
		$raw_tab    = filter_input( INPUT_GET, 'tab', FILTER_SANITIZE_FULL_SPECIAL_CHARS );
		$active_tab = is_string( $raw_tab ) ? sanitize_key( $raw_tab ) : 'general';
		if ( ! isset( $tabs[ $active_tab ] ) ) {
			$active_tab = 'general';
		}

		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'Simple MCP - WebMCP for WordPress', 'simple-mcp-webmcp-for-wordpress' ); ?></h1>
			<nav class="nav-tab-wrapper rextea-smwfw-nav-tab-wrapper">
				<?php foreach ( $tabs as $tab_slug => $tab ) : ?>
					<?php
					$tab_url = add_query_arg(
						array(
							'page' => 'simple-mcp-webmcp-for-wordpress',
							'tab'  => $tab_slug,
						),
						admin_url( 'options-general.php' )
					);
					$classes = 'nav-tab' . ( $active_tab === $tab_slug ? ' nav-tab-active' : '' );
					?>
					<a href="<?php echo esc_url( $tab_url ); ?>" class="<?php echo esc_attr( $classes ); ?>"><?php echo esc_html( $tab['label'] ); ?></a>
				<?php endforeach; ?>
			</nav>
			<form action="options.php" method="post">
				<?php
				settings_fields( 'rextea_smwfw_settings_group' );
				$this->render_tab_sections( $active_tab, $tabs );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}

	/**
	 * Get available settings tabs and mapped sections.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function get_settings_tabs() {
		return array(
			'general'      => array(
				'label'    => esc_html__( 'General', 'simple-mcp-webmcp-for-wordpress' ),
				'sections' => array( 'rextea_smwfw_general' ),
			),
			'content'      => array(
				'label'    => esc_html__( 'Content Tools', 'simple-mcp-webmcp-for-wordpress' ),
				'sections' => array( 'rextea_smwfw_content' ),
			),
			'navigation'   => array(
				'label'    => esc_html__( 'Navigation & Structure', 'simple-mcp-webmcp-for-wordpress' ),
				'sections' => array( 'rextea_smwfw_navigation' ),
			),
			'woocommerce'  => array(
				'label'    => esc_html__( 'WooCommerce', 'simple-mcp-webmcp-for-wordpress' ),
				'sections' => array( 'rextea_smwfw_woocommerce' ),
			),
			'advanced'     => array(
				'label'    => esc_html__( 'Advanced', 'simple-mcp-webmcp-for-wordpress' ),
				'sections' => array( 'rextea_smwfw_advanced' ),
			),
		);
	}

	/**
	 * Render all sections for active tab.
	 *
	 * @param string                     $active_tab Active tab slug.
	 * @param array<string, array<mixed>> $tabs Tab map.
	 *
	 * @return void
	 */
	private function render_tab_sections( $active_tab, $tabs ) {
		global $wp_settings_fields, $wp_settings_sections;

		if ( empty( $tabs[ $active_tab ]['sections'] ) ) {
			return;
		}

		foreach ( $tabs[ $active_tab ]['sections'] as $section_id ) {
			if ( ! empty( $wp_settings_sections['simple-mcp-webmcp-for-wordpress'][ $section_id ]['title'] ) ) {
				echo '<h2>' . esc_html( $wp_settings_sections['simple-mcp-webmcp-for-wordpress'][ $section_id ]['title'] ) . '</h2>';
			}

			if ( ! empty( $wp_settings_fields['simple-mcp-webmcp-for-wordpress'][ $section_id ] ) ) {
				echo '<table class="form-table" role="presentation">';
				do_settings_fields( 'simple-mcp-webmcp-for-wordpress', $section_id );
				echo '</table>';
			}
		}
	}

	/**
	 * Render admin notice on settings save.
	 *
	 * @return void
	 */
	public function render_admin_notices() {
		$screen = get_current_screen();
		if ( empty( $screen ) || 'settings_page_simple-mcp-webmcp-for-wordpress' !== $screen->id ) {
			return;
		}

		$settings_updated = filter_input( INPUT_GET, 'settings-updated', FILTER_SANITIZE_FULL_SPECIAL_CHARS );
		if ( ! empty( $settings_updated ) ) {
			?>
			<div class="notice notice-success is-dismissible">
				<p><?php echo esc_html__( 'Simple MCP settings saved.', 'simple-mcp-webmcp-for-wordpress' ); ?></p>
			</div>
			<?php
		}
	}

	/**
	 * Add checkbox field helper.
	 *
	 * @param string $key Setting key.
	 * @param string $section Section ID.
	 * @param string $label Label text.
	 * @param bool   $wc_dependent Whether this field depends on WC master toggle.
	 *
	 * @return void
	 */
	private function add_checkbox_field( $key, $section, $label, $wc_dependent = false ) {
		add_settings_field(
			$key,
			$label,
			array( $this, 'render_checkbox_field' ),
			'simple-mcp-webmcp-for-wordpress',
			$section,
			array(
				'key'          => $key,
				'wc_dependent' => $wc_dependent,
			)
		);
	}

	/**
	 * Add textarea field helper.
	 *
	 * @param string $key Setting key.
	 * @param string $section Section ID.
	 * @param string $label Label text.
	 *
	 * @return void
	 */
	private function add_textarea_field( $key, $section, $label ) {
		add_settings_field(
			$key,
			$label,
			array( $this, 'render_textarea_field' ),
			'simple-mcp-webmcp-for-wordpress',
			$section,
			array( 'key' => $key )
		);
	}

	/**
	 * Render checkbox setting field.
	 *
	 * @param array<string, mixed> $args Field args.
	 *
	 * @return void
	 */
	public function render_checkbox_field( $args ) {
		$settings      = wp_parse_args( get_option( REXTEA_SMWFW_OPTION_KEY, array() ), self::get_default_settings() );
		$key           = $args['key'];
		$wc_dependent  = ! empty( $args['wc_dependent'] );
		$wc_available  = class_exists( 'WooCommerce' );
		$wc_enabled    = ! empty( $settings['woocommerce_enabled'] );
		$disabled_attr = '';

		if ( 'woocommerce_enabled' === $key && ! $wc_available ) {
			$disabled_attr = 'disabled="disabled"';
		}

		if ( $wc_dependent && ( ! $wc_available || ! $wc_enabled ) ) {
			$disabled_attr = 'disabled="disabled"';
		}
		?>
		<label>
			<input
				type="hidden"
				name="<?php echo esc_attr( REXTEA_SMWFW_OPTION_KEY . '[' . $key . ']' ); ?>"
				value="0"
			/>
			<input
				type="checkbox"
				name="<?php echo esc_attr( REXTEA_SMWFW_OPTION_KEY . '[' . $key . ']' ); ?>"
				value="1"
				<?php checked( ! empty( $settings[ $key ] ) ); ?>
				<?php echo wp_kses( $disabled_attr, array( 'disabled' => array() ) ); ?>
			/>
		</label>
		<?php

		if ( 'woocommerce_enabled' === $key && ! $wc_available ) {
			echo '<p class="description">' . esc_html__( 'WooCommerce not detected. Install WooCommerce to enable product tools.', 'simple-mcp-webmcp-for-wordpress' ) . '</p>';
		}
	}

	/**
	 * Render textarea field.
	 *
	 * @param array<string, mixed> $args Field args.
	 *
	 * @return void
	 */
	public function render_textarea_field( $args ) {
		$settings = wp_parse_args( get_option( REXTEA_SMWFW_OPTION_KEY, array() ), self::get_default_settings() );
		$key      = $args['key'];
		?>
		<textarea
			name="<?php echo esc_attr( REXTEA_SMWFW_OPTION_KEY . '[' . $key . ']' ); ?>"
			rows="4"
			cols="50"
			class="large-text"
		><?php echo esc_textarea( (string) $settings[ $key ] ); ?></textarea>
		<?php
	}

	/**
	 * Render numeric input field.
	 *
	 * @param array<string, mixed> $args Field args.
	 *
	 * @return void
	 */
	public function render_number_field( $args ) {
		$settings = wp_parse_args( get_option( REXTEA_SMWFW_OPTION_KEY, array() ), self::get_default_settings() );
		$key      = $args['key'];
		?>
		<input
			type="number"
			name="<?php echo esc_attr( REXTEA_SMWFW_OPTION_KEY . '[' . $key . ']' ); ?>"
			value="<?php echo esc_attr( (string) $settings[ $key ] ); ?>"
			min="<?php echo esc_attr( (string) $args['min'] ); ?>"
			max="<?php echo esc_attr( (string) $args['max'] ); ?>"
		/>
		<?php
	}

	/**
	 * Render enabled post types field.
	 *
	 * @return void
	 */
	public function render_enabled_post_types_field() {
		$settings   = wp_parse_args( get_option( REXTEA_SMWFW_OPTION_KEY, array() ), self::get_default_settings() );
		$post_types = get_post_types(
			array(
				'public' => true,
			),
			'objects'
		);

		?>
		<input
			type="hidden"
			name="<?php echo esc_attr( REXTEA_SMWFW_OPTION_KEY . '[enabled_post_types_present]' ); ?>"
			value="1"
		/>
		<?php

		foreach ( $post_types as $post_type ) {
			if ( 'attachment' === $post_type->name ) {
				continue;
			}
			?>
			<label class="rextea-smwfw-checkbox-item">
				<input
					type="checkbox"
					name="<?php echo esc_attr( REXTEA_SMWFW_OPTION_KEY . '[enabled_post_types][]' ); ?>"
					value="<?php echo esc_attr( $post_type->name ); ?>"
					<?php checked( in_array( $post_type->name, $settings['enabled_post_types'], true ) ); ?>
				/>
				<?php echo esc_html( $post_type->labels->name ); ?>
			</label>
			<?php
		}
	}
}
