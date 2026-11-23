# Rapport enseignant, CSV et nom du coach — 0.4.1-dev

1. Installer la mise à jour puis terminer **Administration du site → Notifications**.
2. Avec un enseignant du cours, ouvrir l’activité puis **Résultats** (navigation et bouton sur la page d’accueil).
3. Vérifier les dates, état, questions terminées, difficulté initiale, niveaux de langage utilisés et progression.
   Modifier ensuite les paramètres de l’activité : les tentatives anciennes ne doivent pas prendre ces nouvelles valeurs.
4. Ouvrir un bilan. Le mode Aucune donne uniquement les informations générales ; Bilan donne les résultats des questions ;
   Complète donne aussi les échanges. Les données expirées restent invisibles, même avant exécution du cron.
5. Exporter la liste puis une tentative. Ouvrir le CSV dans Excel ou LibreOffice : UTF-8, point-virgule, accents,
   guillemets et réponses sur plusieurs lignes doivent être conservés. Une ligne correspond à une question ; sans contenu,
   seule la ligne d’informations générales est fournie. La liste exporte toutes les pages accessibles.
6. Vérifier qu’un étudiant ou un enseignant d’un autre cours ne peut ouvrir ni le rapport ni son export par URL directe.
   Avec des groupes séparés imposés et sans le droit d’accès à tous les groupes, vérifier uniquement les groupes communs.
7. Renommer le coach dans les paramètres de l’activité. Vérifier l’en-tête, les auteurs des bulles, un nouvel envoi
   sans rechargement et la reprise. Vider le nom pour retrouver le nom traduit par défaut.
8. Sur une nouvelle tentative, changer le niveau de langage après une réponse puis poursuivre. Le rapport doit montrer
   les différents niveaux utilisés. Pour une tentative antérieure à cette version, l’historique inconnu reste signalé.

Le rapport ne nécessite pas de nouvel appel IA. Il ne réextrait pas les sources et reste consultable après leur suppression.
Le parcours apprenant garde ses contrôles de sources et de réglages. Les quatre profils de langage et les trois progressions
sont disponibles. Le détail et la dernière colonne du CSV indiquent la difficulté réellement utilisée pour chaque question.
La difficulté initiale affichée correspond au départ réel de la tentative : toujours facile en progression croissante.
Un ancien bilan sans niveau de question affiche « Non enregistré ». Les contenus non conservés ou expirés ne sont pas reconstruits.
[Voir les règles de progression et les scénarios de test](PROGRESSION.md).
