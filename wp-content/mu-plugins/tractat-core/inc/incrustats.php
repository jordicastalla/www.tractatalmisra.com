<?php
/**
 * Vídeos i mapes sota demanda.
 *
 * Cap vídeo de YouTube o Vimeo ni cap mapa de Google es carrega fins que la persona el toca:
 * la pàgina no fa cap petició externa i no hi ha galetes de tercers. Sense JavaScript, el botó
 * és un enllaç normal al vídeo o al mapa.
 *
 * @package Tractat_Core
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	static function () {
		wp_register_script(
			'tractat-incrustats',
			TRACTAT_CORE_URL . 'assets/incrustats.js',
			array(),
			TRACTAT_CORE_VERSIO,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
		// Els gestors propis van abans que oEmbed: no hi ha cap petició a YouTube ni a Vimeo.
		$video = static fn( array $m, array $_a, string $url ) => tractat_video( $url );
		wp_embed_register_handler( 'tractat-youtube', '#https?://(?:www\.|m\.)?(?:youtube\.com/(?:watch\?|embed/|shorts/)|youtu\.be/|youtube-nocookie\.com/embed/).+#i', $video, 1 );
		wp_embed_register_handler( 'tractat-vimeo', '#https?://(?:www\.|player\.)?vimeo\.com/.*\d+.*#i', $video, 1 );
	}
);

/** Extrau [servici, ID] d'una adreça de vídeo. */
function tractat_id_video( string $url ): ?array {
	if ( preg_match( '#(?:youtu\.be/|/embed/|/shorts/|[?&]v=)([\w-]{11})#', $url, $m ) ) {
		return array( 'youtube', $m[1] );
	}
	if ( preg_match( '#vimeo\.com/(?:video/)?(\d+)#', $url, $m ) ) {
		return array( 'vimeo', $m[1] );
	}
	return null;
}

/** Portada del vídeo. */
function tractat_video( string $url ): string {
	$v = tractat_id_video( $url );
	if ( ! $v ) {
		return '<a href="' . esc_url( $url ) . '">' . esc_html( $url ) . '</a>';
	}
	[ $servici, $id ] = $v;
	$nom   = 'vimeo' === $servici ? 'Vimeo' : 'YouTube';
	$enllac = 'vimeo' === $servici ? "https://vimeo.com/$id" : "https://www.youtube.com/watch?v=$id";
	$marc   = 'vimeo' === $servici ? "https://player.vimeo.com/video/$id?autoplay=1&dnt=1" : "https://www.youtube-nocookie.com/embed/$id?autoplay=1&rel=0";
	$dades  = tractat_dades_video( $servici, $id, $enllac );
	$titol  = $dades['titol'] ?? '';
	wp_enqueue_script( 'tractat-incrustats' );

	return sprintf(
		'<div class="tractat-video" data-marc="%1$s" data-titol="%2$s"><a class="tractat-video__boto" href="%3$s">%4$s<span class="tractat-video__text">%5$s</span></a><span class="tractat-video__nota">%6$s</span></div>',
		esc_url( $marc ),
		/* translators: %s: servici de vídeo */
		esc_attr( $titol ?: sprintf( __( 'Vídeo de %s', 'tractat-core' ), $nom ) ),
		esc_url( $enllac ),
		empty( $dades['img'] ) ? '' : sprintf( '<img src="%s" alt="" width="%d" height="%d" loading="lazy" decoding="async">', esc_url( $dades['img'] ), (int) $dades['w'], (int) $dades['h'] ),
		$titol
			/* translators: %s: títol del vídeo */
			? sprintf( esc_html__( 'Reprodueix el vídeo %s', 'tractat-core' ), '<span class="screen-reader-text">«' . esc_html( $titol ) . '»</span>' )
			: esc_html__( 'Reprodueix el vídeo', 'tractat-core' ),
		/* translators: %s: servici de vídeo */
		sprintf( esc_html__( 'En reproduir-lo es connecta amb %s, que pot usar galetes.', 'tractat-core' ), esc_html( $nom ) )
	);
}

/** Títol i miniatura guardats al servidor. Si encara no hi són, es demanen després, en segon pla. */
function tractat_dades_video( string $servici, string $id, string $url ): array {
	$tots = (array) get_option( 'tractat_videos', array() );
	$clau = $servici . '-' . $id;
	if ( isset( $tots[ $clau ] ) ) {
		$d = $tots[ $clau ];
		if ( ! empty( $d['img'] ) ) {
			$d['img'] = wp_get_upload_dir()['baseurl'] . '/' . $d['img'];
		}
		return $d;
	}
	$args = array( $servici, $id, $url );
	if ( ! wp_next_scheduled( 'tractat_baixa_video', $args ) ) {
		wp_schedule_single_event( time(), 'tractat_baixa_video', $args );
	}
	return array();
}

add_action( 'tractat_baixa_video', 'tractat_baixa_video', 10, 3 );

/** Demana el títol i la miniatura una sola vegada i els guarda en uploads/tractat-videos/. */
function tractat_baixa_video( string $servici, string $id, string $url ): void {
	$clau  = $servici . '-' . $id;
	$dades = _wp_oembed_get_object()->get_data( $url, array( 'width' => 1280, 'discover' => false ) );
	$d     = array(
		'titol' => is_object( $dades ) && isset( $dades->title ) ? sanitize_text_field( $dades->title ) : '',
	);
	$font  = is_object( $dades ) && isset( $dades->thumbnail_url ) ? $dades->thumbnail_url : '';
	$fonts = 'youtube' === $servici ? array( "https://i.ytimg.com/vi/$id/maxresdefault.jpg", $font ) : array( preg_replace( '/_\d+x\d+/', '_1280', $font ), $font );
	require_once ABSPATH . 'wp-admin/includes/file.php';
	foreach ( array_filter( $fonts ) as $f ) {
		$tmp = download_url( $f, 15 );
		if ( is_wp_error( $tmp ) ) {
			continue;
		}
		$editor = wp_get_image_editor( $tmp );
		if ( ! is_wp_error( $editor ) ) {
			$mida  = $editor->get_size();
			$ideal = (int) round( $mida['width'] * 9 / 16 );
			if ( $mida['height'] > $ideal ) { // Les miniatures 4:3 porten franges negres.
				$editor->crop( 0, (int) ( ( $mida['height'] - $ideal ) / 2 ), $mida['width'], $ideal );
			}
			$editor->resize( 1024, null );
			$dir = wp_get_upload_dir()['basedir'] . '/tractat-videos';
			wp_mkdir_p( $dir );
			$desat = $editor->save( $dir . '/' . $clau . ( tractat_pot_webp() ? '.webp' : '.jpg' ), tractat_pot_webp() ? 'image/webp' : 'image/jpeg' );
			if ( ! is_wp_error( $desat ) ) {
				$d += array(
					'img' => 'tractat-videos/' . $desat['file'],
					'w'   => $desat['width'],
					'h'   => $desat['height'],
				);
			}
		}
		wp_delete_file( $tmp );
		if ( isset( $d['img'] ) ) {
			break;
		}
	}
	if ( $d['titol'] || isset( $d['img'] ) ) {
		$tots          = (array) get_option( 'tractat_videos', array() );
		$tots[ $clau ] = $d;
		update_option( 'tractat_videos', $tots, false );
	}
}

/** Marcs de YouTube i Vimeo enganxats a mà en notícies antigues. */
add_filter(
	'the_content',
	static fn( string $html ) => ! str_contains( $html, '<iframe' ) ? $html : preg_replace_callback(
		'#(?:<p>\s*)?<iframe[^>]+src=["\'](?:https?:)?(//(?:www\.)?(?:youtube(?:-nocookie)?\.com|player\.vimeo\.com)/[^"\']+)["\'][^>]*>\s*</iframe>(?:\s*</p>)?#i',
		static fn( array $m ) => tractat_video( 'https:' . html_entity_decode( $m[1] ) ),
		$html
	),
	20
);

/** Bloc de mapa. */
function tractat_bloc_mapa( array $atributs ): string {
	$museu  = 'museu' === ( $atributs['lloc'] ?? '' );
	$adreca = ( $museu ? tractat_dada( 'museu_adreca' ) . ', ' : '' ) . tractat_dada( 'codi_postal' ) . ' ' . tractat_dada( 'municipi' );
	$q      = rawurlencode( $adreca . ', Alacant' );
	wp_enqueue_script( 'tractat-incrustats' );
	return sprintf(
		'<div class="tractat-mapa" data-marc="%1$s" data-titol="%2$s"><p class="tractat-mapa__adreca">%3$s</p><p class="tractat-mapa__accions"><button type="button" class="wp-element-button tractat-mapa__boto" hidden>%4$s</button> <a href="%5$s">%6$s</a></p><p class="tractat-mapa__nota">%7$s</p></div>',
		esc_url( 'https://www.google.com/maps?q=' . $q . '&z=16&hl=ca&output=embed' ),
		/* translators: %s: adreça */
		esc_attr( sprintf( __( 'Mapa: %s', 'tractat-core' ), $adreca ) ),
		esc_html( $adreca ),
		esc_html__( 'Mostra el mapa', 'tractat-core' ),
		esc_url( 'https://www.google.com/maps/search/?api=1&query=' . $q ),
		esc_html__( 'Obri en Google Maps', 'tractat-core' ),
		esc_html__( 'El mapa és de Google, que pot usar galetes quan el mostres.', 'tractat-core' )
	);
}
