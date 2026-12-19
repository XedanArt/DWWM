# Services & logique applicative

## MailService (`src/Service/MailService.php`, ~58 lignes)

Wrapper fin autour de `MailerInterface` + rendu Twig :

- `sendAccountConfirmation($to, $username)` — template `emails/account_confirmation.html.twig`,
  expéditeur `contact@morningsoul.fr`.
- `sendPasswordReset($to, $resetLink)` — template `emails/password_reset.html.twig`.

⚠️ Limites :
- Erreurs **avalées** (try/catch + log) : l'utilisateur croit Sometimes que l'email est parti ;
  au minimum logger en `error` avec contexte, idéalement file d'attente (see roadmap).
- Chaînes FR codées en dur (sujets, expéditeur).
- D'autres templates d'emails existent (`admin_invitation`, `contact_user`) : vérifier qu'ils
  passent bien par le même point d'entrée ou factoriser.

## Audit loggers (`src/Service/Logging/`)

- `UserAuditLogger`, `SecurityAuditLogger`, `AdminAuditLogger` — bonne idée d'isoler l'audit.
- `AdminAuditLoggerTest` existe : bon point de départ pour la culture de tests.
- Suggéré : standardiser une interface commune `AuditLoggerInterface` et un format de log
  structuré (contexte JSON) pour pouvoir les agréger facilement.

## Twig (`src/Twig/`)

- `AppExtension` + `AppExtensionRuntime` : extension custom (probablement fonctions liees aux
  utilisateurs/images). Vérifier que les fonctions lourdes passent bien par le runtime
  (lazy) pour éviter de charger des services inutiles.

## Commands (`src/Command/`)

- 6 commandes de seed (`app:seed-tags`, `seed-forum-sections`, `seed-changelog`,
  `seed-devblog`, `seed-presentations`, `seed-user`) + `app:promote-super-admin` /
  `app:demote-super-admin`.
- ⚠️ Le `Makefile` cible `seed: promote demote` alors que ces deux cibles sont **commentées** :
  `make seed` échouera. Corriger le Makefile (voir `12_commands.md`).
- ⚠️ `app:seed-user` reçoit le mot de passe en argument CLI (visible dans `ps`/history) :
  préférer une variable d'environnement ou une invite interactive.

## DataFixtures

- `TagFixtures`, `ForumSectionFixtures`, `ChangelogFixtures`, `AppFixtures` — utilisées en dev ;
  vérifier qu'elles ne pisent pas la prod (ne les brancher que sur `dev`/`test`).