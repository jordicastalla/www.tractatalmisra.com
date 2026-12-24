<?php
/**
 * Tipus de contingut (actor, cartell), taxonomies i camps.
 *
 * @package Tractat_Core
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'tractat_registra_tipus', 5 );

/** Registra els CPT i les taxonomies. Les rutes públiques només s'activen quan la web està en marxa. */
function tractat_registra_tipus(): void {
	$public = tractat_en_marxa();

	register_post_type(
		'actor',
		array(
			'labels'        => array(
				'name'               => __( 'Qui ho fem', 'tractat-core' ),
				'singular_name'      => __( 'Membre de l\'elenc', 'tractat-core' ),
				'menu_name'          => __( 'Qui ho fem', 'tractat-core' ),
				'add_new'            => __( 'Afig una persona', 'tractat-core' ),
				'add_new_item'       => __( 'Afig una persona a l\'elenc', 'tractat-core' ),
				'edit_item'          => __( 'Edita la fitxa', 'tractat-core' ),
				'view_item'          => __( 'Mostra la fitxa', 'tractat-core' ),
				'view_items'         => __( 'Mostra l\'elenc', 'tractat-core' ),
				'search_items'       => __( 'Busca en l\'elenc', 'tractat-core' ),
				'not_found'          => __( 'No s\'ha trobat ningú.', 'tractat-core' ),
				'all_items'          => __( 'Tot l\'elenc', 'tractat-core' ),
				'featured_image'     => __( 'Retrat', 'tractat-core' ),
				'set_featured_image' => __( 'Tria el retrat', 'tractat-core' ),
			),
			'public'        => $public,
			'show_ui'       => true,
			'show_in_menu'  => true,
			'show_in_rest'  => true,
			'menu_position' => 21,
			'menu_icon'     => 'dashicons-groups',
			'supports'      => array( 'title', 'editor', 'thumbnail', 'page-attributes', 'custom-fields', 'revisions' ),
			'has_archive'   => $public ? 'qui-ho-fem' : false,
			'rewrite'       => $public ? array(
				'slug'       => 'qui-ho-fem',
				'with_front' => false,
			) : false,
		)
	);

	register_post_type(
		'cartell',
		array(
			'labels'        => array(
				'name'               => __( 'Cartelleria', 'tractat-core' ),
				'singular_name'      => __( 'Cartell', 'tractat-core' ),
				'menu_name'          => __( 'Cartells', 'tractat-core' ),
				'add_new'            => __( 'Afig un cartell', 'tractat-core' ),
				'add_new_item'       => __( 'Afig un cartell', 'tractat-core' ),
				'edit_item'          => __( 'Edita el cartell', 'tractat-core' ),
				'view_item'          => __( 'Mostra el cartell', 'tractat-core' ),
				'view_items'         => __( 'Mostra la cartelleria', 'tractat-core' ),
				'search_items'       => __( 'Busca cartells', 'tractat-core' ),
				'not_found'          => __( 'No s\'ha trobat cap cartell.', 'tractat-core' ),
				'all_items'          => __( 'Tots els cartells', 'tractat-core' ),
				'featured_image'     => __( 'Imatge del cartell', 'tractat-core' ),
				'set_featured_image' => __( 'Tria la imatge del cartell', 'tractat-core' ),
			),
			'public'        => $public,
			'show_ui'       => true,
			'show_in_menu'  => true,
			'show_in_rest'  => true,
			'menu_position' => 22,
			'menu_icon'     => 'dashicons-format-image',
			'supports'      => array( 'title', 'editor', 'thumbnail', 'custom-fields', 'revisions' ),
			'has_archive'   => $public ? 'arxiu/cartelleria' : false,
			'rewrite'       => $public ? array(
				'slug'       => 'arxiu/cartelleria',
				'with_front' => false,
			) : false,
		)
	);

	register_taxonomy(
		'grup_elenc',
		'actor',
		array(
			'labels'             => array(
				'name'          => __( 'Grups de l\'elenc', 'tractat-core' ),
				'singular_name' => __( 'Grup de l\'elenc', 'tractat-core' ),
			),
			'hierarchical'       => true,
			'show_in_rest'       => true,
			'show_admin_column'  => true,
			// Els grups es filtren dins de /qui-ho-fem/; no generen pàgines pròpies per a no duplicar contingut.
			'public'             => false,
			'publicly_queryable' => false,
			'show_ui'            => true,
			'rewrite'            => false,
		)
	);

	register_taxonomy(
		'autor_cartell',
		'cartell',
		array(
			'labels'             => array(
				'name'          => __( 'Autors i autores', 'tractat-core' ),
				'singular_name' => __( 'Autoria', 'tractat-core' ),
				'add_new_item'  => __( 'Afig un autor o autora', 'tractat-core' ),
			),
			'hierarchical'       => false,
			'show_in_rest'       => true,
			'show_admin_column'  => true,
			'public'             => $public,
			'show_ui'            => true,
			'rewrite'            => $public ? array(
				'slug'       => 'arxiu/autoria',
				'with_front' => false,
			) : false,
		)
	);

	$camp = static fn( string $tipus, string $etiqueta, callable $neteja, $defecte, $api = true ) => array(
		'type'              => $tipus,
		'label'             => $etiqueta,
		'single'            => true,
		'default'           => $defecte,
		'show_in_rest'      => $api,
		'sanitize_callback' => $neteja,
		'auth_callback'     => static fn( $_pot, $_clau, $id ) => current_user_can( 'edit_post', $id ),
	);
	register_post_meta( 'actor', 'personatge', $camp( 'string', __( 'Personatge', 'tractat-core' ), 'sanitize_text_field', '' ) );
	register_post_meta( 'actor', 'anys_participacio', $camp( 'string', __( 'Anys de participació', 'tractat-core' ), 'sanitize_text_field', '' ) );
	register_post_meta( 'actor', 'estat', $camp( 'string', __( 'Estat', 'tractat-core' ), static fn( $v ) => 'historic' === $v ? 'historic' : 'actiu', 'actiu' ) );
	register_post_meta( 'actor', 'tipus', $camp( 'string', __( 'Tipus', 'tractat-core' ), static fn( $v ) => 'collectiu' === $v ? 'collectiu' : 'individual', 'individual' ) );
	// Qui té esta marca (sobretot menors) no s'ha de poder llistar des de fora: només ix en mode edició.
	register_post_meta( 'actor', 'no_indexar', $camp( 'boolean', __( 'No indexar', 'tractat-core' ), 'rest_sanitize_boolean', false, array( 'schema' => array( 'context' => array( 'edit' ) ) ) ) );
	register_post_meta( 'cartell', 'any_edicio', $camp( 'integer', __( 'Any de l\'edició', 'tractat-core' ), 'absint', 0 ) );
}

/**
 * Regenera les rutes quan canvia l'estat de la web.
 * En esborrar-les, WordPress les torna a crear en la visita següent, ja amb els tipus registrats com toca.
 */
foreach ( array( 'add_option_tractat_estat', 'update_option_tractat_estat' ) as $tractat_ganxo ) {
	add_action( $tractat_ganxo, static fn() => delete_option( 'rewrite_rules' ) );
}
unset( $tractat_ganxo );

/**
 * Ordre i paginació dels arxius: tot en una sola pàgina.
 * L'elenc va per l'ordre manual i els cartells per any.
 */
add_action(
	'pre_get_posts',
	static function ( WP_Query $q ) {
		if ( is_admin() || ! $q->is_main_query() ) {
			return;
		}
		if ( $q->is_post_type_archive( 'actor' ) ) {
			$q->set( 'posts_per_page', -1 );
			$q->set(
				'orderby',
				array(
					'menu_order' => 'ASC',
					'title'      => 'ASC',
				)
			);
		} elseif ( $q->is_post_type_archive( 'cartell' ) || $q->is_tax( 'autor_cartell' ) ) {
			$q->set( 'posts_per_page', -1 );
			$q->set( 'orderby', 'date' );
			$q->set( 'order', 'ASC' );
		}
	}
);

/**
 * Consultes de l'elenc en els blocs. WordPress no aplica els filtres de taxonomies sense pàgina pròpia,
 * com ara els grups de l'elenc, i sense això les dos corones mostrarien les mateixes persones.
 */
add_filter(
	'query_loop_block_query_vars',
	static function ( array $vars, WP_Block $bloc ) {
		$q = $bloc->context['query'] ?? array();
		if ( 'actor' !== ( $q['postType'] ?? '' ) || ! empty( $q['inherit'] ) ) {
			return $vars;
		}
		// WordPress 7 guarda els termes dins de «include»; les versions anteriors, directament.
		$termes = $q['taxQuery']['include']['grup_elenc'] ?? $q['taxQuery']['grup_elenc'] ?? array();
		if ( $termes ) {
			$vars['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array(
					'taxonomy' => 'grup_elenc',
					'terms'    => array_map( 'intval', (array) $termes ),
				),
			);
		}
		// Només qui hi participa ara.
		$vars['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
			'relation' => 'OR',
			array(
				'key'     => 'estat',
				'compare' => 'NOT EXISTS',
			),
			array(
				'key'     => 'estat',
				'value'   => 'historic',
				'compare' => '!=',
			),
		);
		return $vars;
	},
	10,
	2
);

/** Classes per a filtrar sense recarregar: dècada, grup, autoria i estat. */
add_filter(
	'post_class',
	static function ( array $classes, $_c, int $id ) {
		$tipus = get_post_type( $id );
		if ( 'cartell' === $tipus ) {
			$any = (int) get_post_meta( $id, 'any_edicio', true );
			if ( $any ) {
				$classes[] = 'decada-' . ( intdiv( $any, 10 ) * 10 );
			}
			foreach ( (array) get_the_terms( $id, 'autor_cartell' ) as $t ) {
				if ( $t instanceof WP_Term ) {
					$classes[] = 'autor-' . $t->slug;
				}
			}
		} elseif ( 'actor' === $tipus ) {
			$classes[] = 'estat-' . ( get_post_meta( $id, 'estat', true ) ?: 'actiu' );
			$classes[] = 'tipus-' . ( get_post_meta( $id, 'tipus', true ) ?: 'individual' );
			foreach ( (array) get_the_terms( $id, 'grup_elenc' ) as $t ) {
				if ( $t instanceof WP_Term ) {
					$classes[] = 'grup-' . $t->slug;
				}
			}
		}
		return $classes;
	},
	10,
	3
);

/* ---------- Caixes de camps ---------- */

add_action(
	'add_meta_boxes',
	static function () {
		add_meta_box( 'tractat-actor', __( 'Dades de la fitxa', 'tractat-core' ), 'tractat_caixa_actor', 'actor', 'side', 'high' );
		add_meta_box( 'tractat-cartell', __( 'Dades del cartell', 'tractat-core' ), 'tractat_caixa_cartell', 'cartell', 'side', 'high' );
	}
);

/** Camps de la fitxa d'una persona. */
function tractat_caixa_actor( WP_Post $post ): void {
	wp_nonce_field( 'tractat_camps', 'tractat_camps_nonce' );
	$v = static fn( string $k ) => get_post_meta( $post->ID, $k, true );
	?>
	<p><label><?php esc_html_e( 'Personatge o funció', 'tractat-core' ); ?><br>
		<input class="widefat" type="text" name="tractat[personatge]" value="<?php echo esc_attr( $v( 'personatge' ) ); ?>"></label></p>
	<p><label><?php esc_html_e( 'Anys de participació', 'tractat-core' ); ?><br>
		<input class="widefat" type="text" name="tractat[anys_participacio]" value="<?php echo esc_attr( $v( 'anys_participacio' ) ); ?>" placeholder="2018–2026"></label></p>
	<p><label><?php esc_html_e( 'Estat', 'tractat-core' ); ?><br>
		<select class="widefat" name="tractat[estat]">
			<option value="actiu" <?php selected( $v( 'estat' ), 'actiu' ); ?>><?php esc_html_e( 'Elenc actual', 'tractat-core' ); ?></option>
			<option value="historic" <?php selected( $v( 'estat' ), 'historic' ); ?>><?php esc_html_e( 'Històric (ja no hi participa)', 'tractat-core' ); ?></option>
		</select></label></p>
	<p><label><?php esc_html_e( 'Tipus', 'tractat-core' ); ?><br>
		<select class="widefat" name="tractat[tipus]">
			<option value="individual" <?php selected( $v( 'tipus' ), 'individual' ); ?>><?php esc_html_e( 'Una persona', 'tractat-core' ); ?></option>
			<option value="collectiu" <?php selected( $v( 'tipus' ), 'collectiu' ); ?>><?php esc_html_e( 'Un grup', 'tractat-core' ); ?></option>
		</select></label></p>
	<p><label><input type="checkbox" name="tractat[no_indexar]" value="1" <?php checked( (bool) $v( 'no_indexar' ) ); ?>>
		<?php esc_html_e( 'No mostrar en Google (recomanat per a menors d\'edat)', 'tractat-core' ); ?></label></p>
	<p class="description"><?php esc_html_e( 'Quan algú deixe l\'elenc, canvia l\'estat a «Històric» i crea una fitxa nova per a la persona que entra. No reutilitzes mai una fitxa.', 'tractat-core' ); ?></p>
	<?php
}

/** Camps del cartell. */
function tractat_caixa_cartell( WP_Post $post ): void {
	wp_nonce_field( 'tractat_camps', 'tractat_camps_nonce' );
	?>
	<p><label><?php esc_html_e( 'Any de l\'edició', 'tractat-core' ); ?><br>
		<input class="widefat" type="number" min="1976" max="2100" name="tractat[any_edicio]" value="<?php echo esc_attr( get_post_meta( $post->ID, 'any_edicio', true ) ); ?>"></label></p>
	<p class="description"><?php esc_html_e( 'Posa la imatge com a imatge destacada i el nom de l\'artista en «Autors i autores». El text de l\'editor és la nota sobre el cartell.', 'tractat-core' ); ?></p>
	<?php
}

add_action(
	'save_post',
	static function ( int $id, WP_Post $post ) {
		if ( ! in_array( $post->post_type, array( 'actor', 'cartell' ), true )
			|| ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE )
			|| ! isset( $_POST['tractat_camps_nonce'] )
			|| ! wp_verify_nonce( sanitize_key( $_POST['tractat_camps_nonce'] ), 'tractat_camps' )
			|| ! current_user_can( 'edit_post', $id ) ) {
			return;
		}
		$dades = isset( $_POST['tractat'] ) ? (array) wp_unslash( $_POST['tractat'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- es neteja en register_post_meta.
		$camps = 'actor' === $post->post_type ? array( 'personatge', 'anys_participacio', 'estat', 'tipus' ) : array( 'any_edicio' );
		foreach ( $camps as $c ) {
			if ( isset( $dades[ $c ] ) ) {
				update_post_meta( $id, $c, $dades[ $c ] );
			}
		}
		if ( 'actor' === $post->post_type ) {
			update_post_meta( $id, 'no_indexar', ! empty( $dades['no_indexar'] ) );
		}
	},
	10,
	2
);

/* ---------- Columnes de l'escriptori ---------- */

add_filter(
	'manage_actor_posts_columns',
	static fn( array $c ) => array_slice( $c, 0, 2, true ) + array(
		'personatge' => __( 'Personatge', 'tractat-core' ),
		'estat'      => __( 'Estat', 'tractat-core' ),
	) + array_slice( $c, 2, null, true )
);
add_filter( 'manage_cartell_posts_columns', static fn( array $c ) => array_slice( $c, 0, 2, true ) + array( 'any_edicio' => __( 'Any', 'tractat-core' ) ) + array_slice( $c, 2, null, true ) );
$tractat_columna = static function ( string $columna, int $id ) {
	if ( 'estat' === $columna ) {
		echo esc_html( 'historic' === get_post_meta( $id, 'estat', true ) ? __( 'Històric', 'tractat-core' ) : __( 'Actual', 'tractat-core' ) );
	} elseif ( in_array( $columna, array( 'personatge', 'any_edicio' ), true ) ) {
		echo esc_html( get_post_meta( $id, $columna, true ) );
	}
};
add_action( 'manage_actor_posts_custom_column', $tractat_columna, 10, 2 );
add_action( 'manage_cartell_posts_custom_column', $tractat_columna, 10, 2 );
