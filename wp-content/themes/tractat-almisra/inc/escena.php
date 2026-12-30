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

/** Botó per a tornar dalt: una fletxa que s'encén i ix disparada. Va dins del peu; el CSS el deixa fix en el cantó i el JavaScript el trau quan ja s'ha baixat. */
function tractat_amunt(): string {
	return '<a class="amunt" href="#top" aria-label="' . esc_attr__( 'Torna al principi de la pàgina', 'tractat-almisra' ) . '">'
		. '<svg class="amunt__foc" viewBox="0 0 80 170" width="80" height="170" aria-hidden="true" focusable="false"><g class="amunt__f1"><path fill="#d2501f" stroke="#1e1915" stroke-width="3" stroke-linejoin="round" d="M40 3C40 3 51 13 56 22C61 31 62 37 66 48C70 59 76 78 76 78C76 78 65 68 63 72C61 76 63 86 64 96C65 106 70 122 70 122C70 122 58 106 54 108C50 110 52 120 50 132C48 144 44 166 44 166C44 166 39 145 36 134C33 123 34 113 30 112C26 111 15 130 15 130C15 130 19 109 19 98C19 87 19 78 16 76C13 74 3 88 3 88C3 88 8 65 12 52C16 39 18 34 24 24C30 14 40 3 40 3Z"/><path fill="#f2a23a" d="M40 8C40 8 48 16 52 23C56 30 56 35 59 44C62 53 67 68 67 68C67 68 59 60 57 63C55 66 57 74 58 82C59 90 62 103 62 103C62 103 53 90 50 92C47 93 49 102 47 111C46 120 43 138 43 138C43 138 39 121 37 112C35 104 36 95 33 95C29 94 22 109 22 109C22 109 24 92 24 84C25 75 25 68 22 66C20 64 13 76 13 76C13 76 16 57 19 47C22 37 24 32 28 24C32 17 40 8 40 8Z"/><path fill="#ffe7a3" d="M40 15C40 15 45 21 47 27C50 32 50 36 52 43C54 50 57 61 57 61C57 61 52 55 51 58C49 60 50 66 51 72C52 79 54 89 54 89C54 89 48 79 46 80C45 81 46 88 45 95C44 102 42 116 42 116C42 116 39 103 38 96C37 89 37 83 35 82C33 82 28 94 28 94C28 94 30 80 30 74C30 67 30 61 29 60C27 59 23 67 23 67C23 67 25 53 27 45C29 37 30 34 33 28C35 22 40 15 40 15Z"/></g><g class="amunt__f2"><path fill="#d2501f" stroke="#1e1915" stroke-width="3" stroke-linejoin="round" d="M40 3C40 3 51 14 57 24C63 34 64 38 68 52C72 66 75 92 75 92C75 92 63 81 60 84C57 87 60 97 60 108C60 119 62 140 62 140C62 140 52 118 48 118C44 118 45 129 42 138C39 147 33 162 33 162C33 162 32 138 30 126C28 114 27 107 22 104C17 101 7 112 7 112C7 112 15 93 16 84C17 75 14 69 12 66C10 63 5 70 5 70C5 70 9 58 13 48C17 38 20 31 25 22C30 13 40 3 40 3Z"/><path fill="#f2a23a" d="M40 8C40 8 48 17 53 24C57 32 58 36 61 47C63 58 66 79 66 79C66 79 57 70 55 72C53 75 55 83 55 92C55 101 56 117 56 117C56 117 49 100 46 100C43 99 44 109 41 116C39 123 35 135 35 135C35 135 34 115 33 106C31 97 30 91 27 88C23 86 16 95 16 95C16 95 22 80 22 72C23 65 21 60 19 58C18 56 14 61 14 61C14 61 17 51 20 44C23 36 25 30 29 23C33 16 40 8 40 8Z"/><path fill="#ffe7a3" d="M40 15C40 15 45 22 48 28C50 34 51 37 53 45C55 54 56 70 56 70C56 70 51 63 49 65C48 67 49 73 49 80C49 87 50 100 50 100C50 100 46 86 44 86C42 86 42 93 41 98C40 104 37 113 37 113C37 113 36 98 35 91C34 84 34 79 32 77C30 76 25 82 25 82C25 82 28 71 29 65C29 59 28 56 27 54C26 52 24 56 24 56C24 56 26 49 28 43C29 37 31 32 33 27C36 21 40 15 40 15Z"/></g><g class="amunt__f3"><path fill="#d2501f" stroke="#1e1915" stroke-width="3" stroke-linejoin="round" d="M40 3C40 3 49 11 55 20C61 29 65 41 69 50C73 59 77 66 77 66C77 66 68 74 66 82C64 90 68 104 68 104C68 104 58 94 56 98C54 102 57 112 56 124C55 136 53 156 53 156C53 156 45 130 42 128C39 126 36 146 36 146C36 146 32 119 29 118C26 117 21 140 21 140C21 140 21 110 18 102C15 94 6 100 6 100C6 100 12 84 13 74C14 64 8 60 10 50C12 40 17 31 23 22C29 13 40 3 40 3Z"/><path fill="#f2a23a" d="M40 8C40 8 47 14 51 21C55 29 58 38 61 45C65 53 67 58 67 58C67 58 61 65 59 71C58 77 61 88 61 88C61 88 54 80 52 84C50 87 52 95 52 104C51 114 50 130 50 130C50 130 44 109 41 108C39 106 37 122 37 122C37 122 34 101 32 100C30 99 26 117 26 117C26 117 26 93 24 87C22 80 15 85 15 85C15 85 19 72 20 64C21 56 16 54 18 45C19 37 23 30 27 23C32 15 40 8 40 8Z"/><path fill="#ffe7a3" d="M40 15C40 15 44 19 47 25C50 31 51 38 53 44C55 50 57 54 57 54C57 54 53 59 52 64C51 68 53 77 53 77C53 77 48 71 47 74C46 76 48 83 47 90C47 97 46 110 46 110C46 110 42 94 41 92C39 91 38 103 38 103C38 103 36 87 35 86C34 85 31 100 31 100C31 100 31 81 30 76C28 71 24 75 24 75C24 75 27 65 28 59C28 53 25 50 26 44C27 37 29 32 32 27C35 21 40 15 40 15Z"/></g></svg>'
		. '<img class="amunt__fletxa" src="' . esc_url( get_theme_file_uri( 'assets/img/fletxa.webp' ) ) . '" width="126" height="300" alt="" decoding="async" fetchpriority="low"></a>';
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
