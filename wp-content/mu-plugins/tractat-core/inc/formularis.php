<?php
/**
 * Formularis de contacte i de sol·licitud de soci/a.
 *
 * No demanen DNI ni dades bancàries, no desen res en la base de dades i no carreguen cap script.
 * Protecció: camp trampa, temps mínim signat i límit d'enviaments per connexió i en total. No s'usa nonce
 * perquè el formulari és anònim i ha de funcionar en pàgines servides des de la memòria cau.
 *
 * @package Tractat_Core
 */

defined( 'ABSPATH' ) || exit;

/** Camps de cada formulari: nom => [etiqueta, tipus, obligatori, autocomplete, llargària màxima]. */
function tractat_camps_formulari( string $tipus ): array {
	$comuns = array(
		'nom'   => array( __( 'Nom i cognoms', 'tractat-core' ), 'text', true, 'name', 120 ),
		'email' => array( __( 'Correu electrònic', 'tractat-core' ), 'email', true, 'email', 150 ),
	);
	return 'soci' === $tipus
		? $comuns + array(
			'telefon'  => array( __( 'Telèfon', 'tractat-core' ), 'tel', true, 'tel', 30 ),
			'missatge' => array( __( 'Vols comentar-nos alguna cosa? (opcional)', 'tractat-core' ), 'textarea', false, 'off', 3000 ),
		)
		: $comuns + array(
			'assumpte' => array( __( 'Assumpte', 'tractat-core' ), 'text', true, 'off', 150 ),
			'missatge' => array( __( 'Missatge', 'tractat-core' ), 'textarea', true, 'off', 5000 ),
		);
}

/** Signa el moment en què es mostra el formulari. */
function tractat_signa_temps( int $t ): string {
	return $t . '.' . substr( hash_hmac( 'sha256', 'tractat-form|' . $t, wp_salt( 'nonce' ) ), 0, 20 );
}

/** Renderitza el bloc de formulari. */
function tractat_bloc_formulari( array $atributs ): string {
	$tipus  = 'soci' === ( $atributs['tipus'] ?? '' ) ? 'soci' : 'contacte';
	$id     = 'formulari-' . $tipus;
	$estat  = isset( $_GET['enviat'] ) ? sanitize_key( $_GET['enviat'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$avisos = array(
		'ok'     => 'soci' === $tipus
			? __( 'Hem rebut la teua sol·licitud. Et contactarem per a completar l\'alta.', 'tractat-core' )
			: __( 'Hem rebut el teu missatge. Et contestarem tan prompte com puguem.', 'tractat-core' ),
		'camps'  => __( 'Falta algun camp obligatori o el correu no és vàlid. Revisa-ho i torna a enviar-lo.', 'tractat-core' ),
		/* translators: %s: correu de contacte */
		'limit'  => sprintf( __( 'S\'han enviat massa missatges en poc de temps. Torna a provar-ho d\'ací a una hora o escriu-nos a %s.', 'tractat-core' ), tractat_dada( 'correu' ) ),
		/* translators: %s: correu de contacte */
		'torna'  => sprintf( __( 'El missatge no s\'ha enviat perquè la pàgina havia caducat. Torna a omplir-lo i, si no va, escriu-nos a %s.', 'tractat-core' ), tractat_dada( 'correu' ) ),
		/* translators: %s: correu de contacte */
		'error'  => sprintf( __( 'No s\'ha pogut enviar. Escriu-nos directament a %s.', 'tractat-core' ), tractat_dada( 'correu' ) ),
	);

	ob_start();
	?>
	<form class="tractat-formulari" id="<?php echo esc_attr( $id ); ?>" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php if ( 'ok' === $estat ) : ?>
			<div class="tractat-rebut">
				<?php echo tractat_bloc_sincronitzat( array( 'slug' => 'missatge-enviat' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- blocs ja renderitzats. ?>
				<p class="tractat-avis tractat-avis--ok" role="status"><?php echo esc_html( $avisos['ok'] ); ?></p>
			</div>
		<?php elseif ( isset( $avisos[ $estat ] ) ) : ?>
			<p class="tractat-avis tractat-avis--error" role="alert"><?php echo esc_html( $avisos[ $estat ] ); ?></p>
		<?php endif; ?>
		<input type="hidden" name="action" value="tractat_formulari">
		<input type="hidden" name="tipus" value="<?php echo esc_attr( $tipus ); ?>">
		<input type="hidden" name="t" value="<?php echo esc_attr( tractat_signa_temps( time() ) ); ?>">
		<input type="hidden" name="tornada" value="<?php echo esc_attr( wp_make_link_relative( (string) get_permalink() ) ); ?>">
		<p class="tractat-trampa" aria-hidden="true"><label><?php esc_html_e( 'No òmpligues este camp', 'tractat-core' ); ?> <input type="text" name="web" tabindex="-1" autocomplete="off"></label></p>
		<?php foreach ( tractat_camps_formulari( $tipus ) as $nom => [ $etiqueta, $mena, $obligatori, $auto, $max ] ) : ?>
			<p class="tractat-camp">
				<label for="<?php echo esc_attr( $id . '-' . $nom ); ?>"><?php echo esc_html( $etiqueta ); ?></label>
				<?php if ( 'textarea' === $mena ) : ?>
					<textarea id="<?php echo esc_attr( $id . '-' . $nom ); ?>" name="<?php echo esc_attr( $nom ); ?>" rows="6" maxlength="<?php echo (int) $max; ?>"<?php echo $obligatori ? ' required' : ''; ?>></textarea>
				<?php else : ?>
					<input id="<?php echo esc_attr( $id . '-' . $nom ); ?>" type="<?php echo esc_attr( $mena ); ?>" name="<?php echo esc_attr( $nom ); ?>" autocomplete="<?php echo esc_attr( $auto ); ?>" maxlength="<?php echo (int) $max; ?>"<?php echo $obligatori ? ' required' : ''; ?>>
				<?php endif; ?>
			</p>
		<?php endforeach; ?>
		<p class="tractat-consentiment">
			<label><input type="checkbox" name="privadesa" value="1" required>
			<span><?php
				printf(
					/* translators: %s: enllaç a la política de privadesa */
					esc_html__( 'He llegit i accepte la %s.', 'tractat-core' ),
					'<a href="' . esc_url( home_url( user_trailingslashit( '/politica-de-privadesa' ) ) ) . '">' . esc_html__( 'política de privadesa', 'tractat-core' ) . '</a>'
				);
			?></span></label>
		</p>
		<div class="wp-block-button"><button type="submit" class="wp-block-button__link wp-element-button"><?php echo 'soci' === $tipus ? esc_html__( 'Envia la sol·licitud', 'tractat-core' ) : esc_html__( 'Envia el missatge', 'tractat-core' ); ?></button></div>
	</form>
	<?php
	return (string) ob_get_clean();
}

add_action( 'admin_post_nopriv_tractat_formulari', 'tractat_processa_formulari' );
add_action( 'admin_post_tractat_formulari', 'tractat_processa_formulari' );

/** Valida i envia el formulari per correu. */
function tractat_processa_formulari(): void {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- formulari públic i anònim; vegeu la capçalera del fitxer.
	$tipus   = isset( $_POST['tipus'] ) && 'soci' === $_POST['tipus'] ? 'soci' : 'contacte';
	$tornada = isset( $_POST['tornada'] ) ? sanitize_text_field( wp_unslash( $_POST['tornada'] ) ) : '/';
	$tornada = wp_validate_redirect( home_url( '/' . ltrim( $tornada, '/' ) ), home_url( '/' ) );
	$acaba   = static function ( string $estat ) use ( $tornada, $tipus ): never {
		wp_safe_redirect( add_query_arg( 'enviat', $estat, $tornada ) . '#formulari-' . $tipus, 303 );
		exit;
	};

	// Robots: contestem com si tot haguera anat bé i no enviem res.
	$t     = isset( $_POST['t'] ) ? sanitize_text_field( wp_unslash( $_POST['t'] ) ) : '';
	$temps = (int) $t;
	if ( ! empty( $_POST['web'] ) ) {
		$acaba( 'ok' );
	}
	// Ací pot haver-hi una persona (la pàgina era vella o el navegador ha omplit els camps tot sol): cal dir-li que no ha eixit.
	if ( ! hash_equals( tractat_signa_temps( $temps ), $t ) || time() - $temps < 3 ) {
		$acaba( 'torna' );
	}

	$dades = array();
	foreach ( tractat_camps_formulari( $tipus ) as $nom => [ , $mena, $obligatori, , $max ] ) {
		$valor         = isset( $_POST[ $nom ] ) && is_string( $_POST[ $nom ] ) ? wp_unslash( $_POST[ $nom ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$valor         = match ( $mena ) {
			'email'    => is_email( trim( $valor ) ) ? sanitize_email( $valor ) : '',
			'textarea' => sanitize_textarea_field( $valor ),
			default    => sanitize_text_field( $valor ),
		};
		$dades[ $nom ] = mb_substr( $valor, 0, $max );
		if ( $obligatori && '' === $dades[ $nom ] ) {
			$acaba( 'camps' );
		}
	}
	if ( empty( $_POST['privadesa'] ) ) {
		$acaba( 'camps' );
	}
	// phpcs:enable

	// Límit per hora: 5 enviaments per connexió i 60 en total. Es desa només un resum irreversible de la IP.
	$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$clau  = 'tractat_f_' . substr( hash_hmac( 'sha256', $ip, wp_salt() ), 0, 24 );
	$compte = (int) get_transient( $clau );
	$hora   = 'tractat_f_' . gmdate( 'YmdH' );
	$total  = (int) get_transient( $hora );
	if ( $compte >= 5 || $total >= 60 ) {
		$acaba( 'limit' );
	}
	set_transient( $clau, $compte + 1, HOUR_IN_SECONDS );
	set_transient( $hora, $total + 1, HOUR_IN_SECONDS );

	$assumpte = 'soci' === $tipus
		? __( 'Nova sol·licitud de soci/a', 'tractat-core' )
		/* translators: %s: assumpte escrit per la persona */
		: sprintf( __( 'Contacte web: %s', 'tractat-core' ), $dades['assumpte'] );
	$cos = '';
	foreach ( tractat_camps_formulari( $tipus ) as $nom => $camp ) {
		$cos .= $camp[0] . ":\n" . ( $dades[ $nom ] ?: '—' ) . "\n\n";
	}
	$cos .= '-- ' . "\n" . sprintf( /* translators: %s: adreça de la web */ __( 'Enviat des de %s', 'tractat-core' ), home_url() );

	$enviat = wp_mail(
		array_map( 'trim', explode( ',', tractat_dada( 'correu_formularis' ) ) ),
		'[' . wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) . '] ' . $assumpte,
		$cos,
		array( sprintf( 'Reply-To: %s <%s>', str_replace( array( '<', '>', '"', ',', ';', ':' ), '', $dades['nom'] ), $dades['email'] ) )
	);
	$acaba( $enviat ? 'ok' : 'error' );
}
