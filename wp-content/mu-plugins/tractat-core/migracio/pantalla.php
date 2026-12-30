<?php
/**
 * Pantalla de l'assistent i ordres de WP-CLI.
 *
 * @package Tractat_Core
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_menu',
	static function () {
		add_management_page( __( 'Migració del Tractat', 'tractat-core' ), __( 'Migració del Tractat', 'tractat-core' ), 'manage_options', 'tractat-migracio', 'tractat_pantalla_migracio' );
	}
);

/** Botó d'una acció de l'assistent. */
function tractat_boto_accio( string $accio, string $text, string $classe = 'button', bool $actiu = true ): void {
	?>
	<form method="post" id="tractat-<?php echo esc_attr( $accio ); ?>" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin-right:.5em">
		<?php wp_nonce_field( 'tractat_' . $accio ); ?>
		<input type="hidden" name="action" value="tractat_migra">
		<input type="hidden" name="pas" value="<?php echo esc_attr( $accio ); ?>">
		<button class="<?php echo esc_attr( $classe ); ?>"<?php disabled( ! $actiu ); ?>><?php echo esc_html( $text ); ?></button>
	</form>
	<?php
}

add_action(
	'admin_post_tractat_migra',
	static function () {
		$pas = isset( $_POST['pas'] ) ? sanitize_key( $_POST['pas'] ) : '';
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'No tens permís per a fer açò.', 'tractat-core' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'tractat_' . $pas );
		tractat_mes_marge();
		tractat_explica_errors();
		$torna = 'fet';
		try {
			switch ( $pas ) {
				case 'prepara':
					tractat_tanda( 12 );
					tractat_prepara();
					break;
				case 'publica':
					tractat_publica();
					break;
				case 'desfes':
					tractat_desfes();
					break;
				case 'desfes_imatges':
					tractat_desfes_imatges();
					break;
				case 'plugins':
					$tria    = isset( $_POST['plugins'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['plugins'] ) ) : array();
					$tria    = array_values( array_intersect( $tria, array_keys( tractat_plugins_antics() ) ) );
					$r       = tractat_registre();
					$r['plugins'] = array_values( array_unique( array_merge( $r['plugins'], $tria ) ) );
					tractat_desa_registre( $r );
					deactivate_plugins( $tria );
					break;
				default:
					$torna = 'desconegut';
			}
			delete_transient( 'tractat_error' );
		} catch ( Tractat_Pausa $e ) {
			$torna = 'falta';
		} catch ( Throwable $e ) {
			set_transient( 'tractat_error', tractat_descriu_error( $e->getMessage(), $e->getFile(), $e->getLine() ), HOUR_IN_SECONDS );
			$torna = 'error';
		}
		wp_safe_redirect( admin_url( 'tools.php?page=tractat-migracio&resultat=' . $torna . '&pas=' . $pas ) );
		exit;
	}
);

/** La mateixa preparació, per tandes: la pantalla la va demanant fins que està tot. */
add_action(
	'wp_ajax_tractat_prepara',
	static function () {
		check_ajax_referer( 'tractat_prepara' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}
		tractat_mes_marge();
		tractat_explica_errors();
		$acabat = true;
		try {
			tractat_tanda( 8 );
			tractat_prepara();
			delete_transient( 'tractat_error' );
		} catch ( Tractat_Pausa $e ) {
			$acabat = false;
		} catch ( Throwable $e ) {
			$detall = tractat_descriu_error( $e->getMessage(), $e->getFile(), $e->getLine() );
			set_transient( 'tractat_error', $detall, HOUR_IN_SECONDS );
			wp_send_json_error( array( 'detall' => $detall ) );
		}
		wp_send_json_success( array( 'acabat' => $acabat, 'fets' => count( tractat_registre()['creats'] ) ) );
	}
);

add_action(
	'wp_ajax_tractat_imatges',
	static function () {
		check_ajax_referer( 'tractat_imatges' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}
		tractat_mes_marge();
		tractat_explica_errors();
		foreach ( tractat_imatges_pendents( 2 ) as $id ) {
			// Si una imatge ha tallat el servidor dos vegades, es deixa com està i es continua amb la resta.
			$intents = (int) get_post_meta( $id, '_tractat_intents', true );
			if ( $intents > 1 ) {
				update_post_meta( $id, '_tractat_webp', 'error' );
			} else {
				update_post_meta( $id, '_tractat_intents', $intents + 1 );
				tractat_convertix_imatge( $id );
			}
			delete_post_meta( $id, '_tractat_intents' );
		}
		wp_send_json_success( array( 'pendents' => count( tractat_imatges_pendents() ) ) );
	}
);

/** Pantalla. */
function tractat_pantalla_migracio(): void {
	$r         = tractat_registre();
	$preparat  = isset( $r['creats']['pagina:inici'] );
	$marxa     = tractat_en_marxa();
	$obstacles = tractat_obstacles();
	$pendents  = count( tractat_imatges_pendents() );
	$resultat  = isset( $_GET['resultat'] ) ? sanitize_key( $_GET['resultat'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Migració del Tractat', 'tractat-core' ); ?></h1>
		<?php if ( 'fet' === $resultat ) : ?>
			<div class="notice notice-success"><p><?php esc_html_e( 'Fet.', 'tractat-core' ); ?></p></div>
		<?php elseif ( 'falta' === $resultat ) : ?>
			<div class="notice notice-warning"><p><?php esc_html_e( 'Ja n\'hi ha una part feta. Torna a prémer «Prepara el contingut» per a continuar.', 'tractat-core' ); ?></p></div>
		<?php endif; ?>
		<?php $error = (string) get_transient( 'tractat_error' ) ?: ( 'error' === $resultat ? __( 'El servidor ha tallat la petició sense dir per què.', 'tractat-core' ) : '' ); ?>
		<?php if ( $error ) : ?>
			<div class="notice notice-error"><p><?php esc_html_e( 'L\'últim pas no s\'ha pogut acabar. No s\'ha perdut res i pots tornar-ho a provar. Si torna a passar, copia esta línia i passa-la a qui t\'ajuda amb la web:', 'tractat-core' ); ?></p><p><code><?php echo esc_html( $error ); ?></code></p></div>
		<?php endif; ?>
		<?php if ( ! $marxa && TRACTAT_TEMA === get_stylesheet() ) : ?>
			<div class="notice notice-warning"><p><?php esc_html_e( 'El tema nou ja està activat, però les pàgines noves encara no estan publicades: les visites veuen les pàgines antigues descol·locades. Torna a activar el tema d\'abans en Aparença → Temes. El nou l\'activa este assistent en el pas 4.', 'tractat-core' ); ?></p></div>
		<?php endif; ?>
		<p><strong><?php echo esc_html( $marxa ? __( 'La web nova està en marxa.', 'tractat-core' ) : __( 'La web nova encara no és pública.', 'tractat-core' ) ); ?></strong></p>
		<p><?php esc_html_e( 'Fes una còpia de seguretat abans de començar. Este assistent no esborra res i tots els passos es poden desfer.', 'tractat-core' ); ?></p>

		<h2><?php esc_html_e( '1. Prepara el contingut', 'tractat-core' ); ?></h2>
		<p><?php esc_html_e( 'Crea les pàgines noves en esborrany, les fitxes de l\'elenc, els cartells, els menús i els textos compartits. Pots repetir-ho: no fa duplicats ni toca el que hages editat.', 'tractat-core' ); ?></p>
		<p><?php tractat_boto_accio( 'prepara', $preparat ? __( 'Torna a comprovar la preparació', 'tractat-core' ) : __( 'Prepara el contingut', 'tractat-core' ), $preparat ? 'button' : 'button button-primary' ); ?>
			<span id="tractat-prepara-estat" role="status"></span></p>
		<script>
		document.getElementById( 'tractat-prepara' )?.addEventListener( 'submit', async ( e ) => {
			e.preventDefault();
			const f = e.currentTarget, b = f.querySelector( 'button' ), estat = document.getElementById( 'tractat-prepara-estat' );
			b.disabled = true;
			estat.textContent = <?php echo wp_json_encode( __( 'Preparant… Pot tardar uns minuts. No tanques esta pestanya.', 'tractat-core' ) ); ?>;
			let fallades = 0;
			for ( ;; ) {
				const r = await fetch( ajaxurl, { method: 'POST', body: new URLSearchParams( { action: 'tractat_prepara', _ajax_nonce: f.elements._wpnonce.value } ) } ).then( ( x ) => x.json() ).catch( () => null );
				if ( r?.success ) {
					fallades = 0;
					if ( r.data.acabat ) { location.href = <?php echo wp_json_encode( admin_url( 'tools.php?page=tractat-migracio&resultat=fet' ) ); ?>; return; }
					estat.textContent = <?php echo wp_json_encode( __( 'Preparant… No tanques esta pestanya. Peces fetes: ', 'tractat-core' ) ); ?> + r.data.fets;
				} else if ( r || ++fallades > 3 ) {
					// Un error explicat, o quatre talls seguits: la pantalla ensenya què ha passat.
					location.href = <?php echo wp_json_encode( admin_url( 'tools.php?page=tractat-migracio&resultat=error' ) ); ?>;
					return;
				} else {
					await new Promise( ( fet ) => setTimeout( fet, 2000 ) );
				}
			}
		} );
		</script>
		<?php if ( $preparat ) : ?>
			<table class="widefat striped" style="max-width:60rem">
				<thead><tr><th><?php esc_html_e( 'Pàgina nova', 'tractat-core' ); ?></th><th><?php esc_html_e( 'Adreça final', 'tractat-core' ); ?></th><th></th></tr></thead>
				<tbody>
				<?php foreach ( array_keys( tractat_pagines_noves() ) as $cami ) : ?>
					<?php
					$id = $r['creats'][ 'pagina:' . $cami ] ?? 0;
					if ( ! $id || ! get_post( $id ) ) {
						continue;
					}
					?>
					<tr>
						<td><?php echo esc_html( get_the_title( $id ) ); ?></td>
						<td><code><?php echo esc_html( 'inici' === $cami ? '/' : '/' . $cami ); ?></code></td>
						<td><a href="<?php echo esc_url( (string) get_edit_post_link( $id ) ); ?>"><?php esc_html_e( 'Edita', 'tractat-core' ); ?></a> · <a href="<?php echo esc_url( $marxa ? (string) get_permalink( $id ) : (string) get_preview_post_link( $id ) ); ?>"><?php esc_html_e( 'Mostra', 'tractat-core' ); ?></a></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<p>
				<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=actor' ) ); ?>"><?php esc_html_e( 'Fitxes de l\'elenc', 'tractat-core' ); ?></a> ·
				<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=cartell' ) ); ?>"><?php esc_html_e( 'Cartells', 'tractat-core' ); ?></a> ·
				<a href="<?php echo esc_url( admin_url( 'options-general.php?page=tractat-dades' ) ); ?>"><?php esc_html_e( 'Dades del Tractat', 'tractat-core' ); ?></a>
			</p>
		<?php endif; ?>

		<h2><?php esc_html_e( '2. Convertix les imatges a WebP', 'tractat-core' ); ?></h2>
		<?php if ( ! tractat_pot_webp() ) : ?>
			<p><?php esc_html_e( 'Este servidor no pot crear imatges WebP. Demana a l\'allotjament que active WebP en GD o Imagick. La web funcionarà igual amb les imatges actuals.', 'tractat-core' ); ?></p>
		<?php else : ?>
			<p><?php esc_html_e( 'Crea còpies lleugeres de les imatges. Els originals es queden com estan. Deixa la pestanya oberta fins que acabe.', 'tractat-core' ); ?></p>
			<p>
				<button type="button" class="button" id="tractat-imatges" data-nonce="<?php echo esc_attr( wp_create_nonce( 'tractat_imatges' ) ); ?>"<?php disabled( 0 === $pendents ); ?>><?php esc_html_e( 'Convertix les imatges', 'tractat-core' ); ?></button>
				<span id="tractat-imatges-estat" role="status">
				<?php
				/* translators: %d: nombre d'imatges */
				echo esc_html( sprintf( __( 'Pendents: %d', 'tractat-core' ), $pendents ) );
				?>
				</span>
			</p>
			<script>
			document.getElementById( 'tractat-imatges' )?.addEventListener( 'click', async ( e ) => {
				const b = e.currentTarget, estat = document.getElementById( 'tractat-imatges-estat' );
				b.disabled = true;
				let abans = Infinity, fallades = 0;
				for ( ;; ) {
					const r = await fetch( ajaxurl, { method: 'POST', body: new URLSearchParams( { action: 'tractat_imatges', _ajax_nonce: b.dataset.nonce } ) } ).then( ( x ) => x.json() ).catch( () => null );
					if ( ! r?.success && ++fallades < 4 ) { await new Promise( ( fet ) => setTimeout( fet, 2000 ) ); continue; }
					if ( ! r?.success ) { estat.textContent = <?php echo wp_json_encode( __( 'S\'ha interromput. Torna a prémer el botó per a continuar.', 'tractat-core' ) ); ?>; b.disabled = false; return; }
					fallades = 0;
					const n = r.data.pendents;
					estat.textContent = n ? <?php echo wp_json_encode( __( 'Pendents: ', 'tractat-core' ) ); ?> + n : <?php echo wp_json_encode( __( 'Totes les imatges estan convertides.', 'tractat-core' ) ); ?>;
					if ( ! n || n >= abans ) return;
					abans = n;
				}
			} );
			</script>
		<?php endif; ?>

		<h2><?php esc_html_e( '3. Repassa els pendents', 'tractat-core' ); ?></h2>
		<ul class="ul-disc">
			<?php foreach ( tractat_per_confirmar() as $punt ) : ?>
				<li><?php echo esc_html( $punt ); ?></li>
			<?php endforeach; ?>
		</ul>

		<h2><?php esc_html_e( '4. Posa en marxa la web nova', 'tractat-core' ); ?></h2>
		<?php if ( ! $marxa ) : ?>
			<p><?php esc_html_e( 'Activa el tema, publica les pàgines noves en les adreces de sempre, passa les antigues a esborrany i posa en marxa les redireccions 301.', 'tractat-core' ); ?></p>
			<?php foreach ( $obstacles as $o ) : ?>
				<p><?php echo esc_html( $o ); ?></p>
			<?php endforeach; ?>
			<p><?php tractat_boto_accio( 'publica', __( 'Posa en marxa la web nova', 'tractat-core' ), 'button button-primary', ! $obstacles ); ?></p>
		<?php else : ?>
			<p><?php tractat_boto_accio( 'desfes', __( 'Torna a la web antiga', 'tractat-core' ) ); ?></p>
			<p class="description"><?php esc_html_e( 'Recupera el tema, les pàgines i els ajustos d\'abans. El contingut nou es conserva en esborrany.', 'tractat-core' ); ?></p>
		<?php endif; ?>

		<?php $plugins = tractat_plugins_antics(); ?>
		<?php if ( $marxa && $plugins ) : ?>
			<h2><?php esc_html_e( '5. Desactiva els plugins de la plantilla antiga', 'tractat-core' ); ?></h2>
			<p><?php esc_html_e( 'Mentre estiguen actius continuaran carregant fitxers en totes les pàgines. Comprova primer que la web nova va bé.', 'tractat-core' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'tractat_plugins' ); ?>
				<input type="hidden" name="action" value="tractat_migra"><input type="hidden" name="pas" value="plugins">
				<?php foreach ( $plugins as $fitxer => $motiu ) : ?>
					<p><label><input type="checkbox" name="plugins[]" value="<?php echo esc_attr( $fitxer ); ?>" checked> <?php echo esc_html( $motiu ); ?></label></p>
				<?php endforeach; ?>
				<p><button class="button"><?php esc_html_e( 'Desactiva els marcats', 'tractat-core' ); ?></button></p>
			</form>
		<?php endif; ?>

		<?php $sobra = tractat_es_pot_esborrar(); ?>
		<?php if ( $sobra ) : ?>
			<h2><?php esc_html_e( 'Què es pot esborrar', 'tractat-core' ); ?></h2>
			<p><?php esc_html_e( 'Este contingut ja no fa falta. Esborra\'l a mà quan estigues segur que no el vols recuperar: si l\'esborres, el botó de tornar a la web antiga ja no el podrà restaurar.', 'tractat-core' ); ?></p>
			<?php foreach ( $sobra as $titol => $llista ) : ?>
				<details><summary><?php echo esc_html( $titol . ' (' . count( $llista ) . ')' ); ?></summary>
					<ul class="ul-disc">
						<?php foreach ( $llista as $id => $nom ) : ?>
							<li>
							<?php
							$url = get_edit_post_link( $id );
							echo $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $nom ) . '</a>' : esc_html( $nom . ' (ID ' . $id . ')' );
							?>
							</li>
						<?php endforeach; ?>
					</ul>
				</details>
			<?php endforeach; ?>
		<?php endif; ?>
	</div>
	<?php
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command(
		'tractat',
		new class() {
			/** Crea les pàgines, les fitxes, els cartells, els menús i els patrons. */
			public function prepara(): void {
				foreach ( tractat_prepara() as $k => $n ) {
					WP_CLI::log( "$k: $n" );
				}
				WP_CLI::success( 'Contingut preparat.' );
			}

			/** Convertix les imatges a WebP. */
			public function imatges(): void {
				$ids = tractat_imatges_pendents();
				$p   = WP_CLI\Utils\make_progress_bar( 'Imatges', count( $ids ) );
				foreach ( $ids as $id ) {
					tractat_convertix_imatge( $id );
					$p->tick();
				}
				$p->finish();
				WP_CLI::success( 'Imatges convertides.' );
			}

			/** Posa en marxa la web nova. */
			public function publica(): void {
				try {
					tractat_publica();
					WP_CLI::success( 'La web nova està en marxa.' );
				} catch ( Throwable $e ) {
					WP_CLI::error( $e->getMessage() );
				}
			}

			/** Torna a la web antiga. */
			public function desfes(): void {
				tractat_desfes();
				WP_CLI::success( 'S\'ha recuperat la web antiga.' );
			}

			/** Mostra els pendents i què es pot esborrar. */
			public function estat(): void {
				WP_CLI::log( tractat_en_marxa() ? 'Web nova en marxa.' : 'En preparació.' );
				foreach ( tractat_per_confirmar() as $t ) {
					WP_CLI::log( '- ' . $t );
				}
				foreach ( tractat_es_pot_esborrar() as $titol => $l ) {
					WP_CLI::log( $titol . ': ' . count( $l ) );
				}
			}
		}
	);
}
