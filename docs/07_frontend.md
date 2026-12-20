# Frontend (templates & assets)

## Base

- `templates/base.html.twig` (~182 lignes) : `lang="fr"`, meta SEO, CSS locaux
  (`bootstrap.min.css`, fonts, navbar, footer, base) + **Select2 en CDN**, styles inline
  (flash overlay, bannière cookies, badges), blocs `title`, `seo`, `stylesheets`,
  `structured_data`, `body`. Inclut `_inc/header.html.twig` et `_inc/footer.html.twig`.
- Bannière cookies conditionnée à la route courante + page `/cookies/preferences`.

## Organisation

- Un dossier par domaine (`auth/`, `forum/`, `dashboard/`, `admin/`, `emails/`, `news/`, …)
  — structure claire, proche de la convention des contrôleurs.
- `templates/forum/topic.show.html.twig` : convention de nommage à usage unique vs le reste
  en `index.html.twig` — harmoniser si possible.
- `templates/pagination/custom_bootstrap_small.html.twig` : pagination KnpPaginator custom.
- ⚠️ `templates/var/cache/dev/` : cache Twig compilé stocké dans l'arborescence templates —
  à supprimer et ignorer (devrait vivre dans `var/cache/`).

## Assets

- CSS **par page** dans `public/css/` (auth, changelog, dashboard, forum, home, navbar,
  profile, section_detail…) + Bootstrap local. Pas de pipeline (pas d'AssetComponent /
  Webpack Encore) : simple et rapide, mais duplication de styles entre pages probable.
- Images uploadées : `public/uploads/` (avatars), `public/img/changelog`, `public/img/devblog`
  — montées en volumes Docker ; prévoir des limites de taille/type côté upload
  (vérifier `AvatarFormType` et les formulaires d'images).

## SEO

- `SitemapController` manuel (remplace le bundle obsolète), robots.txt,
  balises `structured_data` par template — bonne initiative (voir changelog 30/09/2025).

## Responsive

| Breakpoint | Convention |
|---|---|
| `max-width: 768px` | Seuil « mobile/tablette » utilisé dans tout le projet (ex. `topic_show.css`, `socials.css`) |

- **`/contact/socials`** : à ≤ 768px, `.social-cards` passe en colonne unique avec
  `align-items: center` → les cards Instagram/Discord/Twitter s'empilent verticalement
  et se centrent dans leur container (fix séance 9).

## Améliorations suggérées

1. Centraliser les variables/CSS communs (couleurs, badges) dans un `_variables` + un fichier
   `theme.css` pour réduire la duplication.
2. Retirer Select2 du CDN (SRI + disponibilité) ou l'auto-héberger.
3. Supprimer `templates/var/` et l'ajouter au `.gitignore`.
4. Auditer l'échappement Twig (autoescape global est actif par défaut — vérifier les
   `|raw` sur contenu markdown utilisateur : `twig/markdown-extra` peut rendu du HTML
   non sanitized ; utiliser un sanitizer type HTMLPurifier si du HTML utilisateur est accepté).