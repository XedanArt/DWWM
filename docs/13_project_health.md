# État du projet (analyse du 19/12/2026)

## Synthèse

**Projet fonctionnel, structure saine, mais en zone de risque sur 3 axes : versioning,
secrets, tests.** Le socle Symfony est moderne et bien découpé (entités validées, form
types, repositories, authenticator Passport, audit loggers, CI écrite). L'arborescence
montre un travail de formation DWWM abouti sur un vrai produit. Il est tout à fait
**améliorable** — la liste priorisée est dans `14_improvements.md`.

## Note par domaine

| Domaine | État | Commentaire |
|---------|------|-------------|
| Versioning | 🔴 critique | **Aucun dépôt git** (`.git` absent). Le `.gitignore` existe → un repo a sans doute existé ailleurs (changelog 30/09 : « récupération de la version prod OVH sur la branche dédiée »). Historique potentiellement perdu si le disque lâche. |
| Secrets | 🔴 critique | Clé SendGrid + APP_SECRET prod en clair dans `.env.dev`, `.env.docker`, `.env.prod` et `docker-compose.yaml`. |
| Sécurité applicative | 🟠 à renforcer | Tokens reset en clair, pas de CSRF sur reset/activate, `isBanned()` ne semble pas branché sur le login, throttling artisanal. |
| Architecture | 🟢 bon | Découpage controller/entity/repository/form clair ; logique métier parfois dans les contrôleurs (Auth, Dashboard). |
| Base de données | 🟡 correct | 2 migrations pour 10 entités (vérifier le diff) ; pas d'index custom ; bug suspecté `findFavoritesByUser` (`favoritedBy`). |
| Tests | 🔴 quasi nul | 1 test unitaire réel + 1 squelette ; CI prête mais inerte (pas de repo). |
| Front | 🟡 correct | Bootstrap local + Select2 CDN, CSS par page ; pas de bundler (acceptable) ; cache Twig à nettoyer. |
| Docs | 🟢 amélioré par ce dossier | README initial = « DWWM Formation » ; désormais `docs/` centralisé. |
| Detritus | 🟠 | composer.json/lock/vendor + .env en double à la racine ; `templates/var/cache` ; `arborescence.txt` non-UTF8 ; dossier `changelog & tests` → fusionné dans `docs/changelogs/`. |

## Ce qui est bien (à préserver)

- Authenticator custom conforme aux bonnes pratiques Symfony 7 (Passport, badges CSRF).
- Hiérarchie de rôles propre + audit loggers isolés et testés (AdminAuditLoggerTest).
- Messages de validation en français directement sur les entités (UniqueEntity, Length…).
- CI GitHub Actions complète (MySQL service, migrations, PHPUnit, lint) — il suffit de la
  recâbler à un dépôt.
- SEO maîtrisé (sitemap manuel, robots.txt, structured data).
- Changelog manuel daté → désormais centralisé dans `docs/changelogs/`.

## Risques si rien ne change

1. Perte totale du code (pas de backup versionné).
2. Clé SendGrid compromises → envois frauduleux, facturation, blacklist du domaine.
3. Régressions silencieuses à chaque évolution (aucun filet de tests).
4. dette de migrations : à force de modifier les entités sans `migrate`, le diff final devient
   douloureux.