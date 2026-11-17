# Correctifs de modules contrib

`modules/contrib/` n'est pas versionné : ces correctifs doivent être réappliqués
après chaque remplacement ou mise à jour du module concerné.

## dboptimize-1.2.1-drush13-logger.patch

- **Module** : dboptimize 1.2.1 (installé à la main, hors Composer).
- **Symptôme** : toutes les commandes Drush 13 échouent :
  `TypeError: Drush\Commands\DrushCommands::logger(): Return value must be of
  type ?Drush\Log\DrushLoggerManager, Drupal\Core\Logger\LoggerChannel returned`.
- **Cause** : `DbOptimizeDrushCommands` range le logger Drupal
  `logger.channel.dboptimize` dans `$this->logger`, propriété réservée par
  Drush 13 à son `DrushLoggerManager`.
- **Correctif** : le logger du module passe dans sa propre propriété
  `$dbOptimizeLogger`. Rien d'autre ne change.
- **Ne pas passer en 1.2.2** : cette version corrige la commande Drush mais
  casse le cron et les files d'attente du module (`$this->logger` utilisé sans
  être initialisé).

Application :

```bash
cd modules/contrib/dboptimize
patch -p1 < ../../../patches/dboptimize-1.2.1-drush13-logger.patch
cd ../../..
drush cr
```
