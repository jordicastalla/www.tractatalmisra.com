<?php
/**
 * Imatges: mides, conversió a WebP i textos alternatius en els blocs.
 *
 * Els originals no es toquen mai: la conversió crea còpies WebP i les visites reben la còpia.
 *
 * @package Tractat_Core
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	static function () {
		// Punts intermedis per a srcset (sense retallar). Es sumen a medium_large (768), large (1024), 1536 i 2048.
		add_image_size( 'tractat-480', 480, 9999 );
		add_image_size( 'tractat-640', 640, 9999 );
	}
);

/** El servidor sap escriure WebP? */
function tractat_pot_webp(): bool {
	static $pot = null;
	return $pot ??= wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) );
}

// Les còpies que genera WordPress en pujar una imatge ixen en WebP.
add_filter(
	'image_editor_output_format',
	static function ( $formats, $fitxer = null ) {
		// WordPress pregunta també pel fitxer pujat i, si ha de canviar de format, el substituïx com a adjunt.
		// L'original es queda com està: la còpia a mida completa la fem nosaltres, baix.
		if ( ! tractat_pot_webp() || ( is_string( $fitxer ) && preg_match( '/\.(jpe?g|png)$/i', $fitxer ) && is_file( $fitxer ) ) ) {
			return $formats;
		}
		$formats               = (array) $formats;
		$formats['image/jpeg'] = 'image/webp';
		$formats['image/png']  = 'image/webp';
		return $formats;
	},
	10,
	2
);
// Les còpies grans es comprimixen un poc més: en pantalla es veuen reduïdes i són les que marquen el temps de càrrega.
add_filter(
	'wp_editor_set_quality',
	static function ( $qualitat, $mime = '', $mida = array() ) {
		if ( 'image/webp' !== $mime ) {
			return $qualitat;
		}
		return (int) ( $mida['width'] ?? 0 ) >= 1000 ? 70 : 80;
	},
	10,
	3
);

/**
 * Còpia WebP a la mida original (màxim 2048 px). WordPress només convertix les mides reduïdes i,
 * sense açò, les imatges menudes es servirien sempre en JPG o PNG.
 */
add_filter(
	'wp_generate_attachment_metadata',
	static function ( $meta, int $id ) {
		$fitxer = get_attached_file( $id );
		$mime   = get_post_mime_type( $id );
		if ( ! is_array( $meta ) || ! tractat_pot_webp() || ! in_array( $mime, array( 'image/jpeg', 'image/png' ), true ) || ! $fitxer || ! is_file( $fitxer ) ) {
			return $meta;
		}
		if ( max( (int) ( $meta['width'] ?? 0 ), (int) ( $meta['height'] ?? 0 ) ) > 2048 ) {
			return $meta; // Ja té les còpies de 1536 i 2048.
		}
		$editor = wp_get_image_editor( $fitxer );
		if ( is_wp_error( $editor ) ) {
			return $meta;
		}
		$desti = preg_replace( '/\.(jpe?g|png)$/i', '-ple.webp', $fitxer );
		$desat = $editor->save( $desti, 'image/webp' );
		if ( ! is_wp_error( $desat ) && filesize( $desat['path'] ) < filesize( $fitxer ) ) {
			$meta['sizes']['tractat-ple'] = array(
				'file'      => $desat['file'],
				'width'     => $desat['width'],
				'height'    => $desat['height'],
				'mime-type' => 'image/webp',
				'filesize'  => filesize( $desat['path'] ),
			);
		}
		return $meta;
	},
	10,
	2
);

/** Adreça de la còpia WebP a mida original, si en té. */
function tractat_url_ple( int $id ): string {
	$meta = wp_get_attachment_metadata( $id );
	$f    = $meta['sizes']['tractat-ple']['file'] ?? '';
	return $f ? str_replace( wp_basename( (string) wp_get_attachment_url( $id ) ), $f, (string) wp_get_attachment_url( $id ) ) : '';
}

/**
 * Imatge a mida completa per a mostrar-la en pantalla: la còpia WebP, o la de 2048 px si l'original és enorme.
 *
 * @return array{0:string,1:int,2:int}|null
 */
function tractat_imatge_ple( int $id ): ?array {
	$meta = wp_get_attachment_metadata( $id );
	$gran = is_array( $meta ) && max( (int) ( $meta['width'] ?? 0 ), (int) ( $meta['height'] ?? 0 ) ) > 2048;
	$i    = wp_get_attachment_image_src( $id, $gran ? '2048x2048' : 'full' );
	if ( ! $i ) {
		return null;
	}
	$ple = $gran ? '' : tractat_url_ple( $id );
	return array( $ple ?: $i[0], (int) $i[1], (int) $i[2] );
}

// Quan es mostra la imatge «completa», s'envia la còpia WebP. Qui en demana l'adreça (Yoast, feeds) rep l'original.
add_filter(
	'wp_get_attachment_image_attributes',
	static function ( array $atributs, $adjunt ) {
		if ( ! is_admin() && ! is_feed() && ! wp_is_serving_rest_request() && ( $atributs['src'] ?? '' ) === wp_get_attachment_url( $adjunt->ID ) ) {
			$atributs['src'] = tractat_imatge_ple( $adjunt->ID )[0] ?? $atributs['src'];
		}
		return $atributs;
	},
	10,
	2
);
add_filter(
	'wp_calculate_image_srcset',
	static function ( $fonts, $_mida, $_src, $_meta, $id ) {
		if ( ! is_array( $fonts ) || ! $id ) {
			return $fonts;
		}
		$ple      = tractat_url_ple( (int) $id );
		$original = $ple ? (string) wp_get_attachment_url( (int) $id ) : '';
		foreach ( $fonts as $ample => $f ) {
			if ( str_ends_with( $f['url'], '-compartir.jpg' ) ) {
				unset( $fonts[ $ample ] ); // Eixa còpia és només per a les xarxes.
			} elseif ( $ple && $f['url'] === $original ) {
				$fonts[ $ample ]['url'] = $ple;
			} elseif ( ! $ple && $ample > 2048 ) {
				unset( $fonts[ $ample ] ); // No s'envien mai originals enormes.
			}
		}
		return $fonts;
	},
	10,
	5
);

/**
 * Imatges escrites en el contingut: agafen la còpia WebP de la seua mida, i el text alternatiu i les
 * dimensions de la biblioteca si no en porten. Les notícies antigues milloren sense editar-les.
 */
add_filter(
	'the_content',
	static function ( string $html ): string {
		// Els blocs ja passen pels filtres de baix; ací només el contingut clàssic.
		return is_feed() || has_blocks( $html ) ? $html : tractat_actualitza_imatges( $html, true );
	},
	8
);
add_filter( 'render_block_core/image', static fn( string $h ) => tractat_actualitza_imatges( $h ), 5 );
add_filter( 'render_block_core/cover', static fn( string $h ) => tractat_actualitza_imatges( $h ), 5 );

/** Vegeu el filtre anterior. */
function tractat_actualitza_imatges( string $html, bool $alt = false ): string {
	if ( ! str_contains( $html, 'wp-image-' ) || is_admin() || wp_is_serving_rest_request() ) {
		return $html;
	}
	$p = new WP_HTML_Tag_Processor( $html );
	while ( $p->next_tag( 'img' ) ) {
		if ( ! preg_match( '/wp-image-(\d+)/', (string) $p->get_attribute( 'class' ), $m ) || ! wp_attachment_is_image( (int) $m[1] ) ) {
			continue;
		}
		$id   = (int) $m[1];
		$src  = (string) $p->get_attribute( 'src' );
		$meta = wp_get_attachment_metadata( $id );
		if ( ! is_array( $meta ) ) {
			continue;
		}
		$dades = null;
		if ( preg_match( '/-(\d+)x(\d+)\.(?:jpe?g|png|webp)$/i', $src, $d ) ) {
			// Còpia d'una mida concreta: la WebP més pareguda que no siga més menuda.
			$millor = null;
			foreach ( $meta['sizes'] ?? array() as $nom => $s ) {
				if ( ! in_array( $nom, array( 'thumbnail', 'tractat-compartir' ), true ) && $s['width'] >= (int) $d[1] && abs( $s['width'] / max( 1, $s['height'] ) - (int) $d[1] / max( 1, (int) $d[2] ) ) < 0.05 && ( ! $millor || $s['width'] < $meta['sizes'][ $millor ]['width'] ) ) {
					$millor = $nom;
				}
			}
			if ( $millor ) {
				$dades = wp_get_attachment_image_src( $id, $millor );
			} elseif ( ! empty( $meta['height'] ) && abs( $meta['width'] / $meta['height'] - (int) $d[1] / max( 1, (int) $d[2] ) ) < 0.05 ) {
				// Eixa mida ja no existix: la imatge sencera. Una còpia retallada, en canvi, no es toca.
				$dades = tractat_imatge_ple( $id );
			}
		} else {
			$dades = tractat_imatge_ple( $id );
		}
		if ( $dades && $dades[1] ) {
			$p->set_attribute( 'src', $dades[0] );
			if ( null === $p->get_attribute( 'width' ) || null === $p->get_attribute( 'height' ) ) {
				$p->set_attribute( 'width', (string) $dades[1] );
				$p->set_attribute( 'height', (string) $dades[2] );
			}
		}
		// En els blocs, un alt buit és una decisió de qui edita: la imatge és decorativa.
		if ( $alt && '' === trim( (string) $p->get_attribute( 'alt' ) ) ) {
			$p->set_attribute( 'alt', (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
		}
	}
	return $p->get_updated_html();
}

/**
 * Còpia per a compartir: les capçaleres són WebP i molt apaïsades. D'estes imatges es guarda també un JPG de
 * 1200 × 630, retallat pel punt d'enfocament. Va com una mida més, i WordPress l'esborra amb la imatge.
 */
add_filter(
	'wp_generate_attachment_metadata',
	static function ( $meta, $id ) {
		$fitxer = (string) get_attached_file( $id );
		if ( ! is_array( $meta ) || ! preg_match( '/\.(webp|avif)$/i', $fitxer ) || (int) ( $meta['width'] ?? 0 ) < 1200 || (int) ( $meta['height'] ?? 0 ) < 630 ) {
			return $meta;
		}
		$editor = wp_get_image_editor( $fitxer );
		if ( is_wp_error( $editor ) ) {
			return $meta;
		}
		$mida  = $editor->get_size();
		$ample = min( $mida['width'], (int) round( $mida['height'] * 1200 / 630 ) );
		$alt   = min( $mida['height'], (int) round( $ample * 630 / 1200 ) );
		$focus = min( 100, absint( get_post_meta( $id, '_tractat_focus', true ) ?: 50 ) ) / 100;
		$desti = preg_replace( '/\.\w+$/', '-compartir.jpg', $fitxer );
		add_filter( 'image_editor_output_format', '__return_empty_array', 99 ); // Esta, en JPG de veritat.
		$fet = $editor->crop( (int) round( ( $mida['width'] - $ample ) * $focus ), (int) round( ( $mida['height'] - $alt ) / 2 ), $ample, $alt, 1200, 630 );
		$fet = is_wp_error( $fet ) ? $fet : $editor->save( $desti, 'image/jpeg' );
		remove_filter( 'image_editor_output_format', '__return_empty_array', 99 );
		if ( ! is_wp_error( $fet ) ) {
			unset( $fet['path'] );
			$meta['sizes']['tractat-compartir'] = $fet;
		}
		return $meta;
	},
	20,
	2
);

/* ---------- Conversió per lots de les imatges que ja hi ha ---------- */

/** IDs d'imatges encara sense còpies WebP. */
function tractat_imatges_pendents( int $limit = -1 ): array {
	return get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'post_mime_type' => array( 'image/jpeg', 'image/png' ),
			'posts_per_page' => $limit,
			'fields'         => 'ids',
			'orderby'        => 'ID',
			'order'          => 'ASC',
			'meta_query'     => array( array( 'key' => '_tractat_webp', 'compare' => 'NOT EXISTS' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
}

/** Convertix una imatge. Les còpies antigues es queden al disc perquè hi ha notícies que les enllacen. */
function tractat_convertix_imatge( int $id ): bool {
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$fitxer = get_attached_file( $id );
	$abans  = wp_get_attachment_metadata( $id, true );
	if ( ! $fitxer || ! is_file( $fitxer ) ) {
		update_post_meta( $id, '_tractat_webp', 'sense-fitxer' );
		return false;
	}
	$adjunt = get_post_meta( $id, '_wp_attached_file', true );
	// Sense llindar: una foto gran tampoc no canvia de fitxer; ja té la còpia de 2048 px.
	add_filter( 'big_image_size_threshold', '__return_false', 99 );
	$meta = wp_generate_attachment_metadata( $id, $fitxer );
	remove_filter( 'big_image_size_threshold', '__return_false', 99 );
	if ( ! is_array( $meta ) || empty( $meta['width'] ) ) {
		update_post_meta( $id, '_tractat_webp', 'error' );
		return false;
	}
	if ( ! metadata_exists( 'post', $id, '_tractat_meta_antiga' ) ) {
		update_post_meta( $id, '_tractat_meta_antiga', wp_slash( $abans ) );
		update_post_meta( $id, '_tractat_fitxer_antic', wp_slash( $adjunt ) );
	}
	wp_update_attachment_metadata( $id, $meta );
	update_post_meta( $id, '_tractat_webp', '1' );
	return true;
}

/** Torna les metadades d'imatge anteriors a la conversió. */
function tractat_desfes_imatges(): void {
	global $wpdb;
	foreach ( $wpdb->get_col( "SELECT post_id FROM $wpdb->postmeta WHERE meta_key='_tractat_meta_antiga'" ) as $id ) { // phpcs:ignore WordPress.DB
		$fitxer = get_post_meta( (int) $id, '_tractat_fitxer_antic', true );
		if ( $fitxer ) {
			update_post_meta( (int) $id, '_wp_attached_file', wp_slash( $fitxer ) );
			delete_post_meta( (int) $id, '_tractat_fitxer_antic' );
		}
		wp_update_attachment_metadata( (int) $id, get_post_meta( (int) $id, '_tractat_meta_antiga', true ) );
		delete_post_meta( (int) $id, '_tractat_meta_antiga' );
		delete_post_meta( (int) $id, '_tractat_webp' );
	}
}
