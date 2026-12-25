<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'AryaSutra_Content' ) ) {

class AryaSutra_Content {

	private $core;

	public function __construct( AryaSutra_Core $core ) {
		$this->core = $core;
	}

	public function init() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	public function register_routes() {
		register_rest_route( 'aryasutra/v1', '/admin-chat', array( 'methods' => 'POST', 'callback' => array( $this, 'handle_admin_chat' ), 'permission_callback' => function () { return current_user_can( 'edit_posts' ); } ) );
		register_rest_route( 'aryasutra/v1', '/generate-post', array( 'methods' => 'POST', 'callback' => array( $this, 'handle_generate_post' ), 'permission_callback' => function () { return current_user_can( 'edit_posts' ); } ) );
		register_rest_route( 'aryasutra/v1', '/test-connection', array( 'methods' => 'POST', 'callback' => array( $this, 'handle_test_connection' ), 'permission_callback' => function () { return current_user_can( 'manage_options' ); } ) );
	}

	private function validate_provider_param( $provider ) {
		$provider = sanitize_key( (string) $provider );
		if ( '' === $provider ) { return ''; }
		$providers = $this->core->get_providers();
		return isset( $providers[ $provider ] ) ? $provider : new WP_Error( 'aryasutra_invalid_provider', __( 'Invalid AI provider specified.', 'aryasutra-ai' ), array( 'status' => 400 ) );
	}

	public function handle_test_connection( WP_REST_Request $request ) {
		$provider = $this->validate_provider_param( $request->get_param( 'provider' ) );
		if ( is_wp_error( $provider ) ) { return $provider; }
		$res = $this->core->chat( array( array( 'role' => 'user', 'content' => 'Reply with exactly: OK' ) ), 'You are a connectivity test. Reply with OK.', $provider, 'test' );
		if ( is_wp_error( $res ) ) { return new WP_Error( $res->get_error_code(), $res->get_error_message(), array( 'status' => 502 ) ); }
		return rest_ensure_response( array( 'ok' => true, 'provider' => $res['provider'], 'model' => $res['model'], 'tokens' => array_key_exists( 'tokens', $res ) ? $res['tokens'] : null, 'reply' => $res['reply'] ) );
	}

	public function handle_admin_chat( WP_REST_Request $request ) {
		if ( strlen( (string) $request->get_body() ) > 65536 ) {
			return new WP_Error( 'aryasutra_payload_large', __( 'Request payload is too large.', 'aryasutra-ai' ), array( 'status' => 413 ) );
		}
		$messages = $request->get_param( 'messages' );
		$provider = $this->validate_provider_param( $request->get_param( 'provider' ) );
		if ( is_wp_error( $provider ) ) { return $provider; }
		if ( ! is_array( $messages ) || empty( $messages ) ) { return new WP_Error( 'aryasutra_empty', __( 'Prompt is required.', 'aryasutra-ai' ), array( 'status' => 400 ) ); }
		$clean = array();
		foreach ( array_slice( $messages, -15 ) as $m ) {
			if ( ! is_array( $m ) || ! isset( $m['content'] ) ) { continue; }
			$txt = trim( sanitize_textarea_field( (string) $m['content'] ) );
			if ( '' === $txt ) { continue; }
			$txt     = function_exists( 'mb_substr' ) ? mb_substr( $txt, 0, 4000 ) : substr( $txt, 0, 4000 );
			$clean[] = array( 'role' => ( isset( $m['role'] ) && 'assistant' === $m['role'] ) ? 'assistant' : 'user', 'content' => $txt );
		}
		if ( empty( $clean ) ) { return new WP_Error( 'aryasutra_empty', __( 'Prompt is required.', 'aryasutra-ai' ), array( 'status' => 400 ) ); }
		$last = end( $clean );
		if ( 'user' !== $last['role'] ) { return new WP_Error( 'aryasutra_invalid_turn', __( 'The final message must be from the user.', 'aryasutra-ai' ), array( 'status' => 400 ) ); }
		$res = $this->core->chat( $clean, __( 'You are AryaSutra Workspace, a helpful WordPress editorial and technical assistant.', 'aryasutra-ai' ), $provider, 'workspace' );
		if ( is_wp_error( $res ) ) { return new WP_Error( $res->get_error_code(), $res->get_error_message(), array( 'status' => 502 ) ); }
		return rest_ensure_response( $res );
	}

	public function handle_generate_post( WP_REST_Request $request ) {
		$topic    = trim( sanitize_text_field( (string) $request->get_param( 'topic' ) ) );
		$tone     = trim( sanitize_text_field( (string) $request->get_param( 'tone' ) ) );
		$provider = $this->validate_provider_param( $request->get_param( 'provider' ) );
		$save     = (bool) $request->get_param( 'save_draft' );

		if ( is_wp_error( $provider ) ) { return $provider; }
		if ( '' === $topic ) { return new WP_Error( 'aryasutra_topic', __( 'Topic is required.', 'aryasutra-ai' ), array( 'status' => 400 ) ); }
		$topic = function_exists( 'mb_substr' ) ? mb_substr( $topic, 0, 300 ) : substr( $topic, 0, 300 );
		$tone  = function_exists( 'mb_substr' ) ? mb_substr( $tone, 0, 120 ) : substr( $tone, 0, 120 );

		$prompt = sprintf( 'Write a well-structured WordPress blog post about "%s" in a %s tone. Use clean HTML headings (<h2>, <h3>) and paragraphs (<p>). Do not wrap in markdown code fences.', $topic, '' !== $tone ? $tone : 'helpful, clear' );
		$res    = $this->core->chat( array( array( 'role' => 'user', 'content' => $prompt ) ), '', $provider, 'studio' );
		if ( is_wp_error( $res ) ) { return new WP_Error( $res->get_error_code(), $res->get_error_message(), array( 'status' => 502 ) ); }

		$safe_html = wp_kses_post( (string) $res['reply'] );
		$draft_id  = 0;
		$edit_link = '';
		if ( $save ) {
			$pto = get_post_type_object( 'post' );
			if ( ! $pto || empty( $pto->cap->create_posts ) || ! current_user_can( $pto->cap->create_posts ) ) {
				return new WP_Error( 'aryasutra_draft_cap', __( 'Insufficient permissions to create draft posts.', 'aryasutra-ai' ), array( 'status' => 403 ) );
			}
			$inserted = wp_insert_post( array( 'post_title' => $topic, 'post_content' => $safe_html, 'post_status' => 'draft', 'post_type' => 'post', 'post_author' => get_current_user_id() ), true );
			if ( is_wp_error( $inserted ) ) { return new WP_Error( 'aryasutra_draft_err', $inserted->get_error_message(), array( 'status' => 500 ) ); }
			$draft_id = (int) $inserted;
			if ( $draft_id > 0 && current_user_can( 'edit_post', $draft_id ) ) { $edit_link = (string) get_edit_post_link( $draft_id, 'raw' ); }
		}
		return rest_ensure_response( array( 'content' => $safe_html, 'draft_id' => $draft_id, 'edit_link' => $edit_link ) );
	}
}

}
