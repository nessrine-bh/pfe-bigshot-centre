# Big Shot Learning Center

Application web développée avec **Symfony 6/7**, **Bootstrap 5** et **MySQL**.

---

## Prérequis

- PHP 8.1+
- Composer
- MySQL (via WAMP, XAMPP, Laragon...)
- Un navigateur web

---

## Installation

### 1. Installer les dépendances PHP

```bash
composer install
```

### 2. Créer l'utilisateur MySQL

Ouvrez **phpMyAdmin** ou une console MySQL et exécutez :

```sql
CREATE USER 'bigshot_user'@'localhost' IDENTIFIED BY 'votre_mot_de_passe';
CREATE DATABASE bigshot;
GRANT ALL PRIVILEGES ON bigshot.* TO 'bigshot_user'@'localhost';
FLUSH PRIVILEGES;
```

> Remplacez `votre_mot_de_passe` par le mot de passe de votre choix.

### 3. Configurer la base de données

Ouvrez le fichier `.env` à la racine du projet et modifiez la ligne `DATABASE_URL` avec le mot de passe choisi à l'étape 2 :

```
DATABASE_URL="mysql://bigshot_user:votre_mot_de_passe@127.0.0.1:3306/bigshot"
```

### 4. Créer les tables

```bash
php bin/console doctrine:migrations:migrate
```

### 5. Créer le compte administrateur

```bash
php bin/console app:creer-admin
```

Saisissez l'email et le mot de passe de votre choix.

### 6. Lancer le serveur

```bash
php bin/console server:run
```

Ou accédez directement via WAMP/XAMPP à `http://localhost/bigshot/public`.

---

## Accès

| Rôle | URL | Identifiants |
|------|-----|--------------|
| Admin | `/connexion` | ceux créés à l'étape 5 |
| Utilisateur | `/inscription` | créer un compte |

---

## Première connexion admin

À la première connexion, vous serez redirigé vers un formulaire pour compléter votre profil (civilité, nom, prénom...). Une fois complété, vous accédez au tableau de bord.

---

## Structure du projet

```
src/
├── Command/            # Commandes console
├── Controller/
│   ├── Admin/          # Dashboard administrateur
│   └── ...             # Pages publiques
├── Entity/             # Entités Doctrine
├── Form/               # Formulaires Symfony
├── Repository/         # Dépôts pour les entités et la base de données
└── Security/           # Classes utilitaires pour les vérifications et la sécurité

templates/
├── _application-base/  # Templates de base et header et footer
├── admin/              # Templates du dashboard administrateur, profile admin, et template de base
├── home/               # Templates de la page index (principale)
├── pages/              # Templates de toutes les autres pages 
    └── a-propos        # Template de la page a-propos
    └── connexion       # Template de la page connexion utilisateurs
    └── contact         # Template de la page contactez nous
    └── formations      # Template de la page formations / catalogue
    └── inscription     # Template de la page inscription 
    └── legal           # Template de la page données légales (mentions légales, cgv, confidentialité)
    └── profil          # Template de la page profil utilisateur

public/
└── assets/             # Dossier pour les images
└── lib/                # Dossier pour les bibliothèques (bootstrap 5) et les polices (fonts)
└── js/                 # Dossier pour les fichiers JS
    ├── commun/         # Fichiers Javascript partagés (main)
    ├── pages/          # Fichiers Javascript partagés des pages (connexion, contact, formations, inscription)
└── css/
    ├── admin/          # Styles des pages de l'administrateur
    ├── commun/         # Styles partagés (header, footer, main)
    └── pages/          # Styles par page
└── uploads/
    └── photos/         # Dossier pour stocker les images téléchargées par les utilisateurs (images de profil, catalogue etc ...)

```