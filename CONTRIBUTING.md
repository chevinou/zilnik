# 🤝 Contribuer à Zilnik

Merci de l'intérêt que vous portez au projet ! Ce guide explique comment contribuer efficacement.

---

## 📋 Avant de commencer

- Vérifiez que votre idée ou bug n'est pas déjà signalé dans les [Issues](../../issues)
- Pour les nouvelles fonctionnalités importantes, ouvrez d'abord une issue pour en discuter avant de coder
- Le projet est sous licence **AGPL-3.0** : toute contribution soumise sera régie par cette licence

---

## 🐛 Signaler un bug

Ouvrez une issue en utilisant le modèle **Bug report** et incluez :

1. **Description claire** du problème
2. **Étapes pour reproduire** (le plus précis possible)
3. **Comportement attendu** vs **comportement observé**
4. **Environnement** : version PHP, MariaDB/MySQL, méthode d'auth, Docker ou serveur nu
5. **Logs pertinents** (pensez à masquer toute donnée sensible)

---

## 💡 Proposer une fonctionnalité

Ouvrez une issue en utilisant le modèle **Feature request** et décrivez :

- Le besoin ou le problème que la fonctionnalité résoudrait
- La solution envisagée
- Les éventuelles alternatives considérées

---

## 🔧 Soumettre une Pull Request

### 1. Forker et cloner

```bash
git clone https://github.com/votre-pseudo/zilnik.git
cd zilnik
git remote add upstream https://github.com/org-originale/zilnik.git
```

### 2. Créer une branche

Utilisez un nom descriptif, en anglais, préfixé par le type :

```bash
git checkout -b fix/login-ldap-bind-error
git checkout -b feat/export-pdf
git checkout -b docs/improve-install-guide
```

| Préfixe | Usage |
|---------|-------|
| `feat/` | Nouvelle fonctionnalité |
| `fix/`  | Correction de bug |
| `docs/` | Documentation uniquement |
| `refactor/` | Refactorisation sans changement de comportement |
| `chore/` | Maintenance, dépendances, CI |

### 3. Coder

Respectez les conventions du projet (voir ci-dessous) et testez votre modification dans les trois modes d'auth si elle touche à l'authentification.

### 4. Committer

Rédigez des messages de commit clairs, en français ou en anglais :

```bash
# ✅ Bon
git commit -m "fix: corrige le bind LDAP lorsque LDAP_BIND_DN est vide"
git commit -m "feat: ajout de l'export PDF des mouvements"

# ❌ À éviter
git commit -m "fix bug"
git commit -m "wip"
```

### 5. Pousser et ouvrir la PR

```bash
git push origin feat/ma-fonctionnalite
```

Puis ouvrez une Pull Request vers la branche `main` en remplissant le modèle fourni.

---

## 🎨 Conventions de code

### PHP

- PHP **8.0+** minimum, typages stricts encouragés
- Indentation : **4 espaces** (pas de tabulations)
- Nommage : `snake_case` pour les variables et fonctions, `UPPER_CASE` pour les constantes
- Toutes les sorties HTML doivent être échappées avec `htmlspecialchars()`
- Toutes les requêtes SQL doivent utiliser des **requêtes préparées PDO** — aucun interpolation de variable dans le SQL
- Pas de `die()` brut dans les pages utilisateur ; préférez une redirection vers une page d'erreur

### SQL

- Noms de tables et colonnes en `snake_case`, en minuscules
- Toujours préciser le jeu de caractères : `utf8mb4 / utf8mb4_unicode_ci`
- Les migrations doivent être idempotentes (`CREATE TABLE IF NOT EXISTS`, `ALTER TABLE ... ADD COLUMN IF NOT EXISTS`)

### CSS / JS

- Le CSS est embarqué dans `includes/layout_start.php` via les variables CSS (`:root` / `[data-theme="dark"]`)
- Pas de framework JS externe — vanilla JS uniquement
- Pas de `console.log` laissé en production

---

## 🗂️ Organisation des branches

| Branche | Rôle |
|---------|------|
| `main`  | Code stable, toujours déployable |
| `develop` | Intégration des fonctionnalités en cours (si elle existe) |
| `feat/*` | Nouvelles fonctionnalités |
| `fix/*`  | Corrections de bugs |

Les PR sont mergées dans `main` après revue. Pas de force-push sur `main`.

---

## 🔒 Signaler une vulnérabilité de sécurité

**Ne pas ouvrir d'issue publique pour une faille de sécurité.**

Envoyez un e-mail à l'adresse de contact indiquée dans le profil GitHub du mainteneur, avec :

- Description de la vulnérabilité
- Étapes de reproduction
- Impact potentiel estimé

Un accusé de réception sera envoyé sous 72 h.

---

## ❓ Questions

Pour toute question générale sur l'usage ou le déploiement, utilisez l'onglet [Discussions](../../discussions) plutôt que les Issues.

---

Merci pour votre contribution ! 🙌
