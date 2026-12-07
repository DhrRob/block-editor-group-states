<?php
/**
 * Adds native interaction-state controls to individual Group blocks.
 *
 * @package iBrains
 */

namespace iBrains\IMP\Group_States;

defined( 'ABSPATH' ) || exit;

const ASSET_ACTION   = 'ibrains_imp_group_states_editor';
const STATE_SUFFIXES = array(
	':hover'         => ':hover',
	':focus'         => ':focus-within',
	':focus-visible' => ':is(:focus-visible,:has(:focus-visible))',
	':active'        => ':active',
);
const GAP_MARGINS    = ':is(.is-layout-flow,.is-layout-constrained) > * + *';
const GAP_LAYOUTS    = ':is(.is-layout-flex,.is-layout-grid)';
const ELEMENT_STYLES = array( 'button', 'heading', 'link' );

// Use core directly if it gains native Group states.
if ( ! function_exists( 'wp_get_block_state_style_rules' ) || isset( \WP_Theme_JSON::VALID_BLOCK_PSEUDO_SELECTORS['core/group'] ) ) {
	return;
}

/**
 * Redirect the native editor handle to the extended bundle on block editor screens.
 *
 * @param string $src    Script source URL.
 * @param string $handle Script handle.
 * @return string Script source URL.
 */
function editor_script_src( $src, $handle ) {
	if ( 'wp-block-editor' !== $handle || ! is_user_logged_in() ) {
		return $src;
	}

	// Leave other distributions of the script, such as Gutenberg's, alone.
	$path = wp_parse_url( $src, PHP_URL_PATH );
	if ( ! is_string( $path ) || ! preg_match( '~/wp-includes/js/dist/block-editor(\.min)?\.js$~D', $path, $matches ) ) {
		return $src;
	}

	$debug = empty( $matches[1] );
	$file  = core_editor_script_path( $debug );
	if ( ! is_readable( $file ) ) {
		return $src;
	}

	return add_query_arg(
		array(
			'action' => ASSET_ACTION,
			'debug'  => (int) $debug,
			'ver'    => md5( $src . filemtime( $file ) . filemtime( __FILE__ ) . filemtime( __DIR__ . '/editor.js' ) ),
		),
		admin_url( 'admin-ajax.php' )
	);
}
add_action(
	'enqueue_block_editor_assets',
	static function () {
		add_filter( 'script_loader_src', __NAMESPACE__ . '\editor_script_src', 10, 2 );
	}
);

/**
 * Get the path to one of the two fixed core builds.
 *
 * @param bool $debug Whether to use the unminified build.
 * @return string Absolute path.
 */
function core_editor_script_path( $debug ) {
	return ABSPATH . WPINC . '/js/dist/block-editor' . ( $debug ? '' : '.min' ) . '.js';
}

/**
 * Add Group to the two private allowlists and extend the state CSS compiler.
 *
 * Both editor builds put Button first and Navigation Link second in these
 * lists. Match their values so minifier changes in variable names are harmless.
 * If any expected structure changes, serve the original bundle.
 *
 * @param string $source Core script source.
 * @return string Editor script source.
 */
function extend_editor_script( $source ) {
	$allowlist = '~\{\s*("core/button"\s*:\s*\[\s*":hover"\s*,\s*":focus"\s*,\s*":focus-visible"\s*,\s*":active"\s*\])\s*,\s*"core/navigation-link"\s*:~';
	$script    = preg_replace_callback(
		$allowlist,
		static function ( $entry ) {
			$button = $entry[1];
			$group  = str_replace( 'core/button', 'core/group', $button );
			return str_replace( $button, "$button,$group", $entry[0] );
		},
		$source,
		-1,
		$allowlists
	);
	if ( 2 !== $allowlists ) {
		return $source;
	}

	// Identify the compiler by its option names in both the debug and minified builds.
	$compiler = '~function\s+([\w$]+)\(([\w$]+),\s*([\w$]+)\)\s*\{\s*(?:const|let)\s*\{\s*name\s*(?::\s*[\w$]+)?\s*,\s*baseSelector\s*(?::\s*[\w$]+)?\s*,\s*state\s*(?::\s*[\w$]+)?\s*=\s*""\s*\}\s*=\s*\3\b~';
	if ( 1 !== preg_match_all( $compiler, $script, $matches, PREG_SET_ORDER ) ) {
		return $source;
	}

	list( $declaration, $name, $style_arg, $options_arg ) = $matches[0];
	$preview = '~(return\s+' . preg_quote( $name, '~' ) . '\([\w$]+,\s*\{\s*)(name(?:\s*:\s*[\w$]+)?\s*,\s*baseSelector\s*:\s*`\[data-block="\$\{[\w$]+\}"\]`)~';
	$script  = preg_replace( $preview, '${1}ibrainsGroupPreview:true,${2}', $script, -1, $previews );
	if ( 1 !== $previews ) {
		return $source;
	}

	$extension = file_get_contents( __DIR__ . '/editor.js' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reads a bundled local asset.
	if ( false === $extension ) {
		return $source;
	}

	$config  = wp_json_encode(
		array(
			'states'     => STATE_SUFFIXES,
			'elements'   => array_intersect_key( \WP_Theme_JSON::ELEMENTS, array_flip( ELEMENT_STYLES ) ),
			'gapLayouts' => GAP_LAYOUTS,
			'gapMargins' => GAP_MARGINS,
		)
	);
	$wrapper = "function $name($style_arg,$options_arg){return ibrainsGroupStateCSS($style_arg,$options_arg,ibrainsCoreStateCSS,$config);}";
	$core    = str_replace( "function $name(", 'function ibrainsCoreStateCSS(', $declaration );

	return str_replace( $declaration, $extension . "\n" . $wrapper . $core, $script );
}

/**
 * Serve the modified core script to authenticated editors as a cacheable asset.
 */
function serve_editor_script() {
	$debug = isset( $_GET['debug'] ) && '1' === $_GET['debug']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only request selects a fixed script.
	$file  = core_editor_script_path( $debug );
	if ( ! is_readable( $file ) ) {
		status_header( 404 );
		exit;
	}

	$source = file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reads a fixed local core asset.
	if ( false === $source ) {
		status_header( 404 );
		exit;
	}

	header( 'Content-Type: application/javascript; charset=UTF-8' );
	header( 'Cache-Control: private, max-age=86400' );
	echo extend_editor_script( $source ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JavaScript sourced only from installed files.
	exit;
}
add_action( 'wp_ajax_' . ASSET_ACTION, __NAMESPACE__ . '\serve_editor_script' );

/**
 * Collect rules for descendant element colors and Group block spacing.
 *
 * @param array       $rules Rules to append to.
 * @param array       $style State styles.
 * @param string      $state CSS state selector suffix.
 * @param string|null $query Optional media query.
 */
function add_group_specific_rules( &$rules, $style, $state, $query ) {
	$root = '.wp-block-group' . $state;
	if ( ! empty( $style['elements'] ) && is_array( $style['elements'] ) ) {
		$selectors = wp_get_block_state_element_selectors( $root );
		foreach ( ELEMENT_STYLES as $element ) {
			$element_style = $style['elements'][ $element ] ?? array();
			wp_add_block_state_style_rule( $rules, '', $selectors[ $element ], $element_style, $query );
			if ( 'link' === $element ) {
				wp_add_block_state_style_rule( $rules, ':hover', $selectors['link'], $element_style[':hover'] ?? array(), $query );
			}
		}
	}

	$gap = $style['spacing']['blockGap'] ?? null;
	$row = is_array( $gap ) ? ( $gap['top'] ?? null ) : $gap;
	$col = is_array( $gap ) ? ( $gap['left'] ?? null ) : $gap;
	foreach ( array( 'row-gap' => $row, 'column-gap' => $col ) as $property => $value ) {
		if ( ! is_string( $value ) && ! is_numeric( $value ) ) {
			continue;
		}

		$value   = wp_normalize_state_preset_vars( (string) $value );
		$rules[] = array(
			'state'        => '',
			'selector'     => $root . GAP_LAYOUTS,
			'declarations' => array( $property => $value ),
			'rules_group'  => $query,
		);
		if ( 'row-gap' === $property ) {
			$rules[] = array(
				'state'        => '',
				'selector'     => $root . GAP_MARGINS,
				'declarations' => array( 'margin-block-start' => $value ),
				'rules_group'  => $query,
			);
		}
	}
}

/**
 * Render Group's saved style states through the core style engine.
 *
 * @param string    $content Rendered block HTML.
 * @param array     $block   Parsed block.
 * @param \WP_Block $instance Block instance.
 * @return string Rendered block HTML.
 */
function render_group_states( $content, $block, $instance ) {
	$style = $block['attrs']['style'] ?? null;
	if ( '' === $content || ! is_array( $style ) ) {
		return $content;
	}

	$rules          = array();
	$custom_css     = array();
	$has_custom_css = function_exists( 'wp_process_custom_css_state_entries' ) && block_has_support( $instance->block_type, 'customCSS', true );
	$queries        = array( '' => null );
	if ( isset( $style['@tablet'] ) || isset( $style['@mobile'] ) ) {
		$queries += \WP_Theme_JSON::get_viewport_media_queries( wp_get_global_settings( array( 'viewport' ) ) );
	}
	foreach ( $queries as $viewport => $query ) {
		$viewport_style = '' === $viewport ? $style : $style[ $viewport ] ?? array();
		foreach ( STATE_SUFFIXES as $state => $suffix ) {
			$state_style = $viewport_style[ $state ] ?? null;
			if ( ! is_array( $state_style ) || ! $state_style ) {
				continue;
			}

			$rules = array_merge( $rules, wp_get_block_state_style_rules( array( $suffix => $state_style ), $instance->block_type, $query ) );
			add_group_specific_rules( $rules, $state_style, $suffix, $query );
			if ( $has_custom_css && wp_custom_css_has_value( $state_style ) ) {
				$custom_css[] = array(
					'css'         => $state_style['css'],
					'pseudo'      => $suffix,
					'media_query' => $query,
				);
			}
		}
	}
	if ( ! $rules && ! $custom_css ) {
		return $content;
	}

	$class = wp_get_block_state_unique_class( 'core/group', array_merge( $rules, $custom_css ) );
	$html  = new \WP_HTML_Tag_Processor( $content );
	if ( ! $html->next_tag() ) {
		return $content;
	}

	$style_rules = array();
	foreach ( $rules as $rule ) {
		$selector     = wp_build_state_selector( ".$class", $rule['selector'], $rule['state'] );
		$declarations = new \WP_Style_Engine_CSS_Declarations();
		foreach ( wp_get_state_declarations_with_background_resets( $rule['declarations'] ) as $property => $value ) {
			$declarations->add_declaration( $property, $value, array( 'important' => true ) );
		}
		$style_rules[] = array(
			'selector'     => $selector,
			'declarations' => $declarations,
			'rules_group'  => $rule['rules_group'] ?? null,
		);

		$fallbacks = array_diff_key( wp_get_state_declarations_with_fallback_border_styles( $rule['declarations'] ), $rule['declarations'] );
		if ( $fallbacks ) {
			$style_rules[] = array(
				'selector'     => $selector,
				'declarations' => $fallbacks,
				'rules_group'  => $rule['rules_group'] ?? null,
			);
		}
	}

	$css              = wp_style_engine_get_stylesheet_from_css_rules( $style_rules, array( 'context' => 'block-supports' ) );
	$state_custom_css = $custom_css ? wp_process_custom_css_state_entries( $custom_css, ".$class" ) : '';
	if ( '' !== $state_custom_css ) {
		// Share the handle and validation that core uses for block custom CSS.
		$handle = 'wp-block-custom-css';
		if ( ! wp_style_is( $handle, 'registered' ) ) {
			// phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Inline-only handle used by core.
			wp_register_style( $handle, false, array( 'wp-block-library', 'global-styles' ) );
		}
		$registered_css = (array) wp_styles()->get_data( $handle, 'after' );
		if ( ! in_array( $state_custom_css, $registered_css, true ) ) {
			wp_add_inline_style( $handle, $state_custom_css );
		}
		wp_enqueue_style( $handle );
	}
	if ( $css || $state_custom_css ) {
		$html->add_class( $class );
	}
	return $html->get_updated_html();
}
add_filter( 'render_block_core/group', __NAMESPACE__ . '\render_group_states', 10, 3 );
