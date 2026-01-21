# Projet Intranet – Installation Locale

## Description

Ce projet est un **intranet Drupal**.  
Ce README explique comment l’installer et le configurer **en local pour le développement**.

---

## Prérequis

- **PHP >= 8.2** avec extensions : pdo, pdo_mysql, gd, curl, mbstring, xml, opcache ... 
- **Apache >= 2.4** 
- **MySQL / MariaDB**  
- **Composer >= 2.x**  
- **Git**  
- (Optionnel) VS Code pour debug PHP/Xdebug

---

## Installation Locale

### 1 Cloner le projet

```bash
git clone <repo-url>
cd <project>
```

### 2 Installer les dépendances
```bash
composer install
```

### 3 Créer settings.local.php à partir de default.settings.php

Le fichier sites/default/settings.php existe déjà, mais chaque dev doit avoir son fichier local pour surcharger la configuration.

```bash
cp sites/default/default.settings.php sites/default/settings.local.php
```

### 4 Debug (optionnel)
VS Code : configuration dans .vscode/launch.json pour debug PHP/Xdebug.

### 5 synchronisation
@Todo