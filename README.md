# Refonte Prime Vision Solutions

Nouveau site de Prime Vision Solutions en **PHP 8.5 natif**, sans framework, avec un noyau modulaire dans `src/Core/`.

## Prérequis locaux

- PHP 8.5 (`C:\laragon\bin\php\php-8.5.12-nts-Win32-vs17-x64\php.exe`) avec les extensions : `curl`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `sodium`, `zip`.
- Composer lancé avec PHP 8.5 :
  ```powershell
  C:\laragon\bin\php\php-8.5.12-nts-Win32-vs17-x64\php.exe C:\laragon\bin\composer\composer.phar install
  ```
- MySQL 8 ou MariaDB 10.6+ (local : MySQL 8.4.3, base `refonte_primevision` en `utf8mb4_unicode_ci`).

## Installation locale

1. Copier `.env` vers `.env.local` et renseigner les clés et accès locaux (jamais versionné dans Git).
2. Installer les dépendances avec la commande Composer ci-dessus.
3. Pointer le serveur web local sur le dossier `public/`.
4. Exécuter les migrations une fois la phase de contrôle ouverte :
   ```powershell
   C:\laragon\bin\php\php-8.5.12-nts-Win32-vs17-x64\php.exe bin/console migrate
   ```

## Commandes console

```powershell
C:\laragon\bin\php\php-8.5.12-nts-Win32-vs17-x64\php.exe bin/console list
C:\laragon\bin\php\php-8.5.12-nts-Win32-vs17-x64\php.exe bin/console migrate
```

## Documentation

- [Règles de travail](AGENTS.md)
- [Analyse technique](docs/01-ANALYSE-TECHNIQUE.md)
- [Architecture](docs/02-ARCHITECTURE.md)
- [Contenus modifiables](docs/03-CONTENUS-MODIFIABLES.md)
- [Maquettes vers code](docs/04-MAQUETTES-VERS-CODE.md)
- [Règles métier](docs/05-REGLES-METIER.md)
- [Plan de développement](docs/06-PLAN.md)
- [Correspondance des classes](docs/CORRESPONDANCE-CLASSES.md)
- [Questions ouvertes](docs/QUESTIONS.md)
- [Suivi](docs/SUIVI.md)
