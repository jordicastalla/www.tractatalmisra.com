<?php
/**
 * Redireccions 301 de les adreces antigues.
 *
 * @package Tractat_Core
 */

defined( 'ABSPATH' ) || exit;

/** Camins antics amb destí fix (sense barra inicial ni final). */
function tractat_redireccions_fixes(): array {
	return array(
		'our-team'                          => 'qui-ho-fem',
		'team'                              => 'qui-ho-fem',
		'centre-iterpretacio'               => 'centre-dinterpretacio',
		'el-tractat-dalmisra-camp-de-mirra' => '',
		'my-account'                        => '',
		'event'                             => '',
		'home-2'                            => '',
		'home-3'                            => '',
		'home-ecommerce'                    => '',
		'our-story'                         => 'que-es-el-tractat-dalmisra',
		'tag/tractat'                       => 'tag/tractat-dalmisra',
		'tag/el-tractat'                    => 'tag/tractat-dalmisra',
	);
}

/** Pàgines antigues enllaçades per número (?page_id=). */
function tractat_redireccions_page_id(): array {
	return array(
		134  => 'noticies',
		165  => 'arxiu/les-fotos-del-tractat-dalmisra',
		168  => 'contacte',
		299  => 'qui-ho-fem',
		314  => 'la-nostra-historia',
		367  => '',
		920  => 'arxiu',
		963  => 'mapa-web',
		965  => 'avis-legal',
		968  => 'politica-de-cookies',
		993  => 'que-es-el-tractat-dalmisra',
		1035 => 'qui-ho-fem',
		1041 => 'camp-de-mirra',
		1176 => 'arxiu/cartelleria',
		1222 => 'arxiu/auques',
		1225 => 'arxiu/publicacions',
		1230 => 'arxiu/recull-de-premsa',
		1324 => 'arxiu/altres',
		1345 => 'contacte/collabora',
		1556 => 'centre-dinterpretacio',
		1645 => 'inscripcio-socis',
	);
}

/** Adreça completa respectant el format d'enllaços de la web (amb barra final o sense). */
function tractat_url( string $cami ): string {
	return '' === $cami ? home_url( '/' ) : home_url( user_trailingslashit( '/' . $cami ) );
}

/** Destí d'un camí antic, o null si no n'hi ha. */
function tractat_desti_antic( string $cami ): ?string {
	$cami = trim( rawurldecode( $cami ), '/' );
	$fixes = tractat_redireccions_fixes();
	if ( isset( $fixes[ $cami ] ) ) {
		return tractat_url( $fixes[ $cami ] );
	}
	// /team/{slug-antic}: la fitxa nova recorda la seua adreça antiga.
	if ( preg_match( '#^team/([^/]+)$#', $cami, $m ) ) {
		$fitxa = get_posts(
			array(
				'post_type'   => 'actor',
				'numberposts' => 1,
				'fields'      => 'ids',
				'meta_key'    => '_tractat_slug_antic', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'  => sanitize_title( $m[1] ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		return $fitxa ? get_permalink( $fitxa[0] ) : tractat_url( 'qui-ho-fem' );
	}
	// Restes de la plantilla antiga.
	if ( preg_match( '#^(team|team_group|cpt_team_group)/#', $cami ) ) {
		return tractat_url( 'qui-ho-fem' );
	}
	if ( preg_match( '#^(layouts|layouts_group|cpt_layouts_group)(/|$)#', $cami ) ) {
		return home_url( '/' );
	}
	return null;
}

/**
 * Les pàgines d'adjunt no aporten contingut: van a la pàgina on s'usa la imatge.
 * Les que penjaven d'una pàgina antiga donen 404 perquè eixa pàgina ja és un esborrany; també es resolen.
 */
function tractat_desti_adjunt(): ?string {
	$id = 0;
	if ( is_attachment() ) {
		$id = get_the_ID();
	} elseif ( is_404() ) {
		$id = isset( $_GET['attachment_id'] ) ? absint( $_GET['attachment_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! $id ) {
			$nom    = sanitize_title( basename( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '', PHP_URL_PATH ) ) );
			$trobat = $nom ? get_posts(
				array(
					'post_type'   => 'attachment',
					'name'        => $nom,
					'numberposts' => 1,
					'fields'      => 'ids',
				)
			) : array();
			$id     = $trobat[0] ?? 0;
		}
	}
	if ( ! $id || 'attachment' !== get_post_type( $id ) ) {
		return null;
	}
	$pare = (int) wp_get_post_parent_id( $id );
	if ( $pare && 'publish' === get_post_status( $pare ) && is_post_type_viewable( (string) get_post_type( $pare ) ) ) {
		return (string) get_permalink( $pare );
	}
	if ( $pare && 'cpt_team' === get_post_type( $pare ) ) {
		return tractat_url( 'qui-ho-fem' );
	}
	$ids = tractat_redireccions_page_id();
	return isset( $ids[ $pare ] ) ? tractat_url( $ids[ $pare ] ) : home_url( '/' );
}

add_action(
	'template_redirect',
	static function () {
		if ( ! tractat_en_marxa() || is_admin() || is_preview() ) {
			return;
		}
		$desti = null;
		$id    = isset( $_GET['page_id'] ) ? absint( $_GET['page_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$ids   = tractat_redireccions_page_id();
		if ( $id && isset( $ids[ $id ] ) ) {
			$desti = tractat_url( $ids[ $id ] );
		} else {
			$cami  = (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '', PHP_URL_PATH );
			$base  = (string) wp_parse_url( home_url(), PHP_URL_PATH );
			$cami  = $base && str_starts_with( $cami, $base ) ? substr( $cami, strlen( $base ) ) : $cami;
			$desti = tractat_desti_antic( $cami );
		}
		if ( null === $desti ) {
			$desti = tractat_desti_adjunt();
		}
		if ( $desti ) {
			wp_safe_redirect( $desti, 301, 'Tractat' );
			exit;
		}
	},
	1
);
