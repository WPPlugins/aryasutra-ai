<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'AryaSutra_MCP' ) ) {

class AryaSutra_MCP {

	const PROTOCOL_VERSIONS = array( '2025-11-25', '2025-03-26', '2024-11-05' );
	const DEFAULT_PROTOCOL  = '2025-11-25';
	const MAX_BODY_BYTES    = 131072; // 128 KB.

	private $core;

	public function __construct( AryaSutra_Core $core ) {
		$this->core = $core;
	}

	public function init() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	public function register_routes() {
		register_rest_route(
			'aryasutra/v1',
			'/mcp',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'handle_mcp' ),
				'permission_callback' => array( $this, 'check_mcp_permission' ),
			)
		);
	}

	public function check_mcp_permission() {
		$settings = $this->core->get_settings();
		if ( empty( $settings['mcp_enabled'] ) ) {
			return new WP_Error( 'aryasutra_mcp_disabled', __( 'MCP server is disabled.', 'aryasutra-ai' ), array( 'status' => 403 ) );
		}
		if ( ! is_user_logged_in() ) {
			return new WP_Error( 'aryasutra_mcp_unauthorized', __( 'Authentication required. Use a WordPress Application Password.', 'aryasutra-ai' ), array( 'status' => 401 ) );
		}
		if ( current_user_can( 'manage_options' ) ) {
			return true;
		}
		if ( ! empty( $settings['mcp_editor_access'] ) && current_user_can( 'edit_others_posts' ) ) {
			return true;
		}
		return new WP_Error( 'aryasutra_mcp_forbidden', __( 'Your WordPress account does not have permission to access the MCP server.', 'aryasutra-ai' ), array( 'status' => 403 ) );
	}

	public function get_tool_capabilities() {
		return array(
			'get_site_info'   => array( 'cap' => 'read',              'mode' => 'read' ),
			'get_post_types'  => array( 'cap' => 'read',              'mode' => 'read' ),
			'list_posts'      => array( 'cap' => 'edit_posts',        'mode' => 'read' ),
			'search_posts'    => array( 'cap' => 'edit_posts',        'mode' => 'read' ),
			'get_post'        => array( 'cap' => 'edit_posts',        'mode' => 'read' ),
			'create_post'     => array( 'cap' => 'edit_posts',        'mode' => 'write' ),
			'update_post'     => array( 'cap' => 'edit_posts',        'mode' => 'write' ),
			'update_seo_meta' => array( 'cap' => 'edit_posts',        'mode' => 'write' ),
			'list_categories' => array( 'cap' => 'read',              'mode' => 'read' ),
			'list_tags'       => array( 'cap' => 'read',              'mode' => 'read' ),
			'list_media'      => array( 'cap' => 'upload_files',      'mode' => 'read' ),
			'list_comments'   => array( 'cap' => 'moderate_comments', 'mode' => 'read' ),
		);
	}

	public function can_use_tool( $tool_name ) {
		$caps = $this->get_tool_capabilities();
		return isset( $caps[ $tool_name ] ) && is_user_logged_in() && current_user_can( $caps[ $tool_name ]['cap'] );
	}

	public static function detect_active_seo_plugin() {
		if ( defined( 'ARYA_SEO_PRO_VERSION' ) || class_exists( 'RankMath' ) || defined( 'RANK_MATH_VERSION' ) ) {
			return array(
				'slug'      => defined( 'ARYA_SEO_PRO_VERSION' ) ? 'arya_seo_pro' : 'rank_math',
				'label'     => defined( 'ARYA_SEO_PRO_VERSION' ) ? 'Arya SEO Pro / Rank Math' : 'Rank Math SEO',
				'title_key' => 'rank_math_title',
				'desc_key'  => 'rank_math_description',
			);
		}
		if ( defined( 'WPSEO_VERSION' ) ) {
			return array( 'slug' => 'yoast', 'label' => 'Yoast SEO', 'title_key' => '_yoast_wpseo_title', 'desc_key' => '_yoast_wpseo_metadesc' );
		}
		if ( defined( 'AIOSEO_VERSION' ) ) {
			return array( 'slug' => 'aioseo', 'label' => 'All in One SEO', 'title_key' => '_aioseo_title', 'desc_key' => '_aioseo_description' );
		}
		if ( defined( 'SEOPRESS_VERSION' ) ) {
			return array( 'slug' => 'seopress', 'label' => 'SEOPress', 'title_key' => '_seopress_titles_title', 'desc_key' => '_seopress_titles_desc' );
		}
		if ( defined( 'SLIM_SEO_VER' ) ) {
			return array( 'slug' => 'slim_seo', 'label' => 'Slim SEO', 'title_key' => 'slim_seo', 'desc_key' => 'slim_seo', 'array_key' => true );
		}
		if ( defined( 'THE_SEO_FRAMEWORK_VERSION' ) ) {
			return array( 'slug' => 'tsf', 'label' => 'The SEO Framework', 'title_key' => '_genesis_title', 'desc_key' => '_genesis_description' );
		}
		return null;
	}

	private function get_permitted_post_types() {
		$public = get_post_types( array( 'public' => true ), 'names' );
		unset( $public['attachment'] );
		return (array) apply_filters( 'aryasutra_mcp_allowed_post_types', array_values( $public ) );
	}

	private function can_read_post_object( $post ) {
		if ( ! ( $post instanceof WP_Post ) ) {
			return false;
		}
		if ( in_array( $post->post_status, array( 'trash', 'auto-draft', 'inherit' ), true ) ) {
			return false;
		}
		if ( 'publish' === $post->post_status && empty( $post->post_password ) ) {
			$pto = get_post_type_object( $post->post_type );
			return ( $pto && ! empty( $pto->public ) );
		}
		if ( 'private' === $post->post_status && empty( $post->post_password ) ) {
			return current_user_can( 'edit_post', $post->ID ) || current_user_can( 'read_post', $post->ID );
		}
		return current_user_can( 'edit_post', $post->ID );
	}

	public function get_tools( $filter_by_user = false ) {
		$all = array(
			array( 'name' => 'get_site_info',   'description' => 'Get basic WordPress site name, description, URL, and WordPress version.', 'inputSchema' => array( 'type' => 'object', 'properties' => new stdClass() ) ),
			array( 'name' => 'get_post_types',  'description' => 'List public post types registered on this WordPress site.', 'inputSchema' => array( 'type' => 'object', 'properties' => new stdClass() ) ),
			array( 'name' => 'list_posts',      'description' => 'List recent posts or pages you are authorized to view with ID, title, status, and URL.', 'inputSchema' => array( 'type' => 'object', 'properties' => array( 'post_type' => array( 'type' => 'string', 'default' => 'post' ), 'limit' => array( 'type' => 'integer', 'default' => 10 ) ) ) ),
			array( 'name' => 'search_posts',    'description' => 'Search published posts/pages and authorized drafts by keyword.', 'inputSchema' => array( 'type' => 'object', 'properties' => array( 'query' => array( 'type' => 'string' ), 'limit' => array( 'type' => 'integer', 'default' => 10 ) ), 'required' => array( 'query' ) ) ),
			array( 'name' => 'get_post',        'description' => 'Read the full title, content, status, and active SEO plugin metadata of an authorized post by ID.', 'inputSchema' => array( 'type' => 'object', 'properties' => array( 'post_id' => array( 'type' => 'integer' ) ), 'required' => array( 'post_id' ) ) ),
			array( 'name' => 'create_post',     'description' => 'Create a new WordPress post or page. Enforces Draft-Only safety mode and post-type capabilities.', 'inputSchema' => array( 'type' => 'object', 'properties' => array( 'title' => array( 'type' => 'string' ), 'content' => array( 'type' => 'string' ), 'post_type' => array( 'type' => 'string', 'default' => 'post' ), 'status' => array( 'type' => 'string', 'default' => 'draft' ) ), 'required' => array( 'title', 'content' ) ) ),
			array( 'name' => 'update_post',     'description' => 'Update an existing post title or content. Previous version is saved for conflict-safe 1-click Undo.', 'inputSchema' => array( 'type' => 'object', 'properties' => array( 'post_id' => array( 'type' => 'integer' ), 'title' => array( 'type' => 'string' ), 'content' => array( 'type' => 'string' ) ), 'required' => array( 'post_id' ) ) ),
			array( 'name' => 'update_seo_meta', 'description' => 'Update SEO title and meta description for the active supported SEO plugin.', 'inputSchema' => array( 'type' => 'object', 'properties' => array( 'post_id' => array( 'type' => 'integer' ), 'title' => array( 'type' => 'string' ), 'description' => array( 'type' => 'string' ) ), 'required' => array( 'post_id' ) ) ),
			array( 'name' => 'list_categories', 'description' => 'List WordPress categories with IDs, names, and post counts.', 'inputSchema' => array( 'type' => 'object', 'properties' => new stdClass() ) ),
			array( 'name' => 'list_tags',       'description' => 'List WordPress tags with IDs, names, and post counts.', 'inputSchema' => array( 'type' => 'object', 'properties' => new stdClass() ) ),
			array( 'name' => 'list_media',      'description' => 'List recent Media Library items with ID, title, MIME type, alt text, and URL.', 'inputSchema' => array( 'type' => 'object', 'properties' => array( 'limit' => array( 'type' => 'integer', 'default' => 15 ) ) ) ),
			array( 'name' => 'list_comments',   'description' => 'List recent comments (requires moderate_comments capability; excludes private commenter emails and IPs).', 'inputSchema' => array( 'type' => 'object', 'properties' => array( 'limit' => array( 'type' => 'integer', 'default' => 15 ) ) ) ),
		);
		if ( ! $filter_by_user ) {
			return $all;
		}
		return array_values( array_filter( $all, function ( $t ) { return $this->can_use_tool( $t['name'] ); } ) );
	}

	private function log_action( $action, $post_id, $before_data, $after_modified_gmt = '', $after_data = array() ) {
		$history = get_option( ARYASUTRA_HISTORY_KEY, array() );
		if ( ! is_array( $history ) ) {
			$history = array();
		}
		array_unshift(
			$history,
			array(
				'id'                 => 'mcp_' . substr( wp_generate_uuid4(), 0, 12 ),
				'time'               => current_time( 'mysql' ),
				'user'               => wp_get_current_user()->user_login,
				'action'             => sanitize_key( $action ),
				'post_id'            => absint( $post_id ),
				'before'             => $before_data,
				'after'              => $after_data,
				'after_modified_gmt' => (string) $after_modified_gmt,
				'undone'             => 0,
			)
		);
		update_option( ARYASUTRA_HISTORY_KEY, array_slice( $history, 0, 50 ), false );
	}

	public function undo_entry( $entry_id ) {
		$history = get_option( ARYASUTRA_HISTORY_KEY, array() );
		if ( ! is_array( $history ) ) {
			return 'not_found';
		}
		foreach ( $history as &$entry ) {
			if ( ! isset( $entry['id'] ) || $entry['id'] !== $entry_id || ! empty( $entry['undone'] ) ) {
				continue;
			}
			$post_id = absint( isset( $entry['post_id'] ) ? $entry['post_id'] : 0 );
			$post    = $post_id > 0 ? get_post( $post_id ) : null;
			if ( ! $post ) {
				return 'not_found';
			}

			if ( 'create_post' === $entry['action'] ) {
				if ( ! current_user_can( 'delete_post', $post->ID ) ) {
					return 'forbidden';
				}
				if ( ! empty( $entry['after_modified_gmt'] ) && $post->post_modified_gmt !== $entry['after_modified_gmt'] ) {
					return 'conflict';
				}
				if ( ! wp_trash_post( $post->ID ) ) {
					return 'failed';
				}
			} elseif ( 'update_post' === $entry['action'] ) {
				if ( ! current_user_can( 'edit_post', $post->ID ) ) {
					return 'forbidden';
				}
				if ( ! empty( $entry['after_modified_gmt'] ) && $post->post_modified_gmt !== $entry['after_modified_gmt'] ) {
					return 'conflict';
				}
				if ( empty( $entry['before'] ) || ! is_array( $entry['before'] ) ) {
					return 'failed';
				}
				$upd = wp_update_post(
					array(
						'ID'           => $post->ID,
						'post_title'   => isset( $entry['before']['post_title'] ) ? $entry['before']['post_title'] : $post->post_title,
						'post_content' => isset( $entry['before']['post_content'] ) ? $entry['before']['post_content'] : $post->post_content,
					),
					true
				);
				if ( is_wp_error( $upd ) ) {
					return 'failed';
				}
			} elseif ( 'update_seo_meta' === $entry['action'] ) {
				if ( ! current_user_can( 'edit_post', $post->ID ) ) {
					return 'forbidden';
				}
				if ( ! empty( $entry['after_modified_gmt'] ) && $post->post_modified_gmt !== $entry['after_modified_gmt'] ) {
					return 'conflict';
				}
				// Verify current SEO metadata still matches recorded 'after' state before rolling back.
				if ( ! empty( $entry['after'] ) && is_array( $entry['after'] ) ) {
					foreach ( $entry['after'] as $mk => $expected_val ) {
						$cur_val = get_post_meta( $post->ID, sanitize_key( (string) $mk ), true );
						if ( $cur_val !== $expected_val ) {
							return 'conflict';
						}
					}
				}
				if ( ! empty( $entry['before'] ) && is_array( $entry['before'] ) ) {
					foreach ( $entry['before'] as $mk => $mv ) {
						$mk = sanitize_key( (string) $mk );
						if ( '' === $mk ) {
							continue;
						}
						if ( '' === $mv || null === $mv ) {
							delete_post_meta( $post->ID, $mk );
						} else {
							update_post_meta( $post->ID, $mk, $mv );
						}
					}
				}
			} else {
				return 'failed';
			}

			$entry['undone']    = 1;
			$entry['undone_at'] = current_time( 'mysql' );
			update_option( ARYASUTRA_HISTORY_KEY, $history, false );
			return 'undone';
		}
		return 'not_found';
	}

	public function handle_mcp( WP_REST_Request $request ) {
		$raw_body = (string) $request->get_body();
		if ( strlen( $raw_body ) > self::MAX_BODY_BYTES ) {
			return new WP_REST_Response( array( 'jsonrpc' => '2.0', 'id' => null, 'error' => array( 'code' => -32600, 'message' => 'Invalid Request: payload exceeds 128 KB limit.' ) ), 413 );
		}
		$body = json_decode( $raw_body, true );
		if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $body ) ) {
			return new WP_REST_Response( array( 'jsonrpc' => '2.0', 'id' => null, 'error' => array( 'code' => -32700, 'message' => 'Parse error: invalid JSON payload.' ) ), 400 );
		}
		$id = array_key_exists( 'id', $body ) ? $body['id'] : null;
		if ( null !== $id && ! is_string( $id ) && ! is_int( $id ) && ! is_float( $id ) ) {
			return new WP_REST_Response( array( 'jsonrpc' => '2.0', 'id' => null, 'error' => array( 'code' => -32600, 'message' => 'Invalid Request: id must be a string, number, or null.' ) ), 400 );
		}
		$method = isset( $body['method'] ) && is_string( $body['method'] ) ? sanitize_text_field( $body['method'] ) : '';
		if ( array_key_exists( 'params', $body ) && ! is_array( $body['params'] ) ) {
			return new WP_REST_Response( array( 'jsonrpc' => '2.0', 'id' => $id, 'error' => array( 'code' => -32602, 'message' => 'Invalid params: params must be an object.' ) ), 400 );
		}
		$params = isset( $body['params'] ) && is_array( $body['params'] ) ? $body['params'] : array();

		if ( ! isset( $body['jsonrpc'] ) || '2.0' !== (string) $body['jsonrpc'] || '' === $method ) {
			return new WP_REST_Response( array( 'jsonrpc' => '2.0', 'id' => $id, 'error' => array( 'code' => -32600, 'message' => 'Invalid Request: jsonrpc "2.0" and method are required.' ) ), 400 );
		}
		if ( 'notifications/initialized' === $method || 'notifications/cancelled' === $method ) {
			return new WP_REST_Response( null, 202 );
		}
		if ( 'initialize' === $method ) {
			$cv  = isset( $params['protocolVersion'] ) ? sanitize_text_field( (string) $params['protocolVersion'] ) : self::DEFAULT_PROTOCOL;
			$neg = in_array( $cv, self::PROTOCOL_VERSIONS, true ) ? $cv : self::DEFAULT_PROTOCOL;
			return rest_ensure_response(
				array(
					'jsonrpc' => '2.0',
					'id'      => $id,
					'result'  => array(
						'protocolVersion' => $neg,
						'capabilities'    => array( 'tools' => array( 'listChanged' => false ) ),
						'serverInfo'      => array(
							'name'    => 'AryaSutra AI WordPress MCP Server',
							'version' => ARYASUTRA_VERSION,
						),
					),
				)
			);
		}
		if ( 'ping' === $method ) {
			return rest_ensure_response( array( 'jsonrpc' => '2.0', 'id' => $id, 'result' => new stdClass() ) );
		}
		if ( 'tools/list' === $method ) {
			return rest_ensure_response( array( 'jsonrpc' => '2.0', 'id' => $id, 'result' => array( 'tools' => $this->get_tools( true ) ) ) );
		}
		if ( 'tools/call' === $method ) {
			$tname = isset( $params['name'] ) ? sanitize_key( (string) $params['name'] ) : '';
			if ( '' === $tname ) {
				return new WP_REST_Response( array( 'jsonrpc' => '2.0', 'id' => $id, 'error' => array( 'code' => -32602, 'message' => 'Invalid params: tool name is required.' ) ), 400 );
			}
			$args = isset( $params['arguments'] ) && is_array( $params['arguments'] ) ? $params['arguments'] : array();
			$res  = $this->execute_tool( $tname, $args );
			if ( is_wp_error( $res ) ) {
				return rest_ensure_response( array( 'jsonrpc' => '2.0', 'id' => $id, 'result' => array( 'isError' => true, 'content' => array( array( 'type' => 'text', 'text' => $res->get_error_message() ) ) ) ) );
			}
			return rest_ensure_response( array( 'jsonrpc' => '2.0', 'id' => $id, 'result' => array( 'content' => array( array( 'type' => 'text', 'text' => wp_json_encode( $res, JSON_UNESCAPED_SLASHES ) ) ) ) ) );
		}
		return rest_ensure_response( array( 'jsonrpc' => '2.0', 'id' => $id, 'error' => array( 'code' => -32601, 'message' => 'Method not found: ' . $method ) ) );
	}

	private function execute_tool( $tool_name, $args ) {
		$caps = $this->get_tool_capabilities();
		if ( ! isset( $caps[ $tool_name ] ) ) {
			return new WP_Error( 'aryasutra_unknown_tool', __( 'Unknown MCP tool.', 'aryasutra-ai' ) );
		}
		if ( ! $this->can_use_tool( $tool_name ) ) {
			return new WP_Error( 'aryasutra_tool_forbidden', __( 'Insufficient WordPress permissions for this tool.', 'aryasutra-ai' ) );
		}

		$settings = $this->core->get_settings();
		switch ( $tool_name ) {
			case 'get_site_info':
				return array(
					'name'        => get_bloginfo( 'name' ),
					'description' => get_bloginfo( 'description' ),
					'url'         => home_url(),
					'wp_version'  => get_bloginfo( 'version' ),
				);
			case 'get_post_types':
				$out = array();
				foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $slug => $obj ) {
					if ( 'attachment' === $slug ) { continue; }
					$out[] = array( 'slug' => $slug, 'label' => $obj->labels->name );
				}
				return $out;
			case 'list_posts':
				$pt = ! empty( $args['post_type'] ) ? sanitize_key( (string) $args['post_type'] ) : 'post';
				if ( ! in_array( $pt, $this->get_permitted_post_types(), true ) ) {
					return new WP_Error( 'aryasutra_invalid_post_type', __( 'Requested post type is not permitted.', 'aryasutra-ai' ) );
				}
				$qa = array(
					'post_type'      => $pt,
					'post_status'    => array( 'publish', 'draft' ),
					'posts_per_page' => ! empty( $args['limit'] ) ? max( 1, min( 50, absint( $args['limit'] ) ) ) : 10,
					'no_found_rows'  => true,
				);
				if ( ! current_user_can( 'page' === $pt ? 'edit_others_pages' : 'edit_others_posts' ) ) {
					$qa['author'] = get_current_user_id();
				}
				$out = array();
				foreach ( get_posts( $qa ) as $p ) {
					if ( ! $this->can_read_post_object( $p ) ) { continue; }
					$out[] = array( 'id' => $p->ID, 'title' => $p->post_title, 'status' => $p->post_status, 'url' => get_permalink( $p->ID ) );
				}
				return $out;
			case 'search_posts':
				$q = isset( $args['query'] ) ? sanitize_text_field( substr( (string) $args['query'], 0, 200 ) ) : '';
				if ( '' === trim( $q ) ) {
					return new WP_Error( 'aryasutra_empty_query', __( 'Search query is required.', 'aryasutra-ai' ) );
				}
				$can_others = current_user_can( 'edit_others_posts' );
				$qa         = array(
					's'              => $q,
					'post_type'      => array( 'post', 'page' ),
					'post_status'    => $can_others ? array( 'publish', 'draft' ) : array( 'publish' ),
					'posts_per_page' => ! empty( $args['limit'] ) ? max( 1, min( 30, absint( $args['limit'] ) ) ) : 10,
					'no_found_rows'  => true,
				);
				if ( ! $can_others ) {
					$qa['has_password'] = false;
				}
				$out = array();
				foreach ( get_posts( $qa ) as $p ) {
					if ( ! $this->can_read_post_object( $p ) ) { continue; }
					$out[] = array( 'id' => $p->ID, 'title' => $p->post_title, 'type' => $p->post_type, 'status' => $p->post_status, 'url' => get_permalink( $p->ID ) );
				}
				return $out;
			case 'get_post':
				$pid = absint( isset( $args['post_id'] ) ? $args['post_id'] : 0 );
				$p   = $pid > 0 ? get_post( $pid ) : null;
				if ( ! $p || in_array( $p->post_status, array( 'trash', 'auto-draft', 'inherit' ), true ) ) {
					return new WP_Error( 'aryasutra_not_found', __( 'Post not found.', 'aryasutra-ai' ) );
				}
				if ( ! $this->can_read_post_object( $p ) ) {
					return new WP_Error( 'aryasutra_forbidden', __( 'Permission denied for this post.', 'aryasutra-ai' ) );
				}
				$seo      = self::detect_active_seo_plugin();
				$seo_meta = ( $seo && empty( $seo['array_key'] ) && current_user_can( 'edit_post', $p->ID ) ) ? array( 'plugin' => $seo['label'], 'title' => (string) get_post_meta( $p->ID, $seo['title_key'], true ), 'description' => (string) get_post_meta( $p->ID, $seo['desc_key'], true ) ) : array();
				return array( 'id' => $p->ID, 'post_type' => $p->post_type, 'title' => $p->post_title, 'status' => $p->post_status, 'content' => $p->post_content, 'url' => get_permalink( $p->ID ), 'seo' => $seo_meta );
			case 'create_post':
				$pt = ! empty( $args['post_type'] ) ? sanitize_key( (string) $args['post_type'] ) : 'post';
				if ( ! in_array( $pt, $this->get_permitted_post_types(), true ) ) {
					return new WP_Error( 'aryasutra_invalid_post_type', __( 'Creating this post type is not permitted.', 'aryasutra-ai' ) );
				}
				$pto = get_post_type_object( $pt );
				if ( ! $pto || empty( $pto->cap->create_posts ) || ! current_user_can( $pto->cap->create_posts ) ) {
					return new WP_Error( 'aryasutra_forbidden', __( 'Permission denied to create this post type.', 'aryasutra-ai' ) );
				}
				$title   = isset( $args['title'] ) ? sanitize_text_field( (string) $args['title'] ) : '';
				$content = isset( $args['content'] ) ? wp_kses_post( (string) $args['content'] ) : '';
				if ( '' === trim( $title ) ) {
					return new WP_Error( 'aryasutra_invalid_title', __( 'A non-empty post title is required.', 'aryasutra-ai' ) );
				}
				$req_status = isset( $args['status'] ) && '' !== trim( (string) $args['status'] ) ? sanitize_key( (string) $args['status'] ) : 'draft';
				if ( ! in_array( $req_status, array( 'draft', 'pending', 'private', 'publish' ), true ) ) {
					return new WP_Error( 'aryasutra_invalid_status', __( 'Requested post status is not permitted. Allowed statuses: draft, pending, private, publish.', 'aryasutra-ai' ) );
				}
				if ( ! empty( $settings['mcp_draft_only'] ) ) {
					if ( 'draft' !== $req_status ) {
						return new WP_Error( 'aryasutra_draft_only', __( 'Draft-Only safety mode is enabled: only draft status is permitted when creating posts.', 'aryasutra-ai' ) );
					}
					$status = 'draft';
				} else {
					if ( in_array( $req_status, array( 'publish', 'private' ), true ) ) {
						if ( empty( $pto->cap->publish_posts ) || ! current_user_can( $pto->cap->publish_posts ) ) {
							return new WP_Error( 'aryasutra_publish_forbidden', __( 'Insufficient WordPress permissions to publish or create private content for this post type.', 'aryasutra-ai' ) );
						}
					}
					$status = $req_status;
				}
				$new_id = wp_insert_post( array( 'post_title' => $title, 'post_content' => $content, 'post_type' => $pt, 'post_status' => $status, 'post_author' => get_current_user_id() ), true );
				if ( is_wp_error( $new_id ) ) {
					return $new_id;
				}
				$created = get_post( $new_id );
				$this->log_action( 'create_post', $new_id, array(), $created ? $created->post_modified_gmt : '' );
				return array( 'id' => (int) $new_id, 'post_type' => $pt, 'status' => $status, 'url' => get_permalink( $new_id ) );
			case 'update_post':
				foreach ( array( 'status', 'post_status', 'post_author', 'post_type', 'ID' ) as $blocked_arg ) {
					if ( array_key_exists( $blocked_arg, $args ) ) {
						return new WP_Error( 'aryasutra_unsupported_field', __( 'Modifying status, author, post type, or ID via update_post is not permitted.', 'aryasutra-ai' ) );
					}
				}
				$pid    = absint( isset( $args['post_id'] ) ? $args['post_id'] : 0 );
				$before = $pid > 0 ? get_post( $pid ) : null;
				if ( ! $before || in_array( $before->post_status, array( 'trash', 'auto-draft', 'inherit' ), true ) ) {
					return new WP_Error( 'aryasutra_not_found', __( 'Post not found.', 'aryasutra-ai' ) );
				}
				if ( ! in_array( $before->post_type, $this->get_permitted_post_types(), true ) ) {
					return new WP_Error( 'aryasutra_invalid_post_type', __( 'Updating this post type is not permitted.', 'aryasutra-ai' ) );
				}
				if ( ! current_user_can( 'edit_post', $pid ) ) {
					return new WP_Error( 'aryasutra_forbidden', __( 'Permission denied for this post.', 'aryasutra-ai' ) );
				}
				$upd = array( 'ID' => $pid );
				if ( isset( $args['title'] ) ) { $upd['post_title'] = sanitize_text_field( (string) $args['title'] ); }
				if ( isset( $args['content'] ) ) { $upd['post_content'] = wp_kses_post( (string) $args['content'] ); }
				if ( 1 === count( $upd ) ) {
					return new WP_Error( 'aryasutra_no_changes', __( 'Provide title and/or content to update.', 'aryasutra-ai' ) );
				}
				$res = wp_update_post( $upd, true );
				if ( is_wp_error( $res ) ) {
					return $res;
				}
				$after = get_post( $pid );
				$this->log_action( 'update_post', $pid, array( 'post_title' => $before->post_title, 'post_content' => $before->post_content ), $after ? $after->post_modified_gmt : '' );
				return array( 'updated' => true, 'id' => $pid );
			case 'update_seo_meta':
				$pid  = absint( isset( $args['post_id'] ) ? $args['post_id'] : 0 );
				$post = $pid > 0 ? get_post( $pid ) : null;
				if ( ! $post || in_array( $post->post_status, array( 'trash', 'auto-draft', 'inherit' ), true ) ) {
					return new WP_Error( 'aryasutra_not_found', __( 'Post not found.', 'aryasutra-ai' ) );
				}
				if ( ! in_array( $post->post_type, $this->get_permitted_post_types(), true ) ) {
					return new WP_Error( 'aryasutra_invalid_post_type', __( 'Updating SEO metadata on this post type is not permitted.', 'aryasutra-ai' ) );
				}
				if ( ! current_user_can( 'edit_post', $pid ) ) {
					return new WP_Error( 'aryasutra_forbidden', __( 'Permission denied for this post.', 'aryasutra-ai' ) );
				}
				$seo = self::detect_active_seo_plugin();
				if ( ! $seo ) {
					return new WP_Error( 'aryasutra_no_seo_plugin', __( 'No supported active SEO plugin detected (Rank Math, Yoast SEO, All in One SEO, SEOPress, Slim SEO, or The SEO Framework).', 'aryasutra-ai' ) );
				}
				$clean_title = isset( $args['title'] ) ? ( function_exists( 'mb_substr' ) ? mb_substr( sanitize_text_field( (string) $args['title'] ), 0, 300 ) : substr( sanitize_text_field( (string) $args['title'] ), 0, 300 ) ) : null;
				$clean_desc  = isset( $args['description'] ) ? ( function_exists( 'mb_substr' ) ? mb_substr( sanitize_text_field( (string) $args['description'] ), 0, 500 ) : substr( sanitize_text_field( (string) $args['description'] ), 0, 500 ) ) : null;
				if ( null === $clean_title && null === $clean_desc ) {
					return new WP_Error( 'aryasutra_no_changes', __( 'Provide SEO title and/or description to update.', 'aryasutra-ai' ) );
				}
				$before_meta = array();
				$after_meta  = array();
				if ( ! empty( $seo['array_key'] ) ) {
					$cur_arr                           = get_post_meta( $pid, $seo['title_key'], true );
					$before_meta[ $seo['title_key'] ]  = $cur_arr;
					$new_arr                           = is_array( $cur_arr ) ? $cur_arr : array();
					if ( null !== $clean_title ) { $new_arr['title'] = $clean_title; }
					if ( null !== $clean_desc ) { $new_arr['description'] = $clean_desc; }
					update_post_meta( $pid, $seo['title_key'], $new_arr );
					$after_meta[ $seo['title_key'] ] = get_post_meta( $pid, $seo['title_key'], true );
				} else {
					if ( null !== $clean_title ) {
						$before_meta[ $seo['title_key'] ] = get_post_meta( $pid, $seo['title_key'], true );
						update_post_meta( $pid, $seo['title_key'], $clean_title );
						$after_meta[ $seo['title_key'] ] = get_post_meta( $pid, $seo['title_key'], true );
					}
					if ( null !== $clean_desc ) {
						$before_meta[ $seo['desc_key'] ] = get_post_meta( $pid, $seo['desc_key'], true );
						update_post_meta( $pid, $seo['desc_key'], $clean_desc );
						$after_meta[ $seo['desc_key'] ] = get_post_meta( $pid, $seo['desc_key'], true );
					}
				}
				$this->log_action( 'update_seo_meta', $pid, $before_meta, $post->post_modified_gmt, $after_meta );
				return array( 'updated' => true, 'id' => $pid, 'plugin' => $seo['label'] );
			case 'list_categories':
				$out = array();
				foreach ( get_categories( array( 'hide_empty' => false, 'number' => 100 ) ) as $c ) {
					$out[] = array( 'id' => (int) $c->term_id, 'name' => $c->name, 'count' => (int) $c->count );
				}
				return $out;
			case 'list_tags':
				$out = array();
				foreach ( get_tags( array( 'hide_empty' => false, 'number' => 100 ) ) as $t ) {
					$out[] = array( 'id' => (int) $t->term_id, 'name' => $t->name, 'count' => (int) $t->count );
				}
				return $out;
			case 'list_media':
				$lim = ! empty( $args['limit'] ) ? max( 1, min( 50, absint( $args['limit'] ) ) ) : 15;
				$out = array();
				foreach ( get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'posts_per_page' => $lim, 'no_found_rows' => true ) ) as $m ) {
					if ( $m->post_parent > 0 ) {
						$parent_p = get_post( (int) $m->post_parent );
						if ( $parent_p && ! $this->can_read_post_object( $parent_p ) ) { continue; }
					}
					$out[] = array( 'id' => (int) $m->ID, 'title' => $m->post_title, 'mime' => $m->post_mime_type, 'alt' => (string) get_post_meta( $m->ID, '_wp_attachment_image_alt', true ), 'url' => wp_get_attachment_url( $m->ID ) );
				}
				return $out;
			case 'list_comments':
				$lim = ! empty( $args['limit'] ) ? max( 1, min( 50, absint( $args['limit'] ) ) ) : 15;
				$out = array();
				foreach ( get_comments( array( 'number' => $lim, 'status' => array( 'approve', 'hold' ) ) ) as $c ) {
					$pp = get_post( (int) $c->comment_post_ID );
					if ( ! $pp || ! $this->can_read_post_object( $pp ) ) { continue; }
					$out[] = array( 'id' => (int) $c->comment_ID, 'post_id' => (int) $c->comment_post_ID, 'author' => sanitize_text_field( (string) $c->comment_author ), 'status' => wp_get_comment_status( $c->comment_ID ), 'content' => wp_trim_words( wp_strip_all_tags( (string) $c->comment_content ), 35 ) );
				}
				return $out;
			default:
				return new WP_Error( 'aryasutra_unknown_tool', __( 'Unknown MCP tool.', 'aryasutra-ai' ) );
		}
	}
}

}
