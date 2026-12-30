<?php
/**
 * Lletra pròpia, animació d'entrada i les dos mans del pacte.
 *
 * La lletra dels títols (tractat-campmirra.woff2) és la que ja usava la web de l'Associació. Té drets
 * reservats i no va en el repositori públic: només es carrega si el fitxer és en assets/fonts. Sense ella,
 * els títols es veuen en Texturina.
 *
 * @package Tractat_Almisra
 */

defined( 'ABSPATH' ) || exit;

/** Hi ha la lletra pròpia instal·lada? */
function tractat_te_lletra(): bool {
	static $te = null;
	return $te ??= is_readable( get_theme_file_path( 'assets/fonts/tractat-campmirra.woff2' ) );
}

/**
 * Declaració de la font. Les xifres es deixen fora a posta: en esta lletra el 4 i el 5 són medievals
 * i els anys costarien de llegir. El guió i la barra tampoc, perquè hi són espases. size-adjust la iguala a Texturina.
 */
function tractat_css_lletra(): string {
	return tractat_te_lletra() ? sprintf(
		'@font-face{font-family:"Tractat Camp de Mirra";src:url("%s") format("woff2");font-weight:100 900;font-display:swap;size-adjust:132%%;unicode-range:U+20-2C,U+2E,U+3A-7E,U+A0-FF,U+13F-140,U+152-153,U+2018-201E,U+2026}',
		esc_url( get_theme_file_uri( 'assets/fonts/tractat-campmirra.woff2' ) )
	) : '';
}

add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( tractat_te_lletra() ) {
			wp_add_inline_style( 'tractat-base', tractat_css_lletra() );
		}
	},
	6
);
add_filter(
	'block_editor_settings_all',
	static function ( array $ajustos ): array {
		if ( tractat_te_lletra() ) {
			$ajustos['styles'][] = array( 'css' => tractat_css_lletra() );
		}
		return $ajustos;
	}
);

/** Les dos mans que són coloms: l'or i el roig de les dos corones. */
function tractat_bloc_manetes( array $atributs = array() ): string {
	$ma = 'M141 164C172 158 208 149 246 150C296 151 323 180 322 217C320 265 240 285 233 314C231 322 236 322 246 322C253 323 255 327 259 330C335 318 415 292 503 293C545 294 568 308 568 325C568 342 551 350 527 350C485 350 440 352 409 361C403 364 404 371 412 371C460 362 515 361 565 362C597 363 613 376 613 391C613 409 592 418 566 419C520 421 474 422 428 423C421 425 422 435 430 435C474 432 520 433 563 434C600 436 619 452 619 471C619 481 613 485 603 484C548 480 494 471 438 470C430 472 431 484 440 485C486 487 530 491 575 495C591 497 598 503 597 511C596 520 588 524 575 528C528 541 478 545 430 544C334 541 238 523 162 482C102 449 68 412 71 385C76 344 112 324 146 302C180 281 204 262 203 241C201 214 171 189 141 164ZM245 189a14 14 0 1 0 .1 0Z';
	return '<div class="wp-block-tractat-manetes manetes"><svg viewBox="30 30 610 530" role="img" aria-label="' . esc_attr__( 'Dos mans en forma de colom que es troben: el pacte entre les dos corones', 'tractat-almisra' ) . '">'
		. '<g class="manetes__roja"><path fill-rule="evenodd" transform="matrix(-.9968 .0664 .1613 .9519 599.84 -106.08)" d="' . $ma . '"/></g>'
		. '<g class="manetes__daurada"><path fill-rule="evenodd" d="' . $ma . '"/></g></svg></div>';
}

/**
 * El títol de la portada s'escriu paraula a paraula. Cada paraula va en el seu span perquè l'animació siga
 * només CSS; el text continua sencer per a lectors de pantalla i cercadors.
 */
add_filter(
	'render_block_core/cover',
	static function ( string $html, array $bloc ): string {
		if ( ! str_contains( ' ' . ( $bloc['attrs']['className'] ?? '' ) . ' ', ' portada ' ) ) {
			return $html;
		}
		return (string) preg_replace_callback(
			'#(<h1\b[^>]*>)([^<]+)(</h1>)#u',
			static function ( array $m ): string {
				$i = 0;
				return $m[1] . implode( ' ', array_map( static function ( string $mot ) use ( &$i ): string {
					return '<span class="mot" style="--i:' . ( $i++ ) . '">' . $mot . '</span>';
				}, preg_split( '/\s+/u', trim( $m[2] ) ) ) ) . $m[3];
			},
			$html,
			1
		);
	},
	15,
	2
);

/** Botó per a tornar dalt: una fletxa d'arquer. Va dins del peu; el CSS el deixa fix en el cantó i el JavaScript el trau quan ja s'ha baixat. */
function tractat_amunt(): string {
	return '<a class="amunt" href="#top" aria-label="' . esc_attr__( 'Torna al principi de la pàgina', 'tractat-almisra' ) . '">'
		. '<svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12 1.5 17 9.2l-3.9-1.4V16l2.9 2.2v4.3L12 19.6l-4 2.9v-4.3l2.9-2.2V7.8L7 9.2Z"/></svg></a>';
}

add_filter(
	'render_block_core/template-part',
	static function ( string $html, array $bloc ): string {
		if ( 'footer' !== ( $bloc['attrs']['slug'] ?? '' ) || is_admin() ) {
			return $html;
		}
		wp_enqueue_style( 'tractat-amunt' );
		wp_enqueue_script( 'tractat-amunt' );
		return (string) preg_replace_callback( '#</footer>\s*$#', static fn() => tractat_amunt() . '</footer>', $html, 1 );
	},
	10,
	2
);
