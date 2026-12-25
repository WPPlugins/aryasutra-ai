=== AryaSutra AI – Chatbot, Content Studio & MCP ===
Contributors: aryawp
Tags: ai chatbot, mcp, content generator, openai, gemini
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

BYOK AI chatbot, Content Studio, Admin AI Workspace, and direct WordPress MCP server with Draft-Only safety and conflict-safe 1-click Undo.

== Description ==

**AryaSutra AI** by [AryaWP](https://aryawp.in/plugins/aryasutra/) connects your WordPress site with the native WordPress 7.0+ AI Client or your own AI provider API keys (Bring Your Own Key) and exposes a direct, permission-checked WordPress Model Context Protocol (MCP) server.

All features listed below are included free under the GPLv2+ license with no artificial usage caps, no trial timeouts, and no mandatory external relay server.

= Key Features =

* **Hybrid WordPress 7.0+ AI Client & BYOK Providers:** Uses the native WordPress 7.0+ AI Client (`wp_ai_client_prompt()` via **Settings -> Connectors**) first when enabled and configured—including multi-turn `with_history()` and real token/provider/model metadata via `generate_text_result()`. Retains Bring Your Own Key (BYOK) compatibility fallback for OpenAI, Google Gemini, Anthropic Claude, Mistral AI, NVIDIA NIM, and SSRF-protected Custom OpenAI-compatible HTTPS endpoints on WordPress 6.0–6.9 or for providers not registered in Core.
* **Content-Aware AI Chatbot:** Deploy a floating popup widget or inline `[aryasutra_chatbot]` shortcode with live admin preview, customizable welcome/system prompts, Customer Care Prompt Template, safe Markdown rendering, browser conversation memory, per-IP rate limiting, maximum message length, and customizable GDPR/privacy notice.
* **Direct WordPress MCP Server (`/wp-json/aryasutra/v1/mcp`):** JSON-RPC 2.0 over HTTP POST (128 KB max payload) authenticated with native WordPress Application Passwords (`Users -> Profile -> Application Passwords`). Includes 12 curated tools with central per-tool capability checks, object-level draft/private/password-protected content isolation, Draft-Only safety mode, active SEO plugin detection, and conflict-safe 1-click Undo history.
* **Content Studio:** Generate structured article drafts from a topic, tone, and chosen provider. AI HTML output is sanitized server-side via `wp_kses_post()` before saving as a WordPress Draft.
* **Admin AI Workspace:** Chat directly with any configured AI provider inside WordPress Admin.
* **Usage & Error Insights:** Review the last 100 API calls with provider, model, token counts (displayed as `—` when unavailable rather than fabricated zeros), and secret-redacted status details.

= 12 Included MCP Tools =

1. `get_site_info` — Site title, tagline, URL, and WordPress version.
2. `get_post_types` — Public registered post types.
3. `list_posts` — List authorized posts/pages by type.
4. `search_posts` — Search published content and authorized drafts.
5. `get_post` — Inspect an authorized post (SEO metadata included only when user holds `edit_post`).
6. `create_post` — Create a post/page (strictly enforces Draft-Only mode and `create_posts`/`publish_posts` capabilities for both `publish` and `private`).
7. `update_post` — Update title/content only (rejects protected fields such as `status`, `post_author`, `post_type`, `ID`) with before-snapshot logging for 1-click Undo.
8. `update_seo_meta` — Update SEO title/description strictly for the active supported SEO plugin (Rank Math / Arya SEO Pro, Yoast SEO, All in One SEO, SEOPress, Slim SEO, or The SEO Framework) with conflict-aware Undo.
9. `list_categories` — List categories and post counts.
10. `list_tags` — List tags and post counts.
11. `list_media` — List Media Library items (requires `upload_files` and filters unreadable parent posts).
12. `list_comments` — List comments with minimized author data (requires `moderate_comments`; excludes emails, IPs, and unreadable/orphaned parent posts).

= Links & Documentation =

* Plugin Page: https://aryawp.in/plugins/aryasutra/
* Documentation: https://aryawp.in/docs/aryasutra/
* Optional Pro Add-on (AryaSutra AI Pro): https://aryawp.in/plugins/aryasutra-pro/

= External Services & Privacy Disclosure =

AryaSutra AI does **not** transmit website data, prompts, or telemetry to AryaWP servers. External network requests occur only when you test a connection, generate content, chat in Admin Workspace, or when a visitor submits a message to an enabled chatbot.

When the native WordPress 7.0+ AI Client is active, requests are dispatched through your WordPress Core Connectors configuration (`Settings -> Connectors`). When using the BYOK fallback or an explicit BYOK provider, user prompts, conversation history, and (when Content-Aware Context is enabled) snippets of matching public non-password-protected published posts/pages are sent directly from your WordPress server along with your configured API key to the third-party provider you choose:

* **OpenAI API** (`https://api.openai.com/v1/chat/completions`) — Chat and content generation. [Terms of Use](https://openai.com/policies/terms-of-use) | [Privacy Policy](https://openai.com/policies/privacy-policy)
* **Google Gemini API** (`https://generativelanguage.googleapis.com/`) — Chat and content generation. [API Terms](https://ai.google.dev/gemini-api/terms) | [Privacy Policy](https://policies.google.com/privacy)
* **Anthropic Claude API** (`https://api.anthropic.com/v1/messages`) — Chat and content generation. [Terms of Service](https://www.anthropic.com/legal/consumer-terms) | [Privacy Policy](https://www.anthropic.com/legal/privacy)
* **Mistral AI API** (`https://api.mistral.ai/v1/chat/completions`) — Chat and content generation. [Terms of Service](https://legal.mistral.ai/terms/get-started/) | [Privacy Policy](https://legal.mistral.ai/terms/privacy-policy)
* **NVIDIA NIM API** (`https://integrate.api.nvidia.com/v1/chat/completions`) — Chat and content generation using models available on your NVIDIA account. [Terms](https://developer.nvidia.com/legal/terms) | [Privacy Policy](https://www.nvidia.com/en-us/about-nvidia/privacy-policy/)
* **Custom OpenAI-Compatible Endpoint** — Sends chat payloads only to the explicit HTTPS endpoint URL you configure (credentials in URLs, private/local IPs, and IPv4-mapped IPv6 loopback addresses are blocked by default for SSRF protection).

You are responsible for your third-party provider account, API usage fees, and informing visitors via your privacy policy and chatbot privacy notice.

== Installation ==

1. Upload and install **AryaSutra AI** via **Plugins -> Add New**, then click **Activate**.
2. Open **AryaSutra AI** in the WordPress admin menu.
3. On WordPress 7.0+, configure a provider under **Settings -> Connectors** to use the native WordPress AI Client automatically. On WordPress 6.0–6.9 (or to choose a provider directly), go to **AryaSutra AI -> AI Providers**, enter your API key (or define a `wp-config.php` constant), save, and click **Test Connection**.
4. Open **Chatbot**, customize your welcome message and system prompt, preview changes live, and either enable the floating popup or place `[aryasutra_chatbot]` on any page.
5. Open **MCP Server** to copy `/wp-json/aryasutra/v1/mcp` and review **Draft-Only Safety Mode** and **Editor Access**.
6. Create a WordPress Application Password under **Users -> Profile -> Application Passwords** to authenticate compatible MCP clients over HTTPS.

== Frequently Asked Questions ==

= Is AryaSutra AI free? =
Yes. AryaSutra AI is free open-source software licensed under GPLv2 or later and works independently with all listed features.

= Do I need an AI API key? =
On WordPress 7.0+, if you have already configured a text-generation provider under **Settings -> Connectors**, AryaSutra AI uses it automatically with no extra API key needed. On WordPress 6.0–6.9 (or for direct BYOK providers), supply your own API key under **AI Providers**. The WordPress MCP Server authenticates via WordPress Application Passwords and requires no AI key.

= Which AI providers are supported? =
The native WordPress 7.0+ AI Client (`Settings -> Connectors`), plus BYOK compatibility connectors for OpenAI, Google Gemini, Anthropic Claude, Mistral AI, NVIDIA NIM, and Custom OpenAI-compatible HTTPS endpoints.

= Does AryaSutra AI send data to external AI providers? =
Yes. When AI chat or content generation is invoked, prompts, conversation history, and matched public site snippets are sent to the configured AI provider (via WordPress Core AI Client or direct BYOK request).

= Does AryaWP receive my website content or track usage? =
No. AryaSutra AI contains zero telemetry, tracking, or background communication with AryaWP servers.

= What is the MCP endpoint and how do I authenticate? =
The endpoint is `https://your-site.com/wp-json/aryasutra/v1/mcp` (JSON-RPC 2.0 over HTTP POST, max 128 KB payload). Note: This free plugin implements HTTP POST JSON-RPC 2.0 with WordPress Application Passwords over HTTPS (it does not implement full Streamable HTTP SSE or OAuth 2.1).

= What does Draft-Only mode do? =
When enabled (default ON), `create_post` strictly accepts only `status = 'draft'` and rejects `publish`, `private`, or `pending` requests server-side regardless of any argument sent by the MCP client. Even when Draft-Only mode is disabled, both `publish` and `private` require the post type's `publish_posts` capability.

= How does Conflict-Safe 1-Click Undo work? =
Every `create_post`, `update_post`, and `update_seo_meta` action records prior state, `post_modified_gmt`, and (for SEO meta) the exact written values. Clicking **Undo** revalidates permissions and refuses to overwrite newer human edits if the timestamp or SEO metadata has changed.

= Is AryaSutra AI Pro required? =
No. AryaSutra AI operates completely independently. AryaSutra AI Pro is an optional commercial companion available at [AryaWP](https://aryawp.in/plugins/aryasutra-pro/).

= How can I uninstall AryaSutra AI cleanly? =
Deactivate and delete the plugin in **Plugins**. By default, `uninstall.php` removes `aryasutra_settings`, `aryasutra_mcp_history`, `aryasutra_usage_logs`, and plugin rate-limit transients while leaving all WordPress posts, pages, and media untouched. Check **Keep AryaSutra settings and logs when uninstalling** in **AI Providers** to retain settings.

== Screenshots ==

1. AryaSutra AI Control Studio dashboard with Quick Start checklist and status cards.
2. AI Providers screen with WordPress 7.0+ AI Client readiness, masked BYOK keys, wp-config.php constant support, and Test Connection.
3. Chatbot settings with Customer Care prompt template and live inline preview.
4. Direct WordPress MCP Server with 12-tool capability matrix, Draft-Only mode, and conflict-safe 1-click Undo history.
5. Content Studio article generator and Admin AI Workspace.
6. Usage & Error Insights showing the last 100 secret-redacted API calls.

== Changelog ==

= 1.0.4 =
* Compliance: Updated Mistral AI Terms of Service and Privacy Policy links in `readme.txt` to Mistral's active legal portal (`https://legal.mistral.ai/terms/get-started/` and `https://legal.mistral.ai/terms/privacy-policy`) and formatted the optional Pro link cleanly.

= 1.0.3 =
* AI Client: Added native WordPress 7.0+ AI Client integration (`wp_ai_client_prompt()`) using `is_callable()` (fixing magic `__call()` detection on `WP_AI_Client_Prompt_Builder`), deterministic `is_supported_for_text_generation()` checks (no `'ping'` probe), native-first routing when `prefer_wp_ai_client` is enabled (even if an older BYOK key is saved), role-preserving multi-turn history via `with_history()` + official DTOs, and real provider/model/token-usage extraction via `generate_text_result()` (recording `null` / `—` when unavailable instead of fabricating `0`).
* Security: Fixed MCP `create_post` capability enforcement so `publish` and `private` both require the post type's `publish_posts` capability, invalid statuses are rejected, and Draft-Only mode strictly allows only `draft` (rejecting `publish`, `private`, and `pending`).
* Security: Hardened MCP `handle_mcp()` with 128 KB payload limit and JSON-RPC `id`/`params` validation; hardened `update_post` to reject protected fields (`status`, `post_status`, `post_author`, `post_type`, `ID`) and unreadable statuses; hardened `get_post` to withhold SEO meta without `edit_post`; hardened `update_seo_meta` with length bounds, permitted post-type check, and conflict-aware SEO meta Undo; filtered unreadable parent posts in `list_media` and orphaned/unreadable comments in `list_comments`.
* Security: Hardened `validate_endpoint_url()` to reject URLs containing embedded userinfo and IPv4-mapped IPv6 loopback/private addresses; added query-key redaction in `redact_secrets()`; added 64 KB body limit and final-user-turn check to `/admin-chat`.
* Internationalisation: Renamed plugin folder to `aryasutra-ai/`, main file to `aryasutra-ai.php`, `Plugin Name` to `AryaSutra AI – Chatbot, Content Studio & MCP`, `Text Domain: aryasutra-ai`, and migrated all translation calls from `aryasutra` to `aryasutra-ai` while keeping internal options, REST routes, classes, and shortcodes backward-compatible.
* Improvement: Localized remaining JavaScript media/error fallback strings, fixed Dashboard native AI Client readiness badge, and retained official links to Plugin Page, Documentation (`aryawp.in/docs/aryasutra/`), and optional AryaSutra AI Pro.

= 1.0.2 =
* Compliance: Updated `Tested up to` header to WordPress 7.2.
* Compliance: Added missing `translators:` comments for placeholder i18n strings in `class-aryasutra-core.php`.
* Compliance: Prefixed all global variables in `uninstall.php`.
* Security/PHPCS: Sanitized `$_POST['custom_endpoint']` and `$_FILES['chatbot_mascot_file']['tmp_name']`.
* Compliance: Documented intentional BYOK direct provider connector lines.

= 1.0.1 =
* Security: Added central per-tool capability enforcement across all 12 MCP tools, object-level draft/private/password filtering, active SEO plugin adapter, conflict-safe Undo revalidation, SSRF protection, secret redaction, public chatbot hardening, Content Studio validation, and mascot MIME checking.
* Improvement: Removed third-party promotional provider banners, improved JSON-RPC 2.0 compliance, removed `jquery` admin dependency, added keyboard accessibility, and added optional uninstall data preservation.

= 1.0.0 =
* Initial baseline build of AryaSutra AI.
