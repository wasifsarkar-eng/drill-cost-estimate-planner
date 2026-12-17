<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DCEP_Plugin {
	const OPTION_KEY = 'dcep_settings';

	/**
	 * @var DCEP_Plugin|null
	 */
	private static $instance = null;

	/**
	 * @return DCEP_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	public static function activate() {
		if ( ! get_option( self::OPTION_KEY ) ) {
			add_option( self::OPTION_KEY, self::default_settings() );
		}

		self::register_lead_post_type();
		flush_rewrite_rules();
	}

	private function __construct() {
		add_action( 'init', array( __CLASS__, 'register_lead_post_type' ) );
		add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_frontend_assets' ) );
		add_shortcode( 'drill_estimate_planner', array( $this, 'render_shortcode' ) );
		add_action( 'admin_post_nopriv_dcep_submit_lead', array( $this, 'handle_form_submission' ) );
		add_action( 'admin_post_dcep_submit_lead', array( $this, 'handle_form_submission' ) );
	}

	public static function register_lead_post_type() {
		register_post_type(
			'dcep_lead',
			array(
				'labels' => array(
					'name'          => __( 'Planner Leads', 'drill-cost-estimate-planner' ),
					'singular_name' => __( 'Planner Lead', 'drill-cost-estimate-planner' ),
					'menu_name'     => __( 'Planner Leads', 'drill-cost-estimate-planner' ),
				),
				'public'       => false,
				'show_ui'      => true,
				'show_in_menu' => true,
				'supports'     => array( 'title', 'custom-fields' ),
				'menu_icon'    => 'dashicons-clipboard',
			)
		);
	}

	public function register_admin_menu() {
		add_options_page(
			__( 'Drill Estimate Planner', 'drill-cost-estimate-planner' ),
			__( 'Drill Planner', 'drill-cost-estimate-planner' ),
			'manage_options',
			'dcep-settings',
			array( $this, 'render_admin_page' )
		);
	}

	public function register_settings() {
		register_setting(
			'dcep_settings_group',
			self::OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => self::default_settings(),
			)
		);
	}

	public function enqueue_admin_assets( $hook_suffix ) {
		if ( 'settings_page_dcep-settings' !== $hook_suffix ) {
			return;
		}

		wp_enqueue_script(
			'dcep-admin',
			DCEP_PLUGIN_URL . 'assets/js/admin.js',
			array(),
			DCEP_VERSION,
			true
		);
	}

	public function register_frontend_assets() {
		wp_register_style(
			'dcep-frontend',
			DCEP_PLUGIN_URL . 'assets/css/frontend.css',
			array(),
			DCEP_VERSION
		);

		wp_register_script(
			'dcep-frontend',
			DCEP_PLUGIN_URL . 'assets/js/frontend.js',
			array(),
			DCEP_VERSION,
			true
		);
	}

	public function sanitize_settings( $input ) {
		$defaults = self::default_settings();

		$text = array(
			'planner_title',
			'rates_badge',
			'quote_heading',
			'quote_note',
			'form_heading',
			'button_label',
			'disclaimer',
			'success_message',
			'section_service_label',
			'section_size_label',
			'section_material_label',
			'section_location_label',
			'section_timeline_label',
		);

		$sanitized = array();

		foreach ( $text as $key ) {
			$sanitized[ $key ] = isset( $input[ $key ] ) ? sanitize_text_field( wp_unslash( $input[ $key ] ) ) : $defaults[ $key ];
		}

		$sanitized['services']  = $this->sanitize_collection( $input, 'services', array( 'label', 'base_min', 'base_max', 'note' ) );
		$sanitized['sizes']     = $this->sanitize_collection( $input, 'sizes', array( 'label', 'sqft', 'multiplier' ) );
		$sanitized['materials'] = $this->sanitize_collection( $input, 'materials', array( 'label', 'multiplier' ) );
		$sanitized['locations'] = $this->sanitize_collection( $input, 'locations', array( 'label', 'multiplier' ) );
		$sanitized['timelines'] = $this->sanitize_collection( $input, 'timelines', array( 'label', 'multiplier' ) );

		foreach ( array( 'services', 'sizes', 'materials', 'locations', 'timelines' ) as $collection_key ) {
			if ( empty( $sanitized[ $collection_key ] ) ) {
				$sanitized[ $collection_key ] = $defaults[ $collection_key ];
			}
		}

		return $sanitized;
	}

	private function sanitize_collection( $input, $key, $fields ) {
		$items = array();

		if ( empty( $input[ $key ] ) || ! is_array( $input[ $key ] ) ) {
			return $items;
		}

		foreach ( $input[ $key ] as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}

			$clean = array();

			foreach ( $fields as $field ) {
				$value = isset( $item[ $field ] ) ? wp_unslash( $item[ $field ] ) : '';

				if ( in_array( $field, array( 'base_min', 'base_max', 'sqft', 'multiplier' ), true ) ) {
					$clean[ $field ] = is_numeric( $value ) ? (float) $value : 0;
				} else {
					$clean[ $field ] = sanitize_text_field( $value );
				}
			}

			if ( empty( $clean['label'] ) ) {
				continue;
			}

			$items[] = $clean;
		}

		return array_values( $items );
	}

	public static function default_settings() {
		return array(
			'planner_title'          => 'DRILL COST & BUDGET ESTIMATE PLANNER',
			'rates_badge'            => 'EST. 2026 RATES',
			'quote_heading'          => 'ROUGH SECTOR ESTIMATE RANGE',
			'quote_note'             => 'Based on selected service scope, material, location, and urgency. Final pricing is confirmed after inspection.',
			'form_heading'           => 'LOCK-IN THIS QUOTE INSTANTLY',
			'button_label'           => 'RESERVE FREE SITE INSPECTION',
			'disclaimer'             => 'No credit card required. This establishes your quote ID for follow-up.',
			'success_message'        => 'Thanks. Your request has been submitted and saved in Planner Leads.',
			'section_service_label'  => '1. SELECT CONSTRUCTION SERVICE',
			'section_size_label'     => '2. ROOF/WALL AREA SIZE (SQ. FT.)',
			'section_material_label' => '3. SPECIFIC RESTORATION MATERIAL',
			'section_location_label' => '4. SERVICE AREA / STATE',
			'section_timeline_label' => '5. PROJECT TIMELINE PRIORITY',
			'services'               => array(
				array(
					'label'    => 'Roofing & Re-roofing Services',
					'base_min' => 16200,
					'base_max' => 19800,
					'note'     => 'Popular for full roof replacements and structural renewals.',
				),
				array(
					'label'    => 'Brownstone Facade Restoration',
					'base_min' => 13800,
					'base_max' => 17400,
					'note'     => 'Includes facade cleanup, repair prep, and finish restoration.',
				),
				array(
					'label'    => 'Waterproofing & Silicon Coatings',
					'base_min' => 11200,
					'base_max' => 15100,
					'note'     => 'Designed for leak prevention and weatherproof sealing.',
				),
				array(
					'label'    => 'Brick Pointing & Masonry Repairs',
					'base_min' => 12600,
					'base_max' => 16800,
					'note'     => 'Ideal for brick stabilization and mortar repair work.',
				),
			),
			'sizes'                  => array(
				array(
					'label'      => '500 sqft',
					'sqft'       => 500,
					'multiplier' => 0.65,
				),
				array(
					'label'      => '1000 sqft',
					'sqft'       => 1000,
					'multiplier' => 1,
				),
				array(
					'label'      => '2500 sqft',
					'sqft'       => 2500,
					'multiplier' => 1.85,
				),
				array(
					'label'      => '5000 sqft',
					'sqft'       => 5000,
					'multiplier' => 2.8,
				),
			),
			'materials'              => array(
				array(
					'label'      => 'EPDM Rubber / Flat Roof (Premium Durability)',
					'multiplier' => 1,
				),
				array(
					'label'      => 'TPO Membrane / Reflective Roofing',
					'multiplier' => 1.12,
				),
				array(
					'label'      => 'Synthetic Stucco / EIFS Repair',
					'multiplier' => 0.94,
				),
				array(
					'label'      => 'Brownstone Patch & Sealing Compound',
					'multiplier' => 1.08,
				),
			),
			'locations'              => array(
				array(
					'label'      => 'Brooklyn',
					'multiplier' => 1,
				),
				array(
					'label'      => 'Manhattan',
					'multiplier' => 1.18,
				),
				array(
					'label'      => 'Queens',
					'multiplier' => 0.96,
				),
				array(
					'label'      => 'Staten/Bronx',
					'multiplier' => 0.93,
				),
			),
			'timelines'              => array(
				array(
					'label'      => '2-4 Weeks',
					'multiplier' => 1,
				),
				array(
					'label'      => '24/7 Priority',
					'multiplier' => 1.22,
				),
			),
		);
	}

	public function render_admin_page() {
		$settings = $this->get_settings();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Drill Cost Estimate Planner', 'drill-cost-estimate-planner' ); ?></h1>
			<p><?php esc_html_e( 'Use shortcode [drill_estimate_planner] on any page or post.', 'drill-cost-estimate-planner' ); ?></p>
			<form method="post" action="options.php">
				<?php settings_fields( 'dcep_settings_group' ); ?>

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="dcep-planner-title"><?php esc_html_e( 'Planner Title', 'drill-cost-estimate-planner' ); ?></label></th>
						<td><input id="dcep-planner-title" class="regular-text" type="text" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[planner_title]" value="<?php echo esc_attr( $settings['planner_title'] ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><label for="dcep-rates-badge"><?php esc_html_e( 'Top Right Badge', 'drill-cost-estimate-planner' ); ?></label></th>
						<td><input id="dcep-rates-badge" class="regular-text" type="text" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[rates_badge]" value="<?php echo esc_attr( $settings['rates_badge'] ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><label for="dcep-quote-heading"><?php esc_html_e( 'Estimate Heading', 'drill-cost-estimate-planner' ); ?></label></th>
						<td><input id="dcep-quote-heading" class="regular-text" type="text" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[quote_heading]" value="<?php echo esc_attr( $settings['quote_heading'] ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><label for="dcep-quote-note"><?php esc_html_e( 'Estimate Note', 'drill-cost-estimate-planner' ); ?></label></th>
						<td><input id="dcep-quote-note" class="large-text" type="text" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[quote_note]" value="<?php echo esc_attr( $settings['quote_note'] ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><label for="dcep-form-heading"><?php esc_html_e( 'Form Heading', 'drill-cost-estimate-planner' ); ?></label></th>
						<td><input id="dcep-form-heading" class="regular-text" type="text" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[form_heading]" value="<?php echo esc_attr( $settings['form_heading'] ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><label for="dcep-button-label"><?php esc_html_e( 'Button Label', 'drill-cost-estimate-planner' ); ?></label></th>
						<td><input id="dcep-button-label" class="regular-text" type="text" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[button_label]" value="<?php echo esc_attr( $settings['button_label'] ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><label for="dcep-disclaimer"><?php esc_html_e( 'Disclaimer', 'drill-cost-estimate-planner' ); ?></label></th>
						<td><input id="dcep-disclaimer" class="large-text" type="text" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[disclaimer]" value="<?php echo esc_attr( $settings['disclaimer'] ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><label for="dcep-success-message"><?php esc_html_e( 'Success Message', 'drill-cost-estimate-planner' ); ?></label></th>
						<td><input id="dcep-success-message" class="large-text" type="text" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[success_message]" value="<?php echo esc_attr( $settings['success_message'] ); ?>"></td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Section Labels', 'drill-cost-estimate-planner' ); ?></h2>
				<table class="form-table" role="presentation">
					<?php
					$sections = array(
						'section_service_label'  => __( 'Services', 'drill-cost-estimate-planner' ),
						'section_size_label'     => __( 'Size', 'drill-cost-estimate-planner' ),
						'section_material_label' => __( 'Materials', 'drill-cost-estimate-planner' ),
						'section_location_label' => __( 'Locations / States', 'drill-cost-estimate-planner' ),
						'section_timeline_label' => __( 'Timelines', 'drill-cost-estimate-planner' ),
					);
					foreach ( $sections as $key => $label ) :
						?>
						<tr>
							<th scope="row"><label for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
							<td><input id="<?php echo esc_attr( $key ); ?>" class="regular-text" type="text" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $settings[ $key ] ); ?>"></td>
						</tr>
					<?php endforeach; ?>
				</table>

				<?php
				$this->render_repeater_section(
					__( 'Services', 'drill-cost-estimate-planner' ),
					'services',
					$settings['services'],
					array(
						'label'    => 'Service Label',
						'base_min' => 'Base Min',
						'base_max' => 'Base Max',
						'note'     => 'Service Note',
					)
				);

				$this->render_repeater_section(
					__( 'Size Presets', 'drill-cost-estimate-planner' ),
					'sizes',
					$settings['sizes'],
					array(
						'label'      => 'Label',
						'sqft'       => 'Square Feet',
						'multiplier' => 'Multiplier',
					)
				);

				$this->render_repeater_section(
					__( 'Materials', 'drill-cost-estimate-planner' ),
					'materials',
					$settings['materials'],
					array(
						'label'      => 'Material Label',
						'multiplier' => 'Multiplier',
					)
				);

				$this->render_repeater_section(
					__( 'Locations / States', 'drill-cost-estimate-planner' ),
					'locations',
					$settings['locations'],
					array(
						'label'      => 'Location Label',
						'multiplier' => 'Multiplier',
					)
				);

				$this->render_repeater_section(
					__( 'Timelines', 'drill-cost-estimate-planner' ),
					'timelines',
					$settings['timelines'],
					array(
						'label'      => 'Timeline Label',
						'multiplier' => 'Multiplier',
					)
				);
				?>

				<?php submit_button(); ?>
			</form>
		</div>
		<style>
			.dcep-repeater{margin:24px 0;padding:20px;background:#fff;border:1px solid #dcdcde;border-radius:10px}
			.dcep-repeater-items{display:grid;gap:14px}
			.dcep-repeater-item{padding:16px;border:1px solid #dcdcde;border-radius:8px;background:#f6f7f7}
			.dcep-repeater-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px}
			.dcep-repeater-grid label{display:block;font-weight:600;margin-bottom:6px}
			.dcep-remove-row{margin-top:12px}
			.dcep-add-row{margin-top:14px}
		</style>
		<?php
	}

	private function render_repeater_section( $title, $key, $items, $fields ) {
		?>
		<div class="dcep-repeater" data-repeater="<?php echo esc_attr( $key ); ?>">
			<h2><?php echo esc_html( $title ); ?></h2>
			<div class="dcep-repeater-items">
				<?php foreach ( $items as $index => $item ) : ?>
					<?php $this->render_repeater_item( $key, $fields, $item, $index ); ?>
				<?php endforeach; ?>
			</div>
			<p><button class="button button-secondary dcep-add-row" type="button"><?php esc_html_e( 'Add Item', 'drill-cost-estimate-planner' ); ?></button></p>
			<script type="text/template" class="dcep-template">
				<?php
				ob_start();
				$this->render_repeater_item( $key, $fields, array_fill_keys( array_keys( $fields ), '' ), '__INDEX__' );
				echo trim( ob_get_clean() );
				?>
			</script>
		</div>
		<?php
	}

	private function render_repeater_item( $key, $fields, $item, $index ) {
		?>
		<div class="dcep-repeater-item">
			<div class="dcep-repeater-grid">
				<?php foreach ( $fields as $field_key => $field_label ) : ?>
					<div>
						<label><?php echo esc_html( $field_label ); ?></label>
						<input class="regular-text" type="text" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[<?php echo esc_attr( $key ); ?>][<?php echo esc_attr( $index ); ?>][<?php echo esc_attr( $field_key ); ?>]" value="<?php echo esc_attr( isset( $item[ $field_key ] ) ? $item[ $field_key ] : '' ); ?>">
					</div>
				<?php endforeach; ?>
			</div>
			<button class="button-link-delete dcep-remove-row" type="button"><?php esc_html_e( 'Remove', 'drill-cost-estimate-planner' ); ?></button>
		</div>
		<?php
	}

	public function render_shortcode() {
		$settings = $this->get_settings();
		$services = array_values( $settings['services'] );
		$sizes = array_values( $settings['sizes'] );
		$materials = array_values( $settings['materials'] );
		$locations = array_values( $settings['locations'] );
		$timelines = array_values( $settings['timelines'] );

		wp_enqueue_style( 'dcep-frontend' );
		wp_enqueue_script( 'dcep-frontend' );

		$config = wp_json_encode(
			array(
				'services'  => $services,
				'sizes'     => $sizes,
				'materials' => $materials,
				'locations' => $locations,
				'timelines' => $timelines,
				'currency'  => '$',
				'quoteNote' => $settings['quote_note'],
			)
		);

		$selected = array(
			'service'  => isset( $services[0]['label'] ) ? $services[0]['label'] : '',
			'size'     => isset( $sizes[1]['label'] ) ? $sizes[1]['label'] : ( isset( $sizes[0]['label'] ) ? $sizes[0]['label'] : '' ),
			'material' => isset( $materials[0]['label'] ) ? $materials[0]['label'] : '',
			'location' => isset( $locations[0]['label'] ) ? $locations[0]['label'] : '',
			'timeline' => isset( $timelines[0]['label'] ) ? $timelines[0]['label'] : '',
		);

		$form_action = esc_url( admin_url( 'admin-post.php' ) );
		$current_url = esc_url( $this->current_url() );
		$success     = isset( $_GET['dcep_success'] ) ? sanitize_text_field( wp_unslash( $_GET['dcep_success'] ) ) : '';

		ob_start();
		?>
		<div class="dcep-shell">
			<?php if ( '1' === $success ) : ?>
				<div class="dcep-notice"><?php echo esc_html( $settings['success_message'] ); ?></div>
			<?php endif; ?>
			<div class="dcep-planner" data-dcep-config="<?php echo esc_attr( $config ); ?>">
				<div class="dcep-topbar">
					<div class="dcep-topbar__title"><?php echo esc_html( $settings['planner_title'] ); ?></div>
					<div class="dcep-topbar__badge"><?php echo esc_html( $settings['rates_badge'] ); ?></div>
				</div>
				<div class="dcep-layout">
					<div class="dcep-controls">
						<section class="dcep-section">
							<div class="dcep-section__label"><?php echo esc_html( $settings['section_service_label'] ); ?></div>
							<div class="dcep-card-grid dcep-card-grid--services" data-group="service">
								<?php foreach ( $services as $service ) : ?>
									<button class="dcep-option-card<?php echo $selected['service'] === $service['label'] ? ' is-active' : ''; ?>" type="button" data-role="service" data-value="<?php echo esc_attr( $service['label'] ); ?>">
										<span><?php echo esc_html( $service['label'] ); ?></span>
									</button>
								<?php endforeach; ?>
							</div>
						</section>

						<div class="dcep-two-col">
							<section class="dcep-section">
								<div class="dcep-section__label"><?php echo esc_html( $settings['section_size_label'] ); ?></div>
								<div class="dcep-input-shell">
									<input class="dcep-input dcep-input--readonly" type="text" data-display="sizeInput" value="<?php echo esc_attr( $selected['size'] ); ?>" readonly>
									<span class="dcep-input-tag">SQ FT</span>
								</div>
								<div class="dcep-chip-row" data-group="size">
									<?php foreach ( $sizes as $size ) : ?>
										<button class="dcep-chip<?php echo $selected['size'] === $size['label'] ? ' is-active' : ''; ?>" type="button" data-role="size" data-value="<?php echo esc_attr( $size['label'] ); ?>">
											<?php echo esc_html( $size['label'] ); ?>
										</button>
									<?php endforeach; ?>
								</div>
							</section>

							<section class="dcep-section">
								<div class="dcep-section__label"><?php echo esc_html( $settings['section_material_label'] ); ?></div>
								<div class="dcep-select-shell">
									<select class="dcep-select" data-role="material">
										<?php foreach ( $materials as $material ) : ?>
											<option value="<?php echo esc_attr( $material['label'] ); ?>"<?php selected( $selected['material'], $material['label'] ); ?>><?php echo esc_html( $material['label'] ); ?></option>
										<?php endforeach; ?>
									</select>
								</div>
							</section>
						</div>

						<div class="dcep-two-col">
							<section class="dcep-section">
								<div class="dcep-section__label"><?php echo esc_html( $settings['section_location_label'] ); ?></div>
								<div class="dcep-card-grid dcep-card-grid--compact" data-group="location">
									<?php foreach ( $locations as $location ) : ?>
										<button class="dcep-option-card dcep-option-card--compact<?php echo $selected['location'] === $location['label'] ? ' is-active' : ''; ?>" type="button" data-role="location" data-value="<?php echo esc_attr( $location['label'] ); ?>">
											<span><?php echo esc_html( $location['label'] ); ?></span>
										</button>
									<?php endforeach; ?>
								</div>
							</section>

							<section class="dcep-section">
								<div class="dcep-section__label"><?php echo esc_html( $settings['section_timeline_label'] ); ?></div>
								<div class="dcep-card-grid dcep-card-grid--compact" data-group="timeline">
									<?php foreach ( $timelines as $timeline ) : ?>
										<button class="dcep-option-card dcep-option-card--compact<?php echo $selected['timeline'] === $timeline['label'] ? ' is-active' : ''; ?>" type="button" data-role="timeline" data-value="<?php echo esc_attr( $timeline['label'] ); ?>">
											<span><?php echo esc_html( $timeline['label'] ); ?></span>
										</button>
									<?php endforeach; ?>
								</div>
							</section>
						</div>
					</div>

					<div class="dcep-summary">
						<div class="dcep-summary__label"><?php echo esc_html( $settings['quote_heading'] ); ?></div>
						<div class="dcep-estimate">
							<span data-display="minEstimate">$0</span>
							<span class="dcep-estimate__dash">-</span>
							<span data-display="maxEstimate">$0</span>
						</div>
						<p class="dcep-summary__note" data-display="serviceNote"><?php echo esc_html( $settings['quote_note'] ); ?></p>

						<form class="dcep-form" method="post" action="<?php echo $form_action; ?>">
							<h3><?php echo esc_html( $settings['form_heading'] ); ?></h3>
							<input type="hidden" name="action" value="dcep_submit_lead">
							<input type="hidden" name="redirect_to" value="<?php echo $current_url; ?>">
							<?php wp_nonce_field( 'dcep_submit_lead', 'dcep_nonce' ); ?>
							<input type="hidden" name="planner_selection[service]" value="<?php echo esc_attr( $selected['service'] ); ?>" data-hidden-field="service">
							<input type="hidden" name="planner_selection[size]" value="<?php echo esc_attr( $selected['size'] ); ?>" data-hidden-field="size">
							<input type="hidden" name="planner_selection[material]" value="<?php echo esc_attr( $selected['material'] ); ?>" data-hidden-field="material">
							<input type="hidden" name="planner_selection[location]" value="<?php echo esc_attr( $selected['location'] ); ?>" data-hidden-field="location">
							<input type="hidden" name="planner_selection[timeline]" value="<?php echo esc_attr( $selected['timeline'] ); ?>" data-hidden-field="timeline">
							<input type="hidden" name="planner_selection[min_estimate]" value="" data-hidden-field="min_estimate">
							<input type="hidden" name="planner_selection[max_estimate]" value="" data-hidden-field="max_estimate">
							<input class="dcep-field" type="text" name="lead_name" placeholder="Your Full Name" required>
							<div class="dcep-form__row">
								<input class="dcep-field" type="tel" name="lead_phone" placeholder="Phone (e.g. 718...)" required>
								<input class="dcep-field" type="email" name="lead_email" placeholder="Email Address" required>
							</div>
							<button class="dcep-submit" type="submit"><?php echo esc_html( $settings['button_label'] ); ?></button>
							<p class="dcep-disclaimer"><?php echo esc_html( $settings['disclaimer'] ); ?></p>
						</form>
					</div>
				</div>
			</div>
		</div>
		<?php

		return ob_get_clean();
	}

	public function handle_form_submission() {
		if ( ! isset( $_POST['dcep_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dcep_nonce'] ) ), 'dcep_submit_lead' ) ) {
			wp_die( esc_html__( 'Invalid submission.', 'drill-cost-estimate-planner' ) );
		}

		$name     = isset( $_POST['lead_name'] ) ? sanitize_text_field( wp_unslash( $_POST['lead_name'] ) ) : '';
		$phone    = isset( $_POST['lead_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['lead_phone'] ) ) : '';
		$email    = isset( $_POST['lead_email'] ) ? sanitize_email( wp_unslash( $_POST['lead_email'] ) ) : '';
		$redirect = isset( $_POST['redirect_to'] ) ? esc_url_raw( wp_unslash( $_POST['redirect_to'] ) ) : home_url( '/' );

		$selection = array();
		if ( isset( $_POST['planner_selection'] ) && is_array( $_POST['planner_selection'] ) ) {
			foreach ( wp_unslash( $_POST['planner_selection'] ) as $key => $value ) {
				$selection[ sanitize_key( $key ) ] = sanitize_text_field( $value );
			}
		}

		$post_id = wp_insert_post(
			array(
				'post_type'   => 'dcep_lead',
				'post_status' => 'publish',
				'post_title'  => $name ? $name . ' - ' . current_time( 'mysql' ) : 'Planner Lead - ' . current_time( 'mysql' ),
			)
		);

		if ( $post_id && ! is_wp_error( $post_id ) ) {
			update_post_meta( $post_id, 'lead_name', $name );
			update_post_meta( $post_id, 'lead_phone', $phone );
			update_post_meta( $post_id, 'lead_email', $email );
			update_post_meta( $post_id, 'planner_selection', $selection );
		}

		wp_safe_redirect( add_query_arg( 'dcep_success', '1', $redirect ) );
		exit;
	}

	private function get_settings() {
		$settings = get_option( self::OPTION_KEY, array() );

		return wp_parse_args( $settings, self::default_settings() );
	}

	private function current_url() {
		$scheme = is_ssl() ? 'https://' : 'http://';
		$host   = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';
		$uri    = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/';

		return $scheme . $host . $uri;
	}
}
