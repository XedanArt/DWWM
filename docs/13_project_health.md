# État du projet (analyse du 19/12/2026 — mis à jour le 20/12/2026 après refactors A→H)

## Synthèse

**Projet fonctionnel, structure saine, mais en zone de risque sur 3 axes : versioning,
secrets, tests.** Le socle Symfony est moderne et bien découpé (entités validées, form
types, repositories, authenticator Passport, audit loggers, CI écrite). L'arborescence
montre un travail de formation DWWM abouti sur un vrai produit. Il est tout à fait
**améliorable** — la liste priorisée est dans `14_improvements.md`.

## Note par domaine

| Domaine | État | Commentaire |
|---------|------|-------------|
| Versioning | 🟢 résolu | ✅ Dépôt git local (19/12), push vers `origin/ms-overhaul`. |
| Secrets | 🟠 en attente user | ✅ retirés des fichiers versionnés + docker-compose ; ⚠️ **révoquer la clé SendGrid** (fuite dans l'ancien dépôt distant) et injecter `APP_SECRET` prod par vars d'env. |
| Sécurité applicative | 🟢 renforcé | ✅ tokens hashés, CSRF/formulaires auth, rate limiting, ban branché, en-têtes sécurité (`SecurityHeadersListener`), **CSP avec nonces** (`ContentSecurityPolicyListener`, Refactor H), cookies sécurisés (`framework.yaml`), HSTS en prod, `app:tokens:purge`. |
| Architecture | 🟢 bon | ✅ DashboardController scindé ; logique d'Auth extraite (TokenService, PasswordPolicy). |
| Base de données | 🟢 amélioré | ✅ index forum (`idx_topic_section_created`, `idx_post_created`), N+1 éliminés, `migrations:diff` vide, règle « entité ⇒ migration » formalisée. |
| Tests | 🟢 en croissance | ✅ **46 tests / 125 assertions verts** (auth, forum, activation, contact, forgot password, health, **matrice d'accès rôles** `AccessControlTest`, **seed admin** `SeedUserCommandTest`) ; CI recâblée. |
| Front | 🟡 correct | ✅ zéro CDN runtime (vendor local) ; pas de bundler (acceptable). |
| Docs | 🟢 centralisé | ✅ `docs/` 00→14 + `docs/changelogs/` (format HubStore). |
| Detritus | 🟢 nettoyé | ✅ doublons racine supprimés, 1111 fichiers de cache dé-indexés, `translations/` vide supprimé. |

## Ce qui est bien (à préserver)

- Authenticator custom conforme aux bonnes pratiques Symfony 7 (Passport, badges CSRF).
- Hiérarchie de rôles propre + audit loggers isolés et testés (AdminAuditLoggerTest).
- Messages de validation en français directement sur les entités (UniqueEntity, Length…).
- CI GitHub Actions complète (MySQL service, migrations, PHPUnit, lint) — il suffit de la
  recâbler à un dépôt.
- SEO maîtrisé (sitemap manuel, robots.txt, structured data).
- Changelog manuel daté → désormais centralisé dans `docs/changelogs/`.

## Risques résiduels

1. ~~Perte totale du code~~ → mitigé par le dépôt git + push GitHub (à pousser).
2. **Clé SendGrid compromise** → envois frauduleux, facturation, blacklist du domaine :
   **révocation côté SendGrid = action user restante n°1**.
3. ~~Régressions silencieuses~~ → 46 tests fonctionnels + règle « fail on deprecation ».
4. ~~Dette de migrations~~ → règle formalisée (diff vide vérifié à chaque entité).
5. dette Composer : 129 advisories (`composer audit` en CI, `continue-on-error`) — à creuser
   périodiquement.