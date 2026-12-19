# Architecture

## Vue macro

```
+-----------------------------------------------------------+
|                     Navigateur                             |
+------------------------------|---------------------------+
                               | HTTP :8080 / :443
+------------------------------v---------------------------+
|                     nginx (Docker)                         |
|            docker/nginx/default.conf                         |
+------------------------------|---------------------------+
                               | fastcgi
+------------------------------v---------------------------+
|                  PHP-FPM (Docker)                           |
|   docker/php (build custom)                                  |
|   Symfony 7.3 — app montee en volume /var/www/html             |
|                                                                |
|   Routes --> Controllers --> Services --> Repositories --> ORM  |
|        \----------> Form Types --------/           |          |
|                    Security (firewall main)         |          |
+------------------------------|---------------------------+
                               | PDO
+------------------------------v---------------------------+
|                MySQL 8.0.42 (Docker, :3307->3306)            |
+-----------------------------------------------------------+
```

## Organisation du code (`morningsoul/src/`)

| Dossier          | Rôle                                                                  | Fichiers |
|------------------|---------------------------------------------------------------------------|----------|
| `Controller/`    | 19 contrôleurs (auth, forum, topics, posts, tags, devblog, changelog, dashboard, admin, profil…) | 19 |
| `Entity/`        | 10 entités Doctrine : User, Topic, Post, Tag, ForumSection, Devblog, Changelog, Announcement, Contact, Presentation | 10 |
| `Repository/`    | 1 repositories par entité (`ServiceEntityRepository`, DQL custom)         | 10 |
| `Form/`          | Form types (login, registration, topic, post, devblog, changelog, announcement, contact, profil…) | 17 |
| `Security/`      | `LoginAuthenticator` (Passport API : UserBadge, PasswordCredentials, CsrfTokenBadge) | 1 |
| `Service/`       | `MailService` + 3 audit loggers (`UserAuditLogger`, `SecurityAuditLogger`, `AdminAuditLogger`) | 4 |
| `EventListener/` | `SecurityLoggerListener` (login réussi/échec/logout -> Monolog)          | 1 |
| `Command/`       | 6 seeds + promote/demote super admin                                      | 8 |
| `DataFixtures/`  | Fixtures Doctrine (tags, sections, changelog)                             | 4 |
| `Twig/`          | Extension + runtime custom (`AppExtension`)                                | 2 |

## Flux principal (forum)

```
Requête /forum
  -> ForumController (liste sections) / TopicController (topics d'une section)
  -> TopicRepository::findBySection() / findWithPosts()
  -> templates/forum/*.twig (KnpPaginator pour la liste)
  -> POST post : PostType (form) -> validation -> PostController -> flush
```

## Flux d'authentification

```
POST /auth/login
  -> firewall main (access_control public)
  -> LoginAuthenticator::supports() (route app_login + POST)
  -> UserBadge(email) + PasswordCredentials + CsrfTokenBadge
  -> onAuthenticationSuccess() : maj lastLogin, redirection selon rôle
  -> SecurityLoggerListener loggue l'événement
```

## Points d'attention architecturaux

- **Logique métier dans les contrôleurs** : throttling reset password, génération de tokens,
  regex de mot de passe codées en dur dans `AuthController` — à extraires vers des services
  (voir `14_improvements.md`).
- **Pas de couche "application"** : entités riches à minima, repositories anémiques ; c'est
  acceptable pour ce volume, mais la logique d'audit est bien isolée (points positifs).
- **Double voie de suppression** sur Topic->Post : `cascade: ['remove']` ORM **et** FK
  `onDelete: CASCADE` SQL. Choisir une seule stratégie.