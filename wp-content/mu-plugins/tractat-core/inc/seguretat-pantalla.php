<?php
/**
 * El Tractat → Seguretat: què està bé i què falta tancar en el servidor de veritat.
 *
 * Només mira i ho conta. No canvia res ni envia res fora: l'única petició és a la carpeta d'imatges de la mateixa web.
 *
 * @package Tractat_Core
 */

defined( 'ABSPATH' ) || exit;

/** Plugins de la web antiga que encara estan en el servidor, encara que estiguen desactivats: nom => actiu. */
function tractat_plugins_que_sobren(): array {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
	$t = array();
	foreach ( get_plugins() as $f => $d ) {
		foreach ( array_keys( tractat_motius_plugins() ) as $clau ) {
			if ( str_starts_with( $f, $clau ) ) {
				$t[ $d['Name'] ] = is_plugin_active( $f );
			}
		}
	}
	return $t;
}

/** Es pot vore des de fora el contingut de la carpeta d'imatges? Null si no s'ha pogut comprovar. */
function tractat_carpeta_oberta(): ?bool {
	$r = wp_remote_get( trailingslashit( wp_get_upload_dir()['baseurl'] ), array( 'timeout' => 4, 'redirection' => 1 ) );
	return is_wp_error( $r ) ? null : 200 === wp_remote_retrieve_response_code( $r ) && 1 === preg_match( '#<title>\s*Index of|Parent Directory#i', wp_remote_retrieve_body( $r ) );
}

/** Repàs: [bé (true, false o null si no se sap), què es mira, què cal fer]. */
function tractat_repas_seguretat(): array {
	require_once ABSPATH . 'wp-admin/includes/update.php';
	$nova     = array_filter( (array) get_core_updates(), static fn( $u ) => 'upgrade' === ( $u->response ?? '' ) );
	$pendents = count( $nova ) + count( get_plugin_updates() ) + count( get_theme_updates() );
	$sobren   = tractat_plugins_que_sobren();
	$temes    = array_diff_key( wp_get_themes(), array_flip( array( get_stylesheet(), get_template(), (string) ( WP_Theme::get_core_default_theme() ?: null )?->get_stylesheet() ) ) );
	$admins   = get_users( array( 'role' => 'administrator', 'fields' => array( 'user_login' ) ) );
	$tipics   = array_intersect( array_map( static fn( $u ) => mb_strtolower( $u->user_login ), $admins ), array( 'admin', 'administrador', 'administrator', 'root', 'test', 'tractat', 'webmaster' ) );
	$carpeta  = tractat_carpeta_oberta();
	$llista   = static fn( array $n ) => implode( ', ', $n );

	return array(
		array(
			str_starts_with( home_url(), 'https://' ),
			__( 'La web va per HTTPS', 'tractat-core' ),
			__( 'Demana a l\'allotjament un certificat (solen posar-lo de franc) i canvia les dos adreces en Opcions → Generals.', 'tractat-core' ),
		),
		array(
			0 === $pendents,
			__( 'WordPress, plugins i temes al dia', 'tractat-core' ),
			/* translators: %d: nombre d'actualitzacions */
			sprintf( _n( 'Hi ha %d actualització pendent. Fes una còpia de seguretat i posa-la des del Tauler → Actualitzacions.', 'Hi ha %d actualitzacions pendents. Fes una còpia de seguretat i posa-les des del Tauler → Actualitzacions.', $pendents, 'tractat-core' ), $pendents ),
		),
		array(
			! $sobren,
			__( 'Els plugins de la web antiga estan esborrats', 'tractat-core' ),
			/* translators: %s: noms de plugins */
			sprintf( __( 'Encara hi són: %s. Desactivar-los no basta: els fitxers continuen en el servidor. Quan la web nova estiga en marxa i tingues una còpia de seguretat, esborra\'ls des d\'Extensions.', 'tractat-core' ), $llista( array_keys( $sobren ) ) ),
		),
		array(
			! $temes,
			__( 'No hi ha temes que ningú gasta', 'tractat-core' ),
			/* translators: %s: noms de temes */
			sprintf( __( 'Pots esborrar des d\'Aparença → Temes: %s. Deixa\'n un de WordPress de recanvi. El de la web antiga, només quan ja no vulgues tornar arrere.', 'tractat-core' ), $llista( array_map( static fn( WP_Theme $t ) => (string) $t->get( 'Name' ), $temes ) ) ),
		),
		array(
			! $tipics,
			__( 'Cap administrador té un nom fàcil d\'endevinar', 'tractat-core' ),
			/* translators: %s: noms d'usuari */
			sprintf( __( 'Es diuen: %s. Crea un altre administrador amb un nom que no siga evident, entra amb eixe i esborra l\'antic (WordPress et demanarà a qui passes les seues entrades).', 'tractat-core' ), $llista( $tipics ) ),
		),
		array(
			count( $admins ) <= 2,
			__( 'Hi ha pocs administradors', 'tractat-core' ),
			/* translators: %d: nombre d'administradors */
			sprintf( __( 'N\'hi ha %d. Per a escriure notícies i canviar textos n\'hi ha prou amb el rol d\'Editor: baixa els que no necessiten més i esborra els de qui ja no hi col·labora.', 'tractat-core' ), count( $admins ) ),
		),
		array(
			! get_option( 'users_can_register' ),
			__( 'Ningú es pot donar d\'alta tot sol', 'tractat-core' ),
			__( 'Lleva la marca de «Qualsevol s\'hi pot registrar» en Opcions → Generals.', 'tractat-core' ),
		),
		array(
			null === $carpeta ? null : ! $carpeta,
			__( 'La carpeta d\'imatges no es pot fullejar des de fora', 'tractat-core' ),
			null === $carpeta
				? __( 'No s\'ha pogut comprovar des del servidor.', 'tractat-core' )
				: __( 'Demana a l\'allotjament que lleve la llista de fitxers de les carpetes («Options -Indexes»).', 'tractat-core' ),
		),
		array(
			! ( WP_DEBUG && WP_DEBUG_DISPLAY ),
			__( 'Els errors no s\'ensenyen a les visites', 'tractat-core' ),
			__( 'En wp-config.php, posa WP_DEBUG a false.', 'tractat-core' ),
		),
		array(
			! ( defined( 'TRACTAT_SENSE_SEGURETAT' ) && TRACTAT_SENSE_SEGURETAT ),
			__( 'Les proteccions del Tractat estan enceses', 'tractat-core' ),
			__( 'En wp-config.php hi ha TRACTAT_SENSE_SEGURETAT. Si ja no cal, lleva eixa línia.', 'tractat-core' ),
		),
	);
}

add_action(
	'admin_menu',
	static function () {
		$t = __( 'Seguretat', 'tractat-core' );
		add_submenu_page( TRACTAT_TEXTOS_PAGINA, $t, $t, 'manage_options', 'tractat-seguretat', 'tractat_pantalla_seguretat' );
	},
	20
);

/** Pantalla. */
function tractat_pantalla_seguretat(): void {
	$repas = tractat_repas_seguretat();
	$falta = count( array_filter( $repas, static fn( $r ) => false === $r[0] ) );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Seguretat', 'tractat-core' ); ?></h1>
		<p>
			<?php
			echo esc_html(
				$falta
					/* translators: %d: coses pendents */
					? sprintf( _n( 'Falta %d cosa per tancar.', 'Falten %d coses per tancar.', $falta, 'tractat-core' ), $falta )
					: __( 'Tot el que es pot comprovar des d\'ací està bé.', 'tractat-core' )
			);
			?>
		</p>
		<table class="widefat striped" style="max-width:62rem">
			<tbody>
				<?php foreach ( $repas as [ $be, $que, $com ] ) : ?>
					<tr>
						<td style="width:7rem"><strong style="color:<?php echo $be ? '#00691c' : ( null === $be ? '#50575e' : '#b32d2e' ); ?>"><?php echo esc_html( $be ? __( 'Bé', 'tractat-core' ) : ( null === $be ? __( 'No se sap', 'tractat-core' ) : __( 'Per fer', 'tractat-core' ) ) ); ?></strong></td>
						<td><strong><?php echo esc_html( $que ); ?></strong><?php echo $be ? '' : '<br>' . esc_html( $com ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<h2><?php esc_html_e( 'Açò no es pot mirar des d\'ací', 'tractat-core' ); ?></h2>
		<ul class="ul-disc" style="max-width:62rem">
			<li><?php esc_html_e( 'Contrasenyes llargues i diferents per a WordPress, l\'allotjament, l\'FTP, la base de dades i el correu de l\'Associació. Si en dubtes, canvia-les.', 'tractat-core' ); ?></li>
			<li><?php esc_html_e( 'Verificació en dos passos per als administradors i per al compte de l\'allotjament.', 'tractat-core' ); ?></li>
			<li><?php esc_html_e( 'Còpies de seguretat automàtiques, guardades també fora del servidor. Prova alguna vegada que es poden recuperar.', 'tractat-core' ); ?></li>
		</ul>
	</div>
	<?php
}
