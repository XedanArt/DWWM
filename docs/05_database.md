# Base de données

## Moteur

MySQL 8.0.42 (conteneur Docker `symfony_db`, hôte `db:3306`, exposition locale `3307`).
User/pass `symfony/symfony` — à durcir hors dev.

## Migrations

| Fichier | Date |
|---------|------|
| `migrations/Version20250925154840.php` | 25/09/2025 |
| `migrations/Version20250930223027.php` | 30/09/2025 |

⚠️ Seulement 2 migrations pour 10 entités : vérifier la cohérence schéma avec
`bin/console doctrine:migrations:diff` (un diff vide = schéma à jour ; sinon des changements
d'entités n'ont jamais été migrés). La CI execute `migrations:status` + `migrate`, c'est un bon garde-fou.

## Entités (10)

| Entité | Rôle | Points notables |
|--------|------|-----------------|
| `User` | Comptes, rôles JSON, avatar, bio, ban, tokens | Validations `UniqueEntity` email/username ; `getRoles()` injecte ROLE_USER ; `getDisplayUsername()` |
| `Topic` | Discussions du forum | `unique: true` sur title (redondant avec UniqueEntity ?) ; `cascade persist/remove` posts ; favoris ManyToMany |
| `Post` | Messages du forum | FK user/topic, cascade remove SQL + ORM |
| `Tag` | Étiquettes de topics | seed + fixtures dédiés |
| `ForumSection` | Sections du forum | seed + fixtures |
| `Devblog`, `Changelog` | Actualités / versions | slugs (cocur/slugify), images |
| `Announcement` | Annonces admin | |
| `Contact` | Messages de contact | |
| `Presentation` | Présentations membres | seed |

## Repositories

`ServiceEntityRepository` par entité. `TopicRepository` expose :
`findLatest(limit)`, `findBySection(id)`, `findWithPosts(id)` (eager posts+users),
`findByTag(Tag)`, `findFavoritesByUser(User)`.

⚠️ **Bug potentiel** : `findFavoritesByUser()` fait un `innerJoin t.favoritedBy` alors que
l'entité `User` porte la propriété `$favoriteTopics` (ManyToMany vers Topic). Vérifier le nom
de la propriété inverse côté `Topic` (`favoritedBy` doit exister comme ManyToMany inverse, sinon
la requête casse à l'exécution). À tester avec un utilisateur connecté ayant des favoris.

## Indexation

Aucun `#[ORM\Index]` déclaré sur les colonnes de requêtage fréquent
(`Topic.createdAt`, `lastActivity`, `viewCount`, `section_id`, `isPinned`, `Post.created_at`,
FK user/topic). MySQL crée auto des index sur les FK et colonnes `unique`, mais pas sur
`createdAt`/`lastActivity` triés dans les listes : ajouter des index composés
(ex. `(section_id, created_at)`) dès que le volume grandira.

## Documents BDD

Un dossier `mcd.mld.mpd/` est référencé dans l'ancien `arborescence.txt` (MCD PNG, MLD PDF) —
introuvable à la racine actuelle ; à recomposer si besoin (generator : schema doc via
`doctrine:migrations` ou outil type SchemaCrawler).