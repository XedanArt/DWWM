# Services & logique applicative

## MailService (`src/Service/MailService.php`)

Point d'entrée unique pour les e-mails transactionnels — **refactorisé (Batch final)** :
les envois passent par le bus **Symfony Messenger** (message `SendMail`), plus d'appel direct
à `MailerInterface` :

- `sendAccountConfirmation($to, $username, $activationLink)` — template
  `emails/account_confirmation.html.twig` (+ lien d'activation depuis le Batch final).
- `sendPasswordReset($to, $resetLink)` — template `emails/password_reset.html.twig`.
- Transport : `sync://` en dev (envoi immédiat, comportement historique préservé),
  `doctrine://` en prod → vraie file d'attente (voir `config/packages/messenger.yaml`).

⚠️ Limites restantes :
- Les exceptions d'envoi sont **journalisées en `error` mais pas propagées** : choix assumé
  (une panne de messagerie ne doit jamais bloquer une inscription), mais la file doctrine ne
  retentera pas un envoi jamais dispatché — surveiller les logs en prod.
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
- ✅ ~~Le `Makefile` cible `seed: promote demote` cassée~~ **corrigé (Refactor B)** : la
  dépendance est remplacée par `seed: promote` ; cible `seed-admin` ajoutée (Refactor I).
- ✅ ~~`app:seed-user` exigeait email/pseudo/mot de passe/rôles en arguments~~ **amélioré
  (Refactor I)** : tous les arguments sont optionnels, défauts = compte bateau de dev,
  idempotence, `--reset-password`/`--force`, refus des identifiants par défaut en prod.
  ⚠️ Le mot de passe fourni en argument reste visible dans `ps`/history du shell : en prod,
  préférer une variable d'environnement ou une invite interactive.

## DataFixtures

- `TagFixtures`, `ForumSectionFixtures`, `ChangelogFixtures`, `AppFixtures` — utilisées en dev ;
  vérifier qu'elles ne pisent pas la prod (ne les brancher que sur `dev`/`test`).