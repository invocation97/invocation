<?php
/**
 * Invocation admin page: the Site Brief editor + AI setup guidance.
 *
 * @package Invocation
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const INVOCATION_ADMIN_SLUG = 'invocation';

/**
 * Register the top-level Invocation admin menu.
 */
add_action(
	'admin_menu',
	static function (): void {
		add_menu_page(
			__( 'Invocation', 'invocation' ),
			__( 'Invocation', 'invocation' ),
			'manage_options',
			INVOCATION_ADMIN_SLUG,
			'invocation_render_admin_page',
			'dashicons-layout',
			59
		);
	}
);

/**
 * Add a "Settings" link to the plugin's row on the Plugins screen.
 */
add_filter(
	'plugin_action_links_' . plugin_basename( INVOCATION_FILE ),
	static function ( array $links ): array {
		$settings = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=' . INVOCATION_ADMIN_SLUG ) ),
			esc_html__( 'Settings', 'invocation' )
		);
		array_unshift( $links, $settings );
		return $links;
	}
);

/**
 * Enqueue the admin React app on the Invocation page.
 */
add_action(
	'admin_enqueue_scripts',
	static function ( string $hook ): void {
		if ( 'toplevel_page_' . INVOCATION_ADMIN_SLUG !== $hook ) {
			return;
		}
		$asset_path = INVOCATION_DIR . 'build/admin.asset.php';
		if ( ! file_exists( $asset_path ) ) {
			return;
		}
		$asset = require $asset_path;
		wp_enqueue_script(
			'invocation-admin',
			INVOCATION_URL . 'build/admin.js',
			$asset['dependencies'] ?? array(),
			$asset['version'] ?? INVOCATION_VERSION,
			true
		);
		wp_set_script_translations( 'invocation-admin', 'invocation' );
		wp_enqueue_style( 'wp-components' );
	}
);

/**
 * Render the Invocation admin page: an AI-setup callout plus the React app mount.
 */
function invocation_render_admin_page(): void {
	$ai_plugin_url  = admin_url( 'plugin-install.php?tab=plugin-information&plugin=ai' );
	$connectors_url = admin_url( 'options-connectors.php' );
	?>
	<div class="wrap">
		<div class="notice notice-info inline" style="margin: 16px 0; padding: 12px 16px;">
			<p style="margin: 0 0 8px;">
				<strong><?php esc_html_e( 'Set up AI', 'invocation' ); ?></strong>
				&mdash; <?php esc_html_e( 'On-site generation runs through your own AI provider. Install the official WordPress AI plugin, then open Connectors to add a provider (OpenAI, Anthropic, or Google) and your API key.', 'invocation' ); ?>
			</p>
			<p style="margin: 0;">
				<a class="button button-secondary" href="<?php echo esc_url( $ai_plugin_url ); ?>"><?php esc_html_e( 'Install the AI plugin', 'invocation' ); ?></a>
				<a class="button button-secondary" href="<?php echo esc_url( $connectors_url ); ?>"><?php esc_html_e( 'Open Connectors', 'invocation' ); ?></a>
			</p>
		</div>
		<?php invocation_render_connect_panel(); ?>
		<div id="invocation-admin-root"></div>
	</div>
	<?php
}

/**
 * Render the "Connect to Claude Code" panel: the MCP endpoint URL, a native
 * Application Password authorization link, and a copy-ready sites.json snippet
 * for the Invocation Claude Code plugin.
 */
function invocation_render_connect_panel(): void {
	$endpoint = rest_url( 'invocation/mcp' );
	$user     = wp_get_current_user();
	$username = $user->exists() ? $user->user_login : 'your-wp-username';

	// A stable, recognizable name for the generated Application Password.
	$app_name      = __( 'Claude Code — Invocation', 'invocation' );
	$authorize_url = add_query_arg(
		'app_name',
		rawurlencode( $app_name ),
		admin_url( 'authorize-application.php' )
	);

	// The copy-ready registry entry. The password stays a placeholder — it is
	// shown once, on the authorization screen, and pasted by the user.
	$snippet = sprintf(
		"{\n  \"%s\": {\n    \"url\": \"%s\",\n    \"user\": \"%s\",\n    \"appPassword\": \"xxxx xxxx xxxx xxxx xxxx xxxx\"\n  }\n}",
		'my-site',
		$endpoint,
		$username
	);

	$readme_url = 'https://github.com/invocation97/invocation/tree/main/clients/claude-code';
	?>
	<div class="card" style="max-width: none; margin: 16px 0; padding: 4px 16px 16px;">
		<h2 style="margin-top: 12px;"><?php esc_html_e( 'Connect to Claude Code', 'invocation' ); ?></h2>
		<p style="margin: 0 0 12px; max-width: 46rem;">
			<?php esc_html_e( 'Drive this site from Claude Code — generate, fill, and refine on-theme layouts over MCP. Install the Invocation plugin in Claude Code, then register this site.', 'invocation' ); ?>
		</p>

		<p style="margin: 0 0 4px;"><strong><?php esc_html_e( '1. Install the plugin in Claude Code', 'invocation' ); ?></strong></p>
		<pre style="background:#f6f7f7; padding:10px 12px; margin:0 0 16px; overflow:auto;"><code>/plugin marketplace add invocation97/invocation
/plugin install invocation@invocation</code></pre>

		<p style="margin: 0 0 4px;"><strong><?php esc_html_e( '2. Create an Application Password', 'invocation' ); ?></strong></p>
		<?php if ( wp_is_application_passwords_available() ) : ?>
			<p style="margin: 0 0 8px;">
				<a class="button button-primary" href="<?php echo esc_url( $authorize_url ); ?>">
					<?php esc_html_e( 'Authorize Claude Code', 'invocation' ); ?>
				</a>
				<span class="description" style="margin-left: 8px;">
					<?php esc_html_e( 'Opens the WordPress authorization screen. Approve it, then copy the generated password — it is shown only once.', 'invocation' ); ?>
				</span>
			</p>
		<?php else : ?>
			<p class="notice notice-warning inline" style="margin: 0 0 12px; padding: 8px 12px;">
				<?php esc_html_e( 'Application Passwords are unavailable on this site. They require HTTPS (or a recognized local environment). Enable HTTPS, then reload this page.', 'invocation' ); ?>
			</p>
		<?php endif; ?>

		<p style="margin: 12px 0 4px;"><strong><?php esc_html_e( '3. Register this site', 'invocation' ); ?></strong></p>
		<p style="margin: 0 0 8px; max-width: 46rem;">
			<?php
			printf(
				/* translators: %s: the /invocation:connect command name. */
				esc_html__( 'In Claude Code, run %s and paste the password when asked — it writes the entry below for you. Or add it manually to ~/.config/invocation/sites.json:', 'invocation' ),
				'<code>/invocation:connect</code>'
			);
			?>
		</p>
		<textarea class="invocation-connect-snippet" readonly rows="7" style="width:100%; max-width:46rem; font-family:monospace; font-size:12px;"><?php echo esc_textarea( $snippet ); ?></textarea>
		<p style="margin: 6px 0 0;">
			<button type="button" class="button button-secondary invocation-copy" data-copy-target=".invocation-connect-snippet">
				<?php esc_html_e( 'Copy snippet', 'invocation' ); ?>
			</button>
			<a class="button button-link" href="<?php echo esc_url( $readme_url ); ?>" target="_blank" rel="noopener noreferrer">
				<?php esc_html_e( 'Full connection guide', 'invocation' ); ?>
			</a>
		</p>
		<p class="description" style="margin: 10px 0 0; max-width: 46rem;">
			<?php esc_html_e( 'The "my-site" key is the name you will use in conversation ("build a pricing page on my-site"). Change it to anything memorable. This file holds credentials — keep it out of version control.', 'invocation' ); ?>
		</p>
	</div>
	<?php
}
