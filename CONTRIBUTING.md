# Contribuer

Lire README, architecture et plan de tests avant de modifier le code. Une branche par changement, puis une pull request avec problème, comportement obtenu et vérifications réellement exécutées.

Respecter les conventions Moodle. Placer toute chaîne d'interface dans les fichiers de langue. Garder les règles pédagogiques séparées de l'API et de la persistance.

Aucun appel IA réel en CI. Utiliser les mocks ; ne pas stocker de clés, prompts d'utilisateurs réels, sauvegardes Moodle ou données clientes. Les futurs tests avec un fournisseur réel devront être explicites et plafonnés.

Toute modification du schéma nécessite un numéro de version supérieur et un script `db/upgrade.php` après la première version installée/distribuée. Le premier schéma est encore un socle de développement.
