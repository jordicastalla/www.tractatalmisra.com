# El Tractat d'Almisrà: tema i plugin nous

Redisseny de [www.tractatalmisra.com](https://www.tractatalmisra.com) per a l'Associació Cultural del Tractat d'Almisrà.

| Peça | Carpeta | Què fa |
| --- | --- | --- |
| **Tema de blocs (FSE)** | `wp-content/themes/tractat-almisra` | L'aspecte: plantilles, colors, lletres i estils. Tot s'edita en Aparença → Editor. |
| **Plugin Tractat Core** | `wp-content/mu-plugins/tractat-core` | Les dades: elenc, cartells, redireccions 301, SEO, formularis, seguretat, imatges WebP i assistent de migració. Continua funcionant encara que un dia canvieu de tema. |

Cal WordPress 6.7 o posterior i PHP 8.2 o posterior.

## Instal·lació

**Feu abans una còpia de seguretat completa (fitxers i base de dades).** Si l'allotjament té un entorn de proves (*staging*), proveu-ho primer allí.

1. **Plugin.** Pugeu el zip `tractat-core.zip` en Plugins → Afig → Puja un plugin, i activeu-lo. (Si teniu FTP, també podeu copiar el contingut de `wp-content/mu-plugins/`. No feu les dos coses.)
2. **Tema.** Pugeu `tractat-almisra.zip` en Aparença → Temes → Afig → Puja un tema. **No l'activeu encara.**
3. **Prepareu el contingut.** En Eines → Migració del Tractat, premeu «Prepara el contingut». Crea les pàgines noves en esborrany, i la web pública no canvia. Va per tandes: no tanqueu la pestanya fins que diga «Fet».
4. **Convertiu les imatges** a WebP des de la mateixa pantalla. Els originals es conserven.
5. **Ompliu** El Tractat → Dades i quotes: NIF, domicili, compte bancari, horari i pròxima representació.
6. **Reviseu** les pàgines noves i la llista de pendents.
7. **Poseu en marxa la web nova.** Canvia el tema, publica les pàgines i activa les redireccions. Si alguna cosa no va bé, el botó «Torna a la web antiga» ho deixa tot com estava.
8. Envieu un missatge de prova des de `/contacte` i comproveu que arriba.
9. Buideu la memòria cau del servidor o del plugin de cau, si n'hi ha.

**Si un pas dona error**, la mateixa pantalla diu quin ha sigut. Es pot tornar a prémer el botó: continua per on anava i no repetix res.

**Si s'ha activat el tema nou abans d'hora**, torneu a activar el d'abans en Aparença → Temes. El nou l'activa l'assistent en el pas 7.

**Per a actualitzar** el plugin o el tema, pugeu el zip nou igual que la primera vegada i trieu «Reemplaça l'actual amb el/la que heu pujat». Els textos, les dades i la faena feta es conserven.

El pas 7 no esborra res. La mateixa pantalla llista els plugins i continguts antics que ja no fan falta, i els podeu esborrar a mà quan esteu segurs.

Amb WP-CLI: `wp tractat prepara`, `wp tractat imatges`, `wp tractat publica`, `wp tractat desfes` i `wp tractat estat`.

## Faena del dia a dia

- **Notícia nova:** Entrades → Afig. Poseu-hi imatge destacada i, si és un acte, el patró «Dades d'un acte».
- **Persona de l'elenc:** Qui ho fem → Afig una persona. El retrat és la imatge destacada. El personatge, els anys i l'estat es posen al costat. Si algú ja no hi participa, trieu «Històric» i no l'esborreu.
- **Cartell nou:** Cartells → Afig un cartell. El títol és l'any. Trieu-ne l'autoria i la imatge. L'arxiu, els filtres i el comptador s'actualitzen sols.
- **Telèfon, horari, compte, xarxes:** El Tractat → Dades i quotes. Canvien alhora en la portada, el peu, el museu i les dades per a Google.
- **Quota de soci, quota jove i aportació d'amics:** també en El Tractat → Dades i quotes. En canviar-les s'actualitzen soles en «Fes-te soci» i «Col·labora». Per a posar-les en un altre text, useu el codi curt `[tractat_dada clau="quota_adult"]` (o `quota_jove`, `aportacio_amics`).
- **Textos, vinyetes, botons i imatges de qualsevol pàgina:** El Tractat → Textos i imatges. Trieu la pàgina, canvieu les caselles i premeu «Desa els canvis». Cada desada queda en les revisions de la pàgina. L'editor de blocs continua servint igual: les dos pantalles escriuen en el mateix lloc.
- **Capçaleres il·lustrades i dibuix del peu:** en la mateixa pantalla. Les pàgines guarden la capçalera com a imatge destacada; el peu, les llistes, la cerca i la pàgina no trobada, en «Peu, llistes i pàgina no trobada». Sense imatge, ix el teló o el campament de sèrie.
- **Imatge que ix en compartir la web per WhatsApp o Facebook:** en la mateixa pantalla, triant «Portada» (és la imatge destacada de la pàgina d'inici). Cada pàgina interior ensenya la seua capçalera, retallada a 1200 × 630.
- **Personatges i globus:** Jaume I, l'infant Alfons, Bertomeu i Petra són imatges normals amb el fons transparent. El text de cada globus és la casella «Text del globus» de la mateixa pantalla: si es deixa buida, el globus no ix, i si un personatge no en té, escriviu-hi i li n'ix un. Els de la cerca sense resultats i del formulari enviat són en «Cerca sense resultats» i «Formulari enviat».
- **Text de la pàgina no trobada (404):** en la mateixa pantalla, «Pàgina no trobada (404)».
- **Menú:** Aparença → Editor → Navegació.
- **Textos compartits** (introducció de l'elenc, Comissió Consultiva, assaig de la cartelleria, peu): Aparença → Editor → Patrons.
- **Vídeos:** apegueu l'enllaç de YouTube o Vimeo en una línia. No es connecta amb YouTube o Vimeo fins que la persona prem «Reprodueix».

## Seguretat

El plugin tanca el que es pot tancar des d'ací (`inc/seguretat.php`):

- L'editor de fitxers del panell està apagat i `xmlrpc.php` contesta que no. **Si publiqueu des de l'aplicació mòbil de WordPress i deixa de connectar, és per açò:** vegeu el paràgraf del final.
- No s'ensenyen els noms d'usuari (API, arxius d'autoria, RSS i sitemap) ni la versió de WordPress.
- Després de 6 intents fallits, l'entrada queda tancada 15 minuts per a eixe nom des d'eixa connexió.
- Els formularis porten signatura, un parany per a robots i un límit d'enviaments. No es guarda cap missatge en la web.
- En posar la web en marxa, els comentaris i les notificacions entre webs queden tancats per a les entrades noves.
- Capçaleres de seguretat: la web no es pot ficar dins d'una altra i el navegador no endevina tipus de fitxer.

**El Tractat → Seguretat** fa el repàs del servidor i diu què falta. El que cap plugin pot fer per vosaltres:

1. **Esborreu** (no només desactiveu) els plugins i temes antics quan la web nova estiga en marxa. Un plugin desactivat continua sent un fitxer al servidor.
2. Manteniu WordPress i els plugins actualitzats.
3. Contrasenyes llargues i diferents, verificació en dos passos per a qui administra, i un usuari per persona.
4. Còpies de seguretat automàtiques, guardades fora del servidor.

Per a apagar esta part, afegiu `define( 'TRACTAT_SENSE_SEGURETAT', true );` en `wp-config.php`.

## Per a qui toque el codi

- Sense compilació, jQuery ni dependències. CSS i JS són els fitxers que hi ha.
- `assets/css/base.css` va en totes les pàgines. Cada component té el seu fitxer i només es carrega si apareix (`inc/recursos.php`).
- Els estils van dins de la pàgina (`styles_inline_size_limit` en `inc/recursos.php`): cap fitxer CSS bloqueja la vista.
- Els títols usen un retall de Texturina amb els pesos del 500 al 700. Un pes fora d'eixe interval no es veurà bé.
- L'or `#bd8d51` és per a filets i fons foscos. Com a text sobre pergamí no arriba al contrast AA; useu `or-tinta`.
- La portada és una pàgina de còmic: coberta il·lustrada, sis vinyetes (`.vinyetes`), dos cartells en gran (`.diptic`) i cartel·les amb la lletra `comic`. Els carrers en diagonal es fan amb `clip-path` en `portada.css`.
- Les il·lustracions són en `mu-plugins/tractat-core/migracio/art/` i l'assistent les passa a la Galeria una sola vegada. El teló i el campament del peu són en `assets/img/` del tema. `logo-tractat` és l'emblema de l'Associació i `icona-tractat` la icona de la pestanya, en PNG. `cap-*` són capçaleres, `comic-*` vinyetes, `pj-*` personatges sense fons, `banda-senyera` el moment de la senyera de la portada, `banda-folls` la Festa dels Folls, `compartir-tractat` la imatge per a les xarxes i `mapa-frontera` el pergamí amb la línia del Tractat. La línia i la costa ixen dels termes municipals de l'Institut Geogràfic Nacional (CC BY 4.0, a través del paquet `es-atlas`) i és orientativa: si es canvia el dibuix, cal conservar l'atribució del peu. Cada dibuix té un sol lloc en la web.
- Els personatges es posen amb `tb_ninot()` i s'estilen en `ninot.css`. En mòbil, la capçalera es retalla pel punt que diu la metadada `_tractat_focus` de la imatge (un percentatge de l'amplària; per defecte, el centre). El mateix punt serveix per a la còpia JPG de 1200 × 630 que es fa de cada imatge WebP gran i que és la que ix en compartir (`inc/imatges.php`).
- **La lletra dels títols no va en este repositori.** `tractat-campmirra.woff2` (la que ja usava la web, «Crusades», © Fontsmith) té drets reservats i està en `.gitignore`. Si el fitxer és en `assets/fonts/`, el tema l'usa; si no, els títols ixen en Texturina. No s'ha pogut confirmar cap llicència lliure: comproveu que l'Associació en té permís d'ús.
- Les funcions porten el prefix `tractat_`. El text va escapat i és traduïble.
- Res no depén d'ID numèrics: tot es resol per *slug* o nom de fitxer.
- Este repositori és públic: no hi pugeu l'exportació XML ni dades bancàries o personals.

## Llicències

Codi: GPL-2.0-or-later. Fonts (Texturina, Alegreya, Tangerine i Caveat Brush): SIL Open Font License, amb la llicència en `assets/fonts/`. Les il·lustracions de la coberta, les vinyetes, els personatges, les capçaleres i el campament del peu les ha generades l'Associació amb Magnific. En les imatges de Xàtiva, Almisrà i el campament s'han repintat les senyeres perquè tinguen quatre barres.
