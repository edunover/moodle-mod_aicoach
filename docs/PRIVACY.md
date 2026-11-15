# Données et confidentialité

Le socle ne collecte aucune réponse apprenante et son interface ne déclenche aucun appel IA. La table `aicoach` contient uniquement des paramètres de l'activité. Le fournisseur `null_provider` reflète ce périmètre actuel.

**Avant d'activer un endpoint de dialogue, remplacer ce fournisseur par une implémentation complète de la Privacy API**, décrire le lien avec `core_ai` et les données transmises, implémenter les exports/suppressions et tester les accès. Le test de consentement de l'adaptateur n'est pas une politique complète de traitement des données.

Le paramètre de conservation concerne seulement les futurs enregistrements du module :

- `none` : ni texte du dialogue ni bilan persistant dans le module ; métadonnées minimales de tentative conservées pour les limites.
- `summary` : bilan persistant, sans dialogue intégral dans le module.
- `full` : bilan et dialogue conservés dans le module, avec durée et droits à définir.

Le cœur Moodle enregistre des prompts et du contenu généré pour `generate_text`. Le fournisseur peut conserver d'autres traces selon sa configuration. Ne jamais libeller cette option « aucune donnée conservée » ou supprimer arbitrairement les journaux partagés du cœur.

Ne pas envoyer noms, courriels, autres réponses d'étudiants ou secrets dans les prompts. Les sources devront être filtrées selon les droits réels de l'apprenant à chaque requête. Les données d'un autre groupe ne devront pas être réutilisées dans un dialogue ou un rapport.
