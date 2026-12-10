<?php
/**
 * Plugin settings (one option row). Each admin form sends only its own fields;
 * everything else keeps its saved value.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FTVS_Settings {

	const OPTION   = 'ftvs_settings';
	const LAYOUTS  = array( 'showcase', 'coverflow', 'list', 'row', 'grid', 'stories', 'library' );
	const MLAYOUTS = array( 'auto', 'same', 'showcase', 'coverflow', 'list', 'row', 'grid', 'stories', 'library' );
	const STYLES   = array( 'bold', 'soft', 'minimal' );
	const SOURCES  = array( 'gideo', 'faithstream', 'youtube', 'demo' );

	/** Parts of a section whose text size and color can be changed. */
	const TEXT_PARTS = array( 'heading', 'eyebrow', 'series', 'card', 'text', 'meta' );

	public static function defaults() {
		return array(
			// Which church, and where its videos live.
			'source'        => '',
			'account_id'    => '',
			'tv_url'        => '',
			'fs_url'        => '',
			'fs_tenant'     => '',
			'yt_channel'    => '',
			'yt_playlists'  => array(),
			'yt_key'        => '',
			'church_name'   => '',
			'church_logo'   => '',
			// What the platform's plan includes (Faith Stream sends it; null = not known).
			'features'      => null,
			// Look & feel defaults for every section.
			'accent'        => '#C40D3C',
			'layout'        => 'showcase',
			'mobile_layout' => 'auto',
			'theme'         => 'dark',
			'style'         => 'bold',
			'font'          => 'brand',
			'label'         => '',
			'badge'         => 'New',
			'powered_by'    => self::direct_edition() ? 1 : 0, // wordpress.org: credits are opt-in
			// Text sizes and colors: part => { size, color }; empty means the built-in look.
			'text'          => array(),
			// The player.
			'next_title'    => '',
			'next_steps'    => array(),
			// A button for one series only: series id => { label, url } (shown first after that series).
			'series_steps'  => array(),
			'share'         => 1,
			'resume'        => 1,
			'upnext'        => 1,
			// Counting plays: on this site's dashboard, and in Faith Stream's own reports.
			'count_plays'   => 1,
			'report_plays'  => self::direct_edition() ? 1 : 0, // wordpress.org: sending anything out is opt-in
			'stats_email'   => 0,
			// Sunday live.
			'services'       => array(),
			'service_length' => 90,
			'live_channel'   => '',
			'live_url'       => '',
			'live_bar'       => 0,
			'live_page'      => '',
			// People watching the live service on the website can be counted present (Faith Stream).
			'checkin'        => 1,
			// Pages for every message, and the podcast feed.
			'watch_page_id'  => 0,
			// The whole channel on one page (FTVS_Channel): its name and logo in the bar, the dimmed photo behind
			// the rows, and each home row's layout (row id => hero|slider|tiles|videos|hide; missing = automatic).
			'channel_name'     => '',
			'channel_logo'     => '',
			'channel_backdrop' => 1,
			'channel_rows'     => array(),
			'podcast'        => 0,
			'podcast_title'  => '',
			'podcast_author' => '',
			'podcast_image'  => '',
			// Follow-up: "Remind me" sign-ups and new-video notices go to the church's funnels.
			'remind'         => 0,
			'remind_webhook' => '',
			'remind_consent' => '',
			'new_webhook'    => '',
			// Health.
			'alert_email'    => 1,
			// Plumbing.
			'cache_minutes'  => 15,
			'update_token'   => '',
		);
	}

	public static function all() {
		$saved = get_option( self::OPTION, array() );
		return wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
	}

	public static function get( $key ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	/** Merge changes into the saved settings, always through sanitize() (also outside the admin). */
	public static function update( $changes ) {
		update_option( self::OPTION, self::sanitize( array_merge( self::all(), $changes ) ) );
	}

	public static function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();
		$old   = self::all();
		$out   = $old;

		if ( isset( $input['source'] ) ) {
			$out['source'] = in_array( $input['source'], self::SOURCES, true ) ? $input['source'] : '';
		}
		if ( isset( $input['yt_channel'] ) ) {
			$out['yt_channel'] = preg_replace( '/[^A-Za-z0-9@._-]/', '', (string) $input['yt_channel'] );
		}
		if ( isset( $input['yt_playlists'] ) ) {
			$out['yt_playlists'] = array_values( array_filter( array_map( 'strval', (array) $input['yt_playlists'] ), array( 'FTVS_YouTube_Client', 'is_playlist' ) ) );
		}
		if ( isset( $input['yt_key'] ) && '' !== trim( (string) $input['yt_key'] ) ) {
			$out['yt_key'] = preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $input['yt_key'] );
		}
		if ( ! empty( $input['yt_key_remove'] ) ) {
			$out['yt_key'] = '';
		}
		if ( array_key_exists( 'features', $input ) ) {
			$out['features'] = is_array( $input['features'] ) ? array_values( array_filter( array_map( 'sanitize_key', $input['features'] ) ) ) : null;
		}
		if ( isset( $input['account_id'] ) ) {
			$out['account_id'] = preg_replace( '/[^A-Za-z0-9_-]/', '', $input['account_id'] );
		}
		foreach ( array( 'tv_url', 'fs_url', 'church_logo', 'channel_logo', 'live_url', 'live_page', 'podcast_image', 'remind_webhook', 'new_webhook' ) as $key ) {
			if ( isset( $input[ $key ] ) ) {
				$out[ $key ] = untrailingslashit( esc_url_raw( trim( $input[ $key ] ) ) );
			}
		}
		if ( isset( $out['fs_url'] ) ) {
			$out['fs_url'] = self::secure_url( $out['fs_url'] );
		}
		if ( isset( $input['fs_tenant'] ) ) {
			$out['fs_tenant'] = preg_replace( '/[^a-z0-9-]/', '', strtolower( $input['fs_tenant'] ) );
		}
		foreach ( array( 'church_name', 'channel_name', 'label', 'badge', 'next_title', 'podcast_title', 'podcast_author', 'live_channel' ) as $key ) {
			if ( isset( $input[ $key ] ) ) {
				$out[ $key ] = sanitize_text_field( $input[ $key ] );
			}
		}
		if ( isset( $input['accent'] ) ) {
			$hex           = sanitize_hex_color( $input['accent'] );
			$out['accent'] = $hex ? strtoupper( $hex ) : $old['accent'];
		}
		if ( isset( $input['layout'] ) && in_array( $input['layout'], self::LAYOUTS, true ) ) {
			$out['layout'] = $input['layout'];
		}
		if ( isset( $input['mobile_layout'] ) && in_array( $input['mobile_layout'], self::MLAYOUTS, true ) ) {
			$out['mobile_layout'] = $input['mobile_layout'];
		}
		if ( isset( $input['theme'] ) ) {
			$out['theme'] = 'light' === $input['theme'] ? 'light' : 'dark';
		}
		if ( isset( $input['style'] ) && in_array( $input['style'], self::STYLES, true ) ) {
			$out['style'] = $input['style'];
		}
		if ( isset( $input['font'] ) ) {
			$out['font'] = 'inherit' === $input['font'] ? 'inherit' : 'brand';
		}
		if ( isset( $input['next_steps'] ) && is_array( $input['next_steps'] ) ) {
			$out['next_steps'] = self::next_steps( $input['next_steps'] );
		}
		if ( isset( $input['series_steps'] ) && is_array( $input['series_steps'] ) ) {
			$out['series_steps'] = self::series_steps( $input['series_steps'] );
		}
		if ( isset( $input['services'] ) && is_array( $input['services'] ) ) {
			$out['services'] = self::services( $input['services'] );
		}
		if ( isset( $input['service_length'] ) ) {
			$out['service_length'] = max( 15, min( 360, absint( $input['service_length'] ) ) );
		}
		if ( isset( $input['watch_page_id'] ) ) {
			$out['watch_page_id'] = absint( $input['watch_page_id'] );
		}
		if ( isset( $input['remind_consent'] ) ) {
			$out['remind_consent'] = sanitize_textarea_field( $input['remind_consent'] );
		}
		if ( isset( $input['text'] ) && is_array( $input['text'] ) ) {
			$out['text'] = self::text_styles( $input['text'] );
		}
		if ( isset( $input['channel_rows'] ) && is_array( $input['channel_rows'] ) ) {
			$out['channel_rows'] = self::channel_rows( $input['channel_rows'] );
		}
		foreach ( array( 'powered_by', 'share', 'resume', 'upnext', 'count_plays', 'report_plays', 'stats_email', 'live_bar', 'podcast', 'remind', 'alert_email', 'checkin', 'channel_backdrop' ) as $key ) {
			if ( isset( $input[ $key ] ) ) {
				$out[ $key ] = empty( $input[ $key ] ) ? 0 : 1;
			}
		}
		// A plan that does not include removing the badge keeps it on (agencies set FTVS_WHITE_LABEL).
		if ( self::direct_edition() && ! self::feature( 'hide_powered_by', $out['features'] ) ) {
			$out['powered_by'] = 1;
		}
		if ( isset( $input['cache_minutes'] ) ) {
			$out['cache_minutes'] = max( 1, min( 1440, absint( $input['cache_minutes'] ) ) );
		}

		// The token is never shown again, so an empty box keeps the saved one.
		if ( ! empty( $input['update_token_remove'] ) ) {
			$out['update_token'] = '';
		} elseif ( isset( $input['update_token'] ) && '' !== trim( $input['update_token'] ) ) {
			$out['update_token'] = preg_replace( '/[^A-Za-z0-9_]/', '', $input['update_token'] );
		}
		if ( $out['update_token'] !== $old['update_token'] && class_exists( 'FTVS_Updater' ) ) {
			FTVS_Updater::forget();
		}

		unset( $out['update_token_remove'] );
		return $out;
	}

	/**
	 * Whether the church's plan includes a feature. Unknown (null) means yes: only a platform that
	 * sends a feature list can hold something back.
	 */
	public static function feature( $name, $features = false ) {
		if ( defined( 'FTVS_WHITE_LABEL' ) && FTVS_WHITE_LABEL ) {
			return true;
		}
		$features = false === $features ? self::get( 'features' ) : $features;
		return ! is_array( $features ) || in_array( $name, $features, true );
	}

	/** Up to three "next step" buttons: { label, url }. */
	public static function next_steps( $raw ) {
		$out = array();
		foreach ( (array) $raw as $step ) {
			$label = isset( $step['label'] ) ? sanitize_text_field( $step['label'] ) : '';
			$url   = isset( $step['url'] ) ? esc_url_raw( trim( (string) $step['url'] ) ) : '';
			if ( '' !== $label && '' !== $url && count( $out ) < 3 ) {
				$out[] = array(
					'label' => $label,
					'url'   => $url,
				);
			}
		}
		return $out;
	}

	/**
	 * Buttons for single series. Takes the admin form's rows ({ series, label, url }) or an already
	 * saved map (series => { label, url }); returns the map, at most 30.
	 */
	public static function series_steps( $raw ) {
		$out = array();
		foreach ( (array) $raw as $key => $row ) {
			$series = isset( $row['series'] ) ? (string) $row['series'] : ( is_string( $key ) || is_int( $key ) ? (string) $key : '' );
			$series = preg_replace( '/[^A-Za-z0-9_@-]/', '', $series );
			$step   = self::next_steps( array( $row ) );
			if ( '' !== $series && $step && count( $out ) < 30 ) {
				$out[ $series ] = $step[0];
			}
		}
		return $out;
	}

	/** The channel page's row layouts: row id => hero|slider|tiles|videos|hide ("auto" is left out), at most 100. */
	public static function channel_rows( $raw ) {
		$out = array();
		foreach ( (array) $raw as $id => $style ) {
			$id = is_string( $id ) || is_int( $id ) ? (string) $id : '';
			if ( preg_match( '/^[A-Za-z0-9_-]{1,128}$/D', $id ) && is_string( $style ) && in_array( $style, array( 'hero', 'slider', 'tiles', 'videos', 'stories', 'hide' ), true ) && count( $out ) < 100 ) {
				$out[ $id ] = $style;
			}
		}
		return $out;
	}

	/** Weekly service times: { day: 0 (Sunday) to 6, time: "10:30" }. */
	public static function services( $raw ) {
		$out = array();
		foreach ( (array) $raw as $svc ) {
			$day  = isset( $svc['day'] ) && '' !== $svc['day'] ? (int) $svc['day'] : -1;
			$time = isset( $svc['time'] ) ? trim( (string) $svc['time'] ) : '';
			if ( $day >= 0 && $day <= 6 && preg_match( '/^([01]?\d|2[0-3]):([0-5]\d)$/', $time, $m ) && count( $out ) < 14 ) {
				$out[] = array(
					'day'  => $day,
					'time' => sprintf( '%02d:%02d', (int) $m[1], (int) $m[2] ),
				);
			}
		}
		return $out;
	}

	/**
	 * Keeps only valid sizes and colors, per part.
	 *
	 * @param array $raw part => { size, color }.
	 * @return array
	 */
	public static function text_styles( $raw ) {
		$out = array();
		foreach ( self::TEXT_PARTS as $part ) {
			$size  = isset( $raw[ $part ]['size'] ) ? self::size_value( $raw[ $part ]['size'] ) : '';
			$color = isset( $raw[ $part ]['color'] ) ? self::color_value( $raw[ $part ]['color'] ) : '';
			if ( '' !== $size || '' !== $color ) {
				$out[ $part ] = array(
					'size'  => $size,
					'color' => $color,
				);
			}
		}
		return $out;
	}

	/** "40" becomes 40px; "2.5rem", "5vw" and clamp()/min()/max() pass; anything else is dropped. */
	public static function size_value( $raw ) {
		$v = strtolower( trim( (string) $raw ) );
		if ( preg_match( '/^\d{1,3}(\.\d{1,2})?$/', $v ) ) {
			return $v . 'px';
		}
		if ( preg_match( '/^\d{1,3}(\.\d{1,2})?(px|rem|em|vw|vh|%)$/', $v ) ) {
			return $v;
		}
		if ( preg_match( '/^(clamp|min|max)\([0-9a-z%., +*\/-]{1,80}\)$/', $v ) ) {
			return $v;
		}
		return '';
	}

	/** Hex, rgb()/rgba() or hsl()/hsla(); anything else is dropped. */
	public static function color_value( $raw ) {
		$v = trim( (string) $raw );
		if ( preg_match( '/^#([0-9a-f]{3}|[0-9a-f]{4}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $v ) ) {
			return strtoupper( $v );
		}
		if ( preg_match( '/^(rgb|rgba|hsl|hsla)\([0-9.,%\s\/]{1,60}\)$/i', $v ) ) {
			return strtolower( $v );
		}
		return '';
	}

	/**
	 * CSS custom properties for text styles, e.g. "--ftvs-heading-size:40px;".
	 *
	 * @param array $styles part => { size, color } (already sanitized).
	 */
	public static function text_css_vars( $styles ) {
		// Checked again here, whatever path the values took to get stored.
		$styles = self::text_styles( is_array( $styles ) ? $styles : array() );
		$css    = '';
		foreach ( $styles as $part => $style ) {
			if ( '' !== $style['size'] ) {
				$css .= '--ftvs-' . $part . '-size:' . $style['size'] . ';';
			}
			if ( '' !== $style['color'] ) {
				$css .= '--ftvs-' . $part . '-color:' . $style['color'] . ';';
			}
		}
		return $css;
	}

	/**
	 * YouTube as a video source and series built by hand: built and tested, but not offered for now (the plugin
	 * is about Faith Stream and Gideo). define( 'FTVS_EXTRA_SOURCES', true ) in wp-config.php, or the
	 * ftvs_extra_sources filter, brings them back.
	 */
	public static function extra_sources() {
		return (bool) apply_filters( 'ftvs_extra_sources', defined( 'FTVS_EXTRA_SOURCES' ) && FTVS_EXTRA_SOURCES );
	}

	/** The edition FaithStream hands out (it updates itself); the wordpress.org build leaves the updater out. */
	public static function direct_edition() {
		return class_exists( 'FTVS_Updater' );
	}

	/**
	 * Faith Stream addresses are https: visitors' sign-in for check-in and their tokens go there. Plain http only
	 * for a server on this computer (localhost, *.test, *.localhost) or on a site marked local or development.
	 */
	public static function secure_url( $url ) {
		$url = (string) $url;
		if ( 0 !== stripos( $url, 'http://' ) ) {
			return $url;
		}
		$host  = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		$local = in_array( $host, array( 'localhost', '127.0.0.1', '[::1]' ), true ) || preg_match( '/\.(test|localhost)$/', $host )
			|| in_array( wp_get_environment_type(), array( 'local', 'development' ), true );
		/**
		 * Whether a plain-http Faith Stream address may be used.
		 *
		 * @param bool   $allowed Local servers and local or development sites.
		 * @param string $host    The address's host.
		 */
		return apply_filters( 'ftvs_allow_http', $local, $host ) ? $url : 'https://' . substr( $url, 7 );
	}

	/**
	 * After an update (WordPress does not run the activation hook then): answers cached by the old version may have
	 * other shapes, so the cache starts a new generation, and page caches holding the old markup are cleared once.
	 */
	public static function maybe_upgrade() {
		$was = get_option( 'ftvs_version', '' );
		if ( FTVS_VERSION === $was ) {
			return;
		}
		update_option( 'ftvs_version', FTVS_VERSION, true );
		FTVS_Cache::expire();
		delete_option( FTVS_Cache::QUEUE ); // jobs name methods of the old version
		if ( false !== get_option( self::OPTION, false ) ) {
			FTVS_Purge::soon();
		}
	}

	/**
	 * Versions before 1.2 only worked with Faith Tabernacle's channel, and may never have saved
	 * any settings. Keep those sites connected; brand-new installs start unconnected.
	 */
	public static function maybe_migrate() {
		$saved = get_option( self::OPTION, false );
		if ( is_array( $saved ) ) {
			if ( ! isset( $saved['source'] ) ) {
				// Saved with the 1.1 settings form (which defaulted to Faith Tabernacle's channel).
				$saved['source'] = ! empty( $saved['account_id'] ) ? 'gideo' : '';
				if ( isset( $saved['account_id'] ) && 'Faith-Tabernacle-1' === $saved['account_id'] && empty( $saved['church_name'] ) ) {
					$saved['church_name'] = 'Faith Tabernacle';
					$saved['church_logo'] = 'https://tv.faithtabernacle.com/webtv-assets/logo.png';
				}
				update_option( self::OPTION, $saved );
			}
			return;
		}
		global $wpdb;
		$used_before = (bool) $wpdb->get_var( "SELECT option_id FROM {$wpdb->options} WHERE option_name LIKE 'ftvs\\_bk\\_%' LIMIT 1" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		add_option(
			self::OPTION,
			$used_before
				? array(
					'source'      => 'gideo',
					'account_id'  => 'Faith-Tabernacle-1',
					'tv_url'      => 'https://tv.faithtabernacle.com',
					'church_name' => 'Faith Tabernacle',
					'church_logo' => 'https://tv.faithtabernacle.com/webtv-assets/logo.png',
				)
				// A brand-new site: most church websites have light pages.
				: array( 'theme' => 'light' )
		);
	}
}
