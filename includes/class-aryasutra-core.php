<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'AryaSutra_Core' ) ) {

class AryaSutra_Core {

	/**
	 * Providers supported by the WordPress 7.0+ native AI Client routing path.
	 */
	const NATIVE_ELIGIBLE_PROVIDERS = array( 'wp_ai_client', 'openai', 'google', 'anthropic', 'mistral' );

	/**
	 * Deterministically check whether the native WordPress 7.0+ AI Client is available
	 * and has a compatible text-generation provider configured (zero AI call incurred).
	 *
	 * @param string $provider_id Optional specific provider ID to check via using_provider().
	 * @return bool
	 */
	public static function is_wp_ai_client_available( $provider_id = '' ) {
		if ( ! function_exists( 'wp_ai_client_prompt' ) ) {
			return false;
		}
		try {
			$builder = wp_ai_client_prompt();
			if ( ! is_object( $builder ) || ! is_callable( array( $builder, 'is_supported_for_text_generation' ) ) ) {
				return false;
			}
			$pid = sanitize_key( (string) $provider_id );
			if ( '' !== $pid && 'wp_ai_client' !== $pid && is_callable( array( $builder, 'using_provider' ) ) ) {
				$builder = $builder->using_provider( $pid );
			}
			$supported = $builder->is_supported_for_text_generation();
			return ( true === $supported );
		} catch ( \Throwable $e ) {
			return false;
		}
	}

	/**
	 * Supported AI providers metadata (neutral selection; WordPress AI Client or user-supplied BYOK key).
	 *
	 * @return array
	 */
	public function get_providers() {
		return array(
			'wp_ai_client' => array(
				'label'         => __( 'WordPress AI Client (WP 7.0+ Core)', 'aryasutra-ai' ),
				'default_model' => 'auto',
				'endpoint'      => '',
				'const_key'     => '',
			),
			'openai'       => array(
				'label'         => 'OpenAI',
				'default_model' => 'gpt-4o-mini',
				// phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- Intentional BYOK compatibility fallback for WP < 7.0 or direct provider selection.
				'endpoint'      => 'https://api.openai.com/v1/chat/completions',
				'const_key'     => 'ARYASUTRA_OPENAI_KEY',
			),
			'google'       => array(
				'label'         => 'Google Gemini',
				'default_model' => 'gemini-2.5-flash',
				// phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- Intentional BYOK compatibility fallback for WP < 7.0 or direct provider selection.
				'endpoint'      => 'https://generativelanguage.googleapis.com/v1beta/models/',
				'const_key'     => 'ARYASUTRA_GOOGLE_KEY',
			),
			'anthropic'    => array(
				'label'         => 'Anthropic (Claude)',
				'default_model' => 'claude-3-5-sonnet-latest',
				// phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- Intentional BYOK compatibility fallback for WP < 7.0 or direct provider selection.
				'endpoint'      => 'https://api.anthropic.com/v1/messages',
				'const_key'     => 'ARYASUTRA_ANTHROPIC_KEY',
			),
			'mistral'      => array(
				'label'         => 'Mistral AI',
				'default_model' => 'mistral-small-latest',
				// phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- Intentional BYOK compatibility fallback for WP < 7.0 or direct provider selection.
				'endpoint'      => 'https://api.mistral.ai/v1/chat/completions',
				'const_key'     => 'ARYASUTRA_MISTRAL_KEY',
			),
			'nvidia'       => array(
				'label'         => 'NVIDIA NIM',
				'default_model' => 'meta/llama-3.3-70b-instruct',
				'endpoint'      => 'https://integrate.api.nvidia.com/v1/chat/completions',
				'const_key'     => 'ARYASUTRA_NVIDIA_KEY',
			),
			'custom'       => array(
				'label'         => 'Custom (OpenAI-Compatible)',
				'default_model' => 'llama3.2',
				'endpoint'      => '',
				'const_key'     => 'ARYASUTRA_CUSTOM_KEY',
			),
		);
	}

	/**
	 * Default plugin settings.
	 *
	 * @return array
	 */
	public function get_default_settings() {
		return array(
			// Providers.
			'prefer_wp_ai_client'     => 1,
			'default_provider'        => 'openai',
			'openai_api_key'          => '',
			'openai_model'            => 'gpt-4o-mini',
			'anthropic_api_key'       => '',
			'anthropic_model'         => 'claude-3-5-sonnet-latest',
			'google_api_key'          => '',
			'google_model'            => 'gemini-2.5-flash',
			'nvidia_api_key'          => '',
			'nvidia_model'            => 'meta/llama-3.3-70b-instruct',
			'mistral_api_key'         => '',
			'mistral_model'           => 'mistral-small-latest',
			'custom_endpoint'         => '',
			'custom_api_key'          => '',
			'custom_model'            => '',

			// Chatbot.
			'chatbot_enabled'         => 1,
			'chatbot_sitewide'        => 0,
			'chatbot_open_default'    => 0,
			'chatbot_mascot_url'      => '',
			'chatbot_theme'           => 'default',
			'chatbot_mode'            => 'popup',
			'chatbot_title'           => __( 'AryaSutra Assistant', 'aryasutra-ai' ),
			'chatbot_welcome'         => __( 'Hi! How can I help you today?', 'aryasutra-ai' ),
			'chatbot_placeholder'     => __( 'Type your message...', 'aryasutra-ai' ),
			'chatbot_system_prompt'   => __( 'You are a helpful, concise assistant for this WordPress website. Answer accurately using the provided site context when relevant.', 'aryasutra-ai' ),
			'chatbot_fallback_error'  => __( 'Support is temporarily busy. Please try again in a moment or contact our team directly.', 'aryasutra-ai' ),
			'chatbot_content_aware'   => 1,
			'chatbot_rate_limit'      => 15,
			'chatbot_rate_window'     => 10,
			'chatbot_max_chars'       => 1000,
			'chatbot_gdpr_notice'     => __( 'Messages are processed by the configured AI provider.', 'aryasutra-ai' ),

			// MCP Server.
			'mcp_enabled'             => 1,
			'mcp_draft_only'          => 1,
			'mcp_editor_access'       => 0,

			// Data Retention.
			'preserve_data_uninstall' => 0,
		);
	}

	/**
	 * Retrieve merged plugin settings.
	 *
	 * @return array
	 */
	public function get_settings() {
		$saved = get_option( ARYASUTRA_OPTION_KEY, array() );
		return wp_parse_args( is_array( $saved ) ? $saved : array(), $this->get_default_settings() );
	}

	/**
	 * Return client IP strictly from REMOTE_ADDR to prevent header spoofing.
	 * Sites behind a verified reverse proxy may filter `aryasutra_client_ip`.
	 *
	 * @return string
	 */
	public function get_client_ip() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0.0.0.0';
		$ip = (string) apply_filters( 'aryasutra_client_ip', $ip );
		return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '0.0.0.0';
	}

	/**
	 * Resolve API key for a BYOK provider (wp-config.php constant first, then DB option).
	 *
	 * @param string     $provider Provider slug.
	 * @param array|null $settings Settings array.
	 * @return string
	 */
	public function resolve_api_key( $provider, $settings = null ) {
		$provider  = sanitize_key( (string) $provider );
		$providers = $this->get_providers();
		if ( isset( $providers[ $provider ]['const_key'] ) && '' !== $providers[ $provider ]['const_key'] && defined( $providers[ $provider ]['const_key'] ) ) {
			return trim( (string) constant( $providers[ $provider ]['const_key'] ) );
		}
		if ( null === $settings ) {
			$settings = $this->get_settings();
		}
		return isset( $settings[ $provider . '_api_key' ] ) ? trim( (string) $settings[ $provider . '_api_key' ] ) : '';
	}

	/**
	 * Check whether credentials/availability exist for a provider.
	 *
	 * @param string     $provider Provider slug.
	 * @param array|null $settings Settings array.
	 * @return string 'wp_ai_client', 'constant', 'saved', or 'none'.
	 */
	public function get_key_status( $provider, $settings = null ) {
		$provider = sanitize_key( (string) $provider );
		if ( 'wp_ai_client' === $provider ) {
			return self::is_wp_ai_client_available() ? 'wp_ai_client' : 'none';
		}
		$providers = $this->get_providers();
		if ( isset( $providers[ $provider ]['const_key'] ) && '' !== $providers[ $provider ]['const_key'] && defined( $providers[ $provider ]['const_key'] ) && '' !== trim( (string) constant( $providers[ $provider ]['const_key'] ) ) ) {
			return 'constant';
		}
		if ( null === $settings ) {
			$settings = $this->get_settings();
		}
		return ! empty( $settings[ $provider . '_api_key' ] ) ? 'saved' : 'none';
	}

	/**
	 * Redact API keys and Bearer tokens before writing logs or returning error text.
	 *
	 * @param string $text Raw text.
	 * @return string
	 */
	public static function redact_secrets( $text ) {
		$s = (string) $text;
		$s = preg_replace( '/\b(nvapi-[A-Za-z0-9_\-]{12,}|sk-[A-Za-z0-9_\-]{16,}|AIza[0-9A-Za-z_\-]{20,})\b/', '[REDACTED_KEY]', $s );
		$s = preg_replace( '/(Bearer\s+)[A-Za-z0-9._\-]{12,}/i', '$1[REDACTED]', (string) $s );
		$s = preg_replace( '/([?&]key=)[^&\s]+/i', '$1[REDACTED]', (string) $s );
		return (string) $s;
	}

	/**
	 * Validate an outbound provider URL against SSRF (HTTPS required for public endpoints,
	 * blocks userinfo, localhost/metadata hostnames, IPv4-mapped IPv6, and private/reserved IPs).
	 * Developers running local Ollama/LM Studio may opt in via `aryasutra_allow_local_endpoint`.
	 *
	 * @param string $url      Destination URL.
	 * @param string $provider Provider slug.
	 * @return true|WP_Error
	 */
	public static function validate_endpoint_url( $url, $provider = 'custom' ) {
		$url = trim( (string) $url );
		if ( '' === $url ) {
			return new WP_Error( 'aryasutra_no_endpoint', __( 'API endpoint is not configured.', 'aryasutra-ai' ) );
		}
		$parsed = wp_parse_url( $url );
		if ( ! is_array( $parsed ) || empty( $parsed['scheme'] ) || empty( $parsed['host'] ) ) {
			return new WP_Error( 'aryasutra_invalid_endpoint', __( 'Invalid API endpoint URL format.', 'aryasutra-ai' ) );
		}
		if ( ! empty( $parsed['user'] ) || ! empty( $parsed['pass'] ) ) {
			return new WP_Error( 'aryasutra_invalid_endpoint', __( 'Endpoint URLs must not contain embedded credentials.', 'aryasutra-ai' ) );
		}
		$scheme      = strtolower( (string) $parsed['scheme'] );
		$allow_local = (bool) apply_filters( 'aryasutra_allow_local_endpoint', false, $url, $provider );

		if ( 'https' !== $scheme && ( ! $allow_local || 'http' !== $scheme ) ) {
			return new WP_Error( 'aryasutra_https_required', __( 'Public AI provider endpoints must use HTTPS.', 'aryasutra-ai' ) );
		}
		if ( $allow_local ) {
			return true;
		}

		$host = strtolower( trim( (string) $parsed['host'], '[]' ) );
		if ( in_array( $host, array( 'localhost', '127.0.0.1', '::1', '0.0.0.0', 'metadata.google.internal' ), true ) || preg_match( '/\.(local|internal|localhost)$/', $host ) ) {
			return new WP_Error( 'aryasutra_ssrf_blocked', __( 'Local or internal endpoints are blocked for security. Use the aryasutra_allow_local_endpoint filter for local development.', 'aryasutra-ai' ) );
		}

		$ips = array();
		if ( filter_var( $host, FILTER_VALIDATE_IP ) ) {
			$ips[] = $host;
		} else {
			if ( function_exists( 'dns_get_record' ) ) {
				// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- DNS failure handled explicitly below.
				$recs = @dns_get_record( $host, DNS_A | DNS_AAAA );
				if ( is_array( $recs ) ) {
					foreach ( $recs as $rec ) {
						if ( ! empty( $rec['ip'] ) ) {
							$ips[] = $rec['ip'];
						}
						if ( ! empty( $rec['ipv6'] ) ) {
							$ips[] = $rec['ipv6'];
						}
					}
				}
			}
			if ( empty( $ips ) ) {
				// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Fallback IPv4 check.
				$v4 = @gethostbynamel( $host );
				if ( is_array( $v4 ) ) {
					$ips = $v4;
				}
			}
		}

		if ( empty( $ips ) ) {
			return new WP_Error( 'aryasutra_dns_error', __( 'Unable to resolve the configured provider hostname.', 'aryasutra-ai' ) );
		}
		foreach ( array_unique( $ips ) as $ip ) {
			// Unwrap IPv4-mapped IPv6 addresses (e.g., ::ffff:127.0.0.1) before range validation.
			if ( preg_match( '/^::ffff:([0-9]{1,3}(?:\.[0-9]{1,3}){3})$/i', $ip, $m ) ) {
				$ip = $m[1];
			}
			if ( ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
				return new WP_Error( 'aryasutra_ssrf_blocked', __( 'Private or reserved IP addresses are blocked for security.', 'aryasutra-ai' ) );
			}
		}
		return true;
	}

	/**
	 * Execute a hardened outbound HTTP POST to a validated provider endpoint.
	 *
	 * @param string $url      Endpoint URL.
	 * @param array  $args     Request arguments.
	 * @param string $provider Provider slug.
	 * @return array|WP_Error
	 */
	private function safe_post( $url, $args, $provider ) {
		$valid = self::validate_endpoint_url( $url, $provider );
		if ( is_wp_error( $valid ) ) {
			return $valid;
		}
		$allow_local                 = (bool) apply_filters( 'aryasutra_allow_local_endpoint', false, $url, $provider );
		$args['sslverify']           = true;
		$args['redirection']         = 0;
		$args['limit_response_size'] = 1048576;
		return $allow_local ? wp_remote_post( $url, $args ) : wp_safe_remote_post( $url, $args );
	}

	/**
	 * Record an API usage/error log entry (keeps last 100 entries; redacts secrets).
	 *
	 * @param string   $scope    chatbot|workspace|studio|test.
	 * @param string   $provider Provider identifier.
	 * @param string   $model    Model identifier (or 'unavailable').
	 * @param string   $status   ok|error.
	 * @param int|null $tokens   Token count, or null if not reported by provider.
	 * @param string   $detail   Sanitized error or note.
	 */
	public function log_usage( $scope, $provider, $model, $status, $tokens = null, $detail = '' ) {
		$logs = get_option( ARYASUTRA_LOGS_KEY, array() );
		if ( ! is_array( $logs ) ) {
			$logs = array();
		}
		$clean_detail = self::redact_secrets( (string) $detail );
		array_unshift(
			$logs,
			array(
				'time'     => current_time( 'mysql' ),
				'scope'    => sanitize_key( $scope ),
				'provider' => sanitize_text_field( (string) $provider ),
				'model'    => sanitize_text_field( (string) $model ),
				'status'   => ( 'ok' === $status ) ? 'ok' : 'error',
				'tokens'   => ( null === $tokens ) ? null : absint( $tokens ),
				'detail'   => sanitize_text_field( wp_trim_words( $clean_detail, 24, '...' ) ),
			)
		);
		update_option( ARYASUTRA_LOGS_KEY, array_slice( $logs, 0, 100 ), false );
	}

	/**
	 * Central AI text-generation service layer supporting hybrid WordPress 7.0+ AI Client
	 * and BYOK compatibility fallback.
	 *
	 * Routing priority:
	 * 1. Explicit `$provider === 'wp_ai_client'` -> Native WP AI Client only.
	 * 2. Empty `$provider` (default features such as Chatbot):
	 *    - If `prefer_wp_ai_client` is enabled, `default_provider` is not a BYOK-only provider
	 *      (`nvidia`, `custom`), and native WP AI Client is available/configured -> Native WP AI Client
	 *      (even if an older BYOK key is saved).
	 *    - Otherwise -> Configured `default_provider` via BYOK fallback.
	 * 3. Explicit BYOK provider (`openai`, `google`, `anthropic`, `mistral`, `nvidia`, `custom`):
	 *    - Respects the explicit provider choice; uses BYOK if configured.
	 *    - If no BYOK key is saved for that provider and it is supported in native Core
	 *      (`using_provider($explicit_provider)->is_supported_for_text_generation()`), uses Core
	 *      strictly for THAT requested provider without silently switching providers.
	 *
	 * @param array  $messages      Conversation history array of ['role' => ..., 'content' => ...].
	 * @param string $system_prompt System instruction text.
	 * @param string $provider      Optional explicit provider slug.
	 * @param string $scope         Log scope (chatbot|workspace|studio|test).
	 * @return array|WP_Error
	 */
	public function chat( $messages, $system_prompt = '', $provider = '', $scope = 'chatbot' ) {
		$settings          = $this->get_settings();
		$explicit_provider = sanitize_key( (string) $provider );
		$target_provider   = '' !== $explicit_provider ? $explicit_provider : sanitize_key( (string) $settings['default_provider'] );
		$providers         = $this->get_providers();

		if ( ! isset( $providers[ $target_provider ] ) ) {
			return new WP_Error( 'aryasutra_invalid_provider', __( 'Invalid AI provider selected.', 'aryasutra-ai' ) );
		}

		$native_provider_filter = '';
		$use_wp_client          = false;

		if ( 'wp_ai_client' === $target_provider ) {
			$use_wp_client = true;
		} elseif ( '' === $explicit_provider ) {
			// Default call: prefer native WordPress AI Client when enabled & configured (even if an old BYOK key exists),
			// unless administrator explicitly set default_provider to a BYOK-only connector (nvidia, custom).
			if ( ! empty( $settings['prefer_wp_ai_client'] ) && in_array( $target_provider, self::NATIVE_ELIGIBLE_PROVIDERS, true ) && self::is_wp_ai_client_available() ) {
				$use_wp_client = true;
			}
		} elseif ( ! empty( $settings['prefer_wp_ai_client'] ) && in_array( $explicit_provider, self::NATIVE_ELIGIBLE_PROVIDERS, true ) && 'none' === $this->get_key_status( $explicit_provider, $settings ) && self::is_wp_ai_client_available( $explicit_provider ) ) {
			// Explicit provider without a BYOK key, but available in native WP AI Client: bind strictly to that provider.
			$use_wp_client          = true;
			$native_provider_filter = $explicit_provider;
		}

		if ( $use_wp_client ) {
			$pref_model = ( 'wp_ai_client' !== $target_provider && ! empty( $settings[ $target_provider . '_model' ] ) ) ? trim( (string) $settings[ $target_provider . '_model' ] ) : '';
			$res        = $this->call_wp_ai_client( $messages, $system_prompt, $pref_model, $native_provider_filter );
		} elseif ( 'anthropic' === $target_provider ) {
			$res = $this->call_anthropic( $messages, $system_prompt, $settings );
		} elseif ( 'google' === $target_provider ) {
			$res = $this->call_google( $messages, $system_prompt, $settings );
		} else {
			$res = $this->call_openai_compatible( $target_provider, $messages, $system_prompt, $settings );
		}

		$fallback_model = ! empty( $settings[ $target_provider . '_model' ] ) ? trim( (string) $settings[ $target_provider . '_model' ] ) : $providers[ $target_provider ]['default_model'];
		if ( is_wp_error( $res ) ) {
			$this->log_usage( $scope, $use_wp_client ? ( '' !== $native_provider_filter ? 'wp_ai_client:' . $native_provider_filter : 'wp_ai_client' ) : $target_provider, $use_wp_client ? 'unavailable' : $fallback_model, 'error', null, $res->get_error_message() );
		} else {
			$logged_provider = ! empty( $res['provider'] ) ? $res['provider'] : $target_provider;
			$logged_model    = ! empty( $res['model'] ) ? $res['model'] : 'unavailable';
			$logged_tokens   = array_key_exists( 'tokens', $res ) ? $res['tokens'] : null;
			$this->log_usage( $scope, $logged_provider, $logged_model, 'ok', $logged_tokens, '' );
		}
		return $res;
	}

	/**
	 * Generate text via the native WordPress 7.0+ AI Client (wp_ai_client_prompt()).
	 * Uses is_callable() because WP_AI_Client_Prompt_Builder exposes fluent methods via __call().
	 *
	 * @param array  $messages        Conversation history.
	 * @param string $system_prompt   System instruction.
	 * @param string $preferred_model Optional model preference hint.
	 * @param string $provider_id     Optional explicit provider ID constraint.
	 * @return array|WP_Error
	 */
	/**
	 * Normalize a multi-turn conversation so that:
	 * 1. Empty/invalid entries are discarded.
	 * 2. Leading assistant/model turns are stripped so index 0 is always 'user'.
	 * 3. Consecutive turns with the same role are merged so roles strictly alternate.
	 *
	 * @param array $messages Raw messages array.
	 * @return array
	 */
	public static function normalize_messages( $messages ) {
		$clean = array();
		foreach ( (array) $messages as $m ) {
			if ( ! is_array( $m ) || ! isset( $m['content'] ) ) {
				continue;
			}
			$txt = trim( (string) $m['content'] );
			if ( '' === $txt ) {
				continue;
			}
			$role = ( isset( $m['role'] ) && 'assistant' === $m['role'] ) ? 'assistant' : 'user';
			if ( empty( $clean ) && 'user' !== $role ) {
				continue;
			}
			$last_idx = count( $clean ) - 1;
			if ( $last_idx >= 0 && $clean[ $last_idx ]['role'] === $role ) {
				$clean[ $last_idx ]['content'] .= "\n\n" . $txt;
			} else {
				$clean[] = array(
					'role'    => $role,
					'content' => $txt,
				);
			}
		}
		return $clean;
	}

	private function call_wp_ai_client( $messages, $system_prompt, $preferred_model = '', $provider_id = '' ) {
		if ( ! function_exists( 'wp_ai_client_prompt' ) ) {
			return new WP_Error( 'aryasutra_wp_ai_unavailable', __( 'WordPress AI Client requires WordPress 7.0 or later. Configure a BYOK provider key in AI Providers.', 'aryasutra-ai' ) );
		}

		$normalized = self::normalize_messages( $messages );
		if ( empty( $normalized ) ) {
			return new WP_Error( 'aryasutra_empty_prompt', __( 'Prompt cannot be empty.', 'aryasutra-ai' ) );
		}
		$last_turn = array_pop( $normalized );
		if ( 'user' !== $last_turn['role'] ) {
			return new WP_Error( 'aryasutra_invalid_turn', __( 'The final message must be from the user.', 'aryasutra-ai' ) );
		}
		// Safety invariant: history passed to with_history() must start with 'user' and end with 'assistant'.
		while ( ! empty( $normalized ) && 'user' !== $normalized[0]['role'] ) {
			array_shift( $normalized );
		}
		while ( ! empty( $normalized ) && 'assistant' !== $normalized[ count( $normalized ) - 1 ]['role'] ) {
			array_pop( $normalized );
		}

		try {
			$builder = wp_ai_client_prompt( $last_turn['content'] );
			if ( ! is_object( $builder ) ) {
				return new WP_Error( 'aryasutra_wp_ai_unavailable', __( 'WordPress AI Client could not initialize a prompt builder.', 'aryasutra-ai' ) );
			}

			// Preserve multi-turn role history via native with_history() and official DTOs.
			if ( ! empty( $normalized ) && is_callable( array( $builder, 'with_history' ) ) ) {
				$history_msgs = array();
				$has_part     = class_exists( 'WordPress\\AiClient\\Messages\\DTO\\MessagePart' );
				$has_user_dto = class_exists( 'WordPress\\AiClient\\Messages\\DTO\\UserMessage' );
				$has_mod_dto  = class_exists( 'WordPress\\AiClient\\Messages\\DTO\\ModelMessage' );
				$has_generic  = class_exists( 'WordPress\\AiClient\\Messages\\DTO\\Message' ) && class_exists( 'WordPress\\AiClient\\Messages\\Enums\\MessageRoleEnum' );

				if ( $has_part && $has_user_dto && $has_mod_dto ) {
					foreach ( $normalized as $hm ) {
						$part           = new \WordPress\AiClient\Messages\DTO\MessagePart( $hm['content'] );
						$history_msgs[] = ( 'assistant' === $hm['role'] )
							? new \WordPress\AiClient\Messages\DTO\ModelMessage( array( $part ) )
							: new \WordPress\AiClient\Messages\DTO\UserMessage( array( $part ) );
					}
					$builder = $builder->with_history( ...$history_msgs );
				} elseif ( $has_part && $has_generic ) {
					foreach ( $normalized as $hm ) {
						$part           = new \WordPress\AiClient\Messages\DTO\MessagePart( $hm['content'] );
						$role_enum      = ( 'assistant' === $hm['role'] )
							? \WordPress\AiClient\Messages\Enums\MessageRoleEnum::model()
							: \WordPress\AiClient\Messages\Enums\MessageRoleEnum::user();
						$history_msgs[] = new \WordPress\AiClient\Messages\DTO\Message( $role_enum, array( $part ) );
					}
					$builder = $builder->with_history( ...$history_msgs );
				}
			}

			if ( '' !== trim( (string) $system_prompt ) && is_callable( array( $builder, 'using_system_instruction' ) ) ) {
				$builder = $builder->using_system_instruction( (string) $system_prompt );
			}
			if ( '' !== $provider_id && 'wp_ai_client' !== $provider_id && is_callable( array( $builder, 'using_provider' ) ) ) {
				$builder = $builder->using_provider( sanitize_key( $provider_id ) );
			}
			if ( '' !== $preferred_model && 'auto' !== $preferred_model && is_callable( array( $builder, 'using_model_preference' ) ) ) {
				$builder = $builder->using_model_preference( $preferred_model );
			}
			if ( is_callable( array( $builder, 'is_supported_for_text_generation' ) ) && true !== $builder->is_supported_for_text_generation() ) {
				return new WP_Error( 'aryasutra_wp_ai_unconfigured', __( 'No compatible text-generation AI provider is configured in WordPress Settings -> Connectors.', 'aryasutra-ai' ) );
			}

			$reply_text = '';
			$res_prov   = '' !== $provider_id ? ( 'wp_ai_client:' . sanitize_key( $provider_id ) ) : 'wp_ai_client';
			$res_model  = 'unavailable';
			$res_tokens = null;

			if ( is_callable( array( $builder, 'generate_text_result' ) ) ) {
				$result = $builder->generate_text_result();
				if ( is_wp_error( $result ) ) {
					return new WP_Error( 'aryasutra_wp_ai_error', sanitize_text_field( self::redact_secrets( $result->get_error_message() ) ) );
				}
				if ( is_object( $result ) ) {
					if ( is_callable( array( $result, 'toText' ) ) ) {
						$reply_text = trim( (string) $result->toText() );
					}
					if ( is_callable( array( $result, 'getProviderMetadata' ) ) ) {
						$pm = $result->getProviderMetadata();
						if ( is_object( $pm ) && is_callable( array( $pm, 'getId' ) ) && '' !== (string) $pm->getId() ) {
							$res_prov = 'wp_ai_client:' . sanitize_key( (string) $pm->getId() );
						}
					}
					if ( is_callable( array( $result, 'getModelMetadata' ) ) ) {
						$mm = $result->getModelMetadata();
						if ( is_object( $mm ) && is_callable( array( $mm, 'getId' ) ) && '' !== (string) $mm->getId() ) {
							$res_model = sanitize_text_field( (string) $mm->getId() );
						}
					}
					if ( is_callable( array( $result, 'getTokenUsage' ) ) ) {
						$tu = $result->getTokenUsage();
						if ( is_object( $tu ) ) {
							$pt = is_callable( array( $tu, 'getPromptTokens' ) ) ? $tu->getPromptTokens() : null;
							$ct = is_callable( array( $tu, 'getCompletionTokens' ) ) ? $tu->getCompletionTokens() : null;
							$tt = is_callable( array( $tu, 'getTotalTokens' ) ) ? $tu->getTotalTokens() : null;
							if ( null !== $tt && ( null === $pt || null === $ct || (int) $tt >= ( (int) $pt + (int) $ct ) ) ) {
								$res_tokens = absint( $tt );
							} elseif ( null !== $pt || null !== $ct ) {
								$res_tokens = absint( $pt ) + absint( $ct );
							}
						}
					}
				}
			} elseif ( is_callable( array( $builder, 'generate_text' ) ) ) {
				$text = $builder->generate_text();
				if ( is_wp_error( $text ) ) {
					return new WP_Error( 'aryasutra_wp_ai_error', sanitize_text_field( self::redact_secrets( $text->get_error_message() ) ) );
				}
				$reply_text = trim( (string) $text );
			} else {
				return new WP_Error( 'aryasutra_wp_ai_unavailable', __( 'WordPress AI Client text-generation method is unavailable.', 'aryasutra-ai' ) );
			}

			if ( '' === $reply_text ) {
				return new WP_Error( 'aryasutra_wp_ai_empty', __( 'The AI provider returned an empty response.', 'aryasutra-ai' ) );
			}

			return array(
				'reply'    => $reply_text,
				'provider' => $res_prov,
				'model'    => $res_model,
				'tokens'   => $res_tokens,
			);
		} catch ( \Throwable $e ) {
			return new WP_Error( 'aryasutra_wp_ai_exception', __( 'WordPress AI Client encountered an unexpected error.', 'aryasutra-ai' ) );
		}
	}

	private function call_openai_compatible( $provider, $messages, $system_prompt, $settings ) {
		$providers = $this->get_providers();
		$api_key   = $this->resolve_api_key( $provider, $settings );
		$model     = ! empty( $settings[ $provider . '_model' ] ) ? trim( (string) $settings[ $provider . '_model' ] ) : $providers[ $provider ]['default_model'];
		$endpoint  = ( 'custom' === $provider ) ? trim( (string) $settings['custom_endpoint'] ) : $providers[ $provider ]['endpoint'];

		if ( '' === $endpoint ) {
			return new WP_Error( 'aryasutra_no_endpoint', __( 'API endpoint is not configured.', 'aryasutra-ai' ) );
		}
		if ( 'custom' !== $provider && '' === $api_key ) {
			return new WP_Error( 'aryasutra_no_key', __( 'API key is not configured for the selected provider.', 'aryasutra-ai' ) );
		}

		$payload_messages = array();
		if ( '' !== trim( (string) $system_prompt ) ) {
			$payload_messages[] = array( 'role' => 'system', 'content' => (string) $system_prompt );
		}
		foreach ( self::normalize_messages( $messages ) as $m ) {
			$payload_messages[] = array(
				'role'    => $m['role'],
				'content' => $m['content'],
			);
		}

		$headers = array(
			'Content-Type' => 'application/json',
			'Accept'       => 'application/json',
		);
		if ( '' !== $api_key ) {
			$headers['Authorization'] = 'Bearer ' . $api_key;
		}

		$response = $this->safe_post(
			$endpoint,
			array(
				'timeout' => 45,
				'headers' => $headers,
				'body'    => wp_json_encode( array( 'model' => $model, 'messages' => $payload_messages ) ),
			),
			$provider
		);
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( $code >= 400 || ! is_array( $data ) || empty( $data['choices'][0]['message']['content'] ) ) {
			if ( isset( $data['error']['message'] ) ) {
				$err_msg = (string) $data['error']['message'];
			} elseif ( isset( $data['detail'] ) ) {
				$err_msg = (string) $data['detail'];
			} else {
				/* translators: %d: HTTP status code returned by the AI provider. */
				$err_msg = sprintf( __( 'AI provider returned HTTP %d.', 'aryasutra-ai' ), $code );
			}
			return new WP_Error( 'aryasutra_api_error', sanitize_text_field( self::redact_secrets( $err_msg ) ) );
		}
		$tokens = isset( $data['usage']['total_tokens'] ) ? absint( $data['usage']['total_tokens'] ) : null;
		return array(
			'reply'    => trim( (string) $data['choices'][0]['message']['content'] ),
			'provider' => $provider,
			'model'    => $model,
			'tokens'   => $tokens,
		);
	}

	private function call_anthropic( $messages, $system_prompt, $settings ) {
		$api_key = $this->resolve_api_key( 'anthropic', $settings );
		$model   = ! empty( $settings['anthropic_model'] ) ? trim( (string) $settings['anthropic_model'] ) : 'claude-3-5-sonnet-latest';
		if ( '' === $api_key ) {
			return new WP_Error( 'aryasutra_no_key', __( 'Anthropic API key is not configured.', 'aryasutra-ai' ) );
		}

		$payload_messages = array();
		foreach ( self::normalize_messages( $messages ) as $m ) {
			$payload_messages[] = array(
				'role'    => $m['role'],
				'content' => $m['content'],
			);
		}
		$body = array(
			'model'      => $model,
			'max_tokens' => 2048,
			'messages'   => $payload_messages,
		);
		if ( '' !== trim( (string) $system_prompt ) ) {
			$body['system'] = (string) $system_prompt;
		}

		$response = $this->safe_post(
			// phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- Intentional BYOK compatibility fallback for WP < 7.0 or direct provider selection.
			'https://api.anthropic.com/v1/messages',
			array(
				'timeout' => 45,
				'headers' => array(
					'Content-Type'      => 'application/json',
					'x-api-key'         => $api_key,
					'anthropic-version' => '2023-06-01',
				),
				'body'    => wp_json_encode( $body ),
			),
			'anthropic'
		);
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( $code >= 400 || ! is_array( $data ) || empty( $data['content'][0]['text'] ) ) {
			if ( isset( $data['error']['message'] ) ) {
				$err_msg = (string) $data['error']['message'];
			} else {
				/* translators: %d: HTTP status code returned by Anthropic API. */
				$err_msg = sprintf( __( 'Anthropic API returned HTTP %d.', 'aryasutra-ai' ), $code );
			}
			return new WP_Error( 'aryasutra_api_error', sanitize_text_field( self::redact_secrets( $err_msg ) ) );
		}
		$tokens = null;
		if ( isset( $data['usage']['input_tokens'] ) || isset( $data['usage']['output_tokens'] ) ) {
			$tokens = absint( isset( $data['usage']['input_tokens'] ) ? $data['usage']['input_tokens'] : 0 ) + absint( isset( $data['usage']['output_tokens'] ) ? $data['usage']['output_tokens'] : 0 );
		}
		return array(
			'reply'    => trim( (string) $data['content'][0]['text'] ),
			'provider' => 'anthropic',
			'model'    => $model,
			'tokens'   => $tokens,
		);
	}

	private function call_google( $messages, $system_prompt, $settings ) {
		$api_key = $this->resolve_api_key( 'google', $settings );
		$model   = ! empty( $settings['google_model'] ) ? trim( (string) $settings['google_model'] ) : 'gemini-2.5-flash';
		if ( '' === $api_key ) {
			return new WP_Error( 'aryasutra_no_key', __( 'Google Gemini API key is not configured.', 'aryasutra-ai' ) );
		}

		$contents = array();
		foreach ( self::normalize_messages( $messages ) as $m ) {
			$contents[] = array(
				'role'  => ( 'assistant' === $m['role'] ) ? 'model' : 'user',
				'parts' => array( array( 'text' => $m['content'] ) ),
			);
		}
		$body = array( 'contents' => $contents );
		if ( '' !== trim( (string) $system_prompt ) ) {
			$body['systemInstruction'] = array( 'parts' => array( array( 'text' => (string) $system_prompt ) ) );
		}

		// phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- Intentional BYOK compatibility fallback for WP < 7.0 or direct provider selection.
		$url      = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode( $model ) . ':generateContent?key=' . rawurlencode( $api_key );
		$response = $this->safe_post(
			$url,
			array(
				'timeout' => 45,
				'headers' => array( 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode( $body ),
			),
			'google'
		);
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( $code >= 400 || ! is_array( $data ) || empty( $data['candidates'][0]['content']['parts'][0]['text'] ) ) {
			if ( isset( $data['error']['message'] ) ) {
				$err_msg = (string) $data['error']['message'];
			} else {
				/* translators: %d: HTTP status code returned by Google Gemini API. */
				$err_msg = sprintf( __( 'Google Gemini API returned HTTP %d.', 'aryasutra-ai' ), $code );
			}
			return new WP_Error( 'aryasutra_api_error', sanitize_text_field( self::redact_secrets( $err_msg ) ) );
		}

		$tokens = null;
		if ( isset( $data['usageMetadata']['totalTokenCount'] ) ) {
			$tokens = absint( $data['usageMetadata']['totalTokenCount'] );
		} elseif ( isset( $data['usageMetadata']['promptTokenCount'] ) || isset( $data['usageMetadata']['candidatesTokenCount'] ) ) {
			$tokens = absint( isset( $data['usageMetadata']['promptTokenCount'] ) ? $data['usageMetadata']['promptTokenCount'] : 0 )
				+ absint( isset( $data['usageMetadata']['candidatesTokenCount'] ) ? $data['usageMetadata']['candidatesTokenCount'] : 0 )
				+ absint( isset( $data['usageMetadata']['thoughtsTokenCount'] ) ? $data['usageMetadata']['thoughtsTokenCount'] : 0 );
		}
		return array(
			'reply'    => trim( (string) $data['candidates'][0]['content']['parts'][0]['text'] ),
			'provider' => 'google',
			'model'    => $model,
			'tokens'   => $tokens,
		);
	}
}

}
