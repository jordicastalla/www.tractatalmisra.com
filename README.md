# El Tractat d'Almisrà: tema i plugin nous

Redisseny de [www.tractatalmisra.com](https://www.tractatalmisra.com) per a l'Associació Cultural del Tractat d'Almisrà.

| Peça | Carpeta | Què fa |
| --- | --- | --- |
| **Tema de blocs (FSE)** | `wp-content/themes/tractat-almisra` | L'aspecte: plantilles, colors, lletres i estils. Tot s'edita en Aparença → Editor. |
| **Plugin Tractat Core** | `wp-content/mu-plugins/tractat-core` | Les dades: elenc, cartells, redireccions 301, SEO, formularis, imatges WebP i assistent de migració. Continua funcionant encara que un dia canvieu de tema. |

Cal WordPress 6.7 o posterior i PHP 8.2 o posterior.

## Instal·lació

**Feu abans una còpia de seguretat completa (fitxers i base de dades).** Si l'allotjament té un entorn de proves (*staging*), proveu-ho primer allí.

1. **Plugin.** Pugeu el zip `tractat-core.zip` en Plugins → Afig → Puja un plugin, i activeu-lo. (Si teniu FTP, també podeu copiar el contingut de `wp-content/mu-plugins/`. No feu les dos coses.)
2. **Tema.** Pugeu `tractat-almisra.zip` en Aparença → Temes → Afig → Puja un tema. **No l'activeu encara.**
3. **Prepareu el contingut.** En Eines → Migració del Tractat, premeu «Prepara el contingut». Crea les pàgines noves en esborrany, i el web públic no canvia.
4. **Convertiu les imatges** a WebP des de la mateixa pantalla. Els originals es conserven.
5. **Ompliu** Ajustos → Dades del Tractat: NIF, domicili, compte bancari, horari i pròxima representació.
6. **Reviseu** les pàgines noves i la llista de pendents.
7. **Poseu en marxa el web nou.** Canvia el tema, publica les pàgines i activa les redireccions. Si alguna cosa no va bé, el botó «Torna al web antic» ho deixa tot com estava.
8. Envieu un missatge de prova des de `/contacte` i comproveu que arriba.
9. Buideu la memòria cau del servidor o del plugin de cau, si n'hi ha.

El pas 7 no esborra res. La mateixa pantalla llista els plugins i continguts antics que ja no fan falta, i els podeu esborrar a mà quan esteu segurs.

Amb WP-CLI: `wp tractat prepara`, `wp tractat imatges`, `wp tractat publica`, `wp tractat desfes` i `wp tractat estat`.

## Faena del dia a dia

- **Notícia nova:** Entrades → Afig. Poseu-hi imatge destacada i, si és un acte, el patró «Dades d'un acte».
- **Persona de l'elenc:** Qui ho fem → Afig una persona. El retrat és la imatge destacada. El personatge, els anys i l'estat es posen al costat. Si algú ja no hi participa, trieu «Històric» i no l'esborreu.
- **Cartell nou:** Cartells → Afig un cartell. El títol és l'any. Trieu-ne l'autoria i la imatge. L'arxiu, els filtres i el comptador s'actualitzen sols.
- **Telèfon, horari, compte, xarxes:** Ajustos → Dades del Tractat. Canvien alhora en la portada, el peu, el museu i les dades per a Google.
- **Menú:** Aparença → Editor → Navegació.
- **Textos compartits** (introducció de l'elenc, Comissió Consultiva, assaig de la cartelleria, peu): Aparença → Editor → Patrons.
- **Vídeos:** apegueu l'enllaç de YouTube o Vimeo en una línia. No es connecta amb YouTube o Vimeo fins que la persona prem «Reprodueix».

## Per a qui toque el codi

- Sense compilació, jQuery ni dependències. CSS i JS són els fitxers que hi ha.
- `assets/css/base.css` va en totes les pàgines. Cada component té el seu fitxer i només es carrega si apareix (`inc/recursos.php`).
- Els estils van dins de la pàgina (`styles_inline_size_limit` en `inc/recursos.php`): cap fitxer CSS bloqueja la vista.
- Els títols usen un retall de Texturina amb els pesos del 500 al 700. Un pes fora d'eixe interval no es veurà bé.
- L'or `#bd8d51` és per a filets i fons foscos. Com a text sobre pergamí no arriba al contrast AA; useu `or-tinta`.
- L'ornament és un i prou: la línia de frontera, doble filet amb el rombe de l'emblema.
- Les funcions porten el prefix `tractat_`. El text va escapat i és traduïble.
- Res no depén d'ID numèrics: tot es resol per *slug* o nom de fitxer.
- Este repositori és públic: no hi pugeu l'exportació XML ni dades bancàries o personals.

## Llicències

Codi: GPL-2.0-or-later. Fonts (Texturina, Source Sans 3 i Tangerine): SIL Open Font License, amb la llicència en `assets/fonts/`.
