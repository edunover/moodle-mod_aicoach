# AI Coach pour Moodle · Première bêta

AI Coach aide l’étudiant à vérifier sa compréhension des ressources choisies par l’enseignant. Le coach pose une question à la fois. Si la réponse est incomplète, il s’appuie sur ce que l’étudiant vient de dire pour lui demander une précision, l’inviter à justifier son choix ou lui donner un indice. Une réponse brève qui satisfait la question suffit pour passer à la suivante. Le bilan permet de reprendre les notions qui ont demandé de l’aide.

[Télécharger le plugin 0.4.13-beta.1 (ZIP)](https://github.com/edunover/moodle-mod_aicoach/releases/download/v0.4.13-beta.1/mod_aicoach-0.4.13-beta.1.zip) · [Documentation de la première bêta (PDF)](https://github.com/edunover/moodle-mod_aicoach/releases/download/v0.4.13-beta.1/AI_Coach_Premiere_beta_FR.pdf)

Avec un accès au dépôt privé, utilisez les liens ci-dessus. Si vous participez sans accès à GitHub, le ZIP et les deux PDF vous sont remis par e-mail.

**Pour un premier essai**, le guide propose une activité à deux questions, un exemple de dialogue socratique et la procédure de retour. [Tester AI Coach dans Moodle](GUIDE_TESTEUR_BETA.md)

## Installer la bêta

Les essais se déroulent sur votre propre instance Moodle de test ou sur celle de votre établissement. Installez le ZIP de la version `0.4.13-beta.1`. La campagne couvre Moodle 4.5 à 5.3. L’interface du plugin est disponible en français, néerlandais et anglais.

1. Avec un compte administrateur, ouvrez **Administration du site → Plugins → Installer des plugins**, déposez le ZIP, puis terminez la mise à niveau. Pour mettre à jour une installation d’essai antérieure, relevez d’abord sa version dans la vue d’ensemble des plugins et vérifiez la version installée après la mise à niveau.
2. Dans le sous-système IA de Moodle, activez un fournisseur et son action de génération de texte. Vérifiez que le modèle configuré est accessible et, si le fournisseur est payant, que le compte dispose de crédit.
3. Prévoyez un cours, un compte enseignant et un compte étudiant. Utilisez des contenus que vous pouvez transmettre au fournisseur et des réponses fictives. Acceptez la politique IA de Moodle lorsqu’elle vous est présentée.

## Préparer l’activité et les sources

Ajoutez **Coach IA** au cours. Dans les paramètres, choisissez le nombre de questions et de tentatives, la difficulté, la progression et le nombre maximal de relances par question (de 0 à 10, 3 par défaut). Le **profil de langage** règle la formulation indépendamment de la difficulté. Les quatre choix sont **Très accessible** (inspiré du FALC), **Enfant**, **Adulte** et **Académique**.

Ouvrez **Préparer les sources et prévisualiser une question**. Vous pouvez combiner plusieurs types de sources. Indiquez ce que l’étudiant doit savoir faire, enregistrez la sélection et relisez le texte extrait. Générez ensuite une question de prévisualisation. Vérifiez que son sujet est explicite et que le passage cité permet d’y répondre.

| Source Moodle | Contenu utilisable dans la première bêta |
|---|---|
| Page, Livre, Zone texte et média | Texte de la Page, du Livre ou de la zone. Une transcription écrite sous une vidéo est déjà utilisable. |
| Fichier, Dossier | PDF avec texte, DOCX et PPTX comme fichier principal local. Dans un Dossier, choisissez les PDF individuellement. Pour un PDF scanné, ajoutez une couche de texte par OCR avant le dépôt. |
| Glossaire, Leçon, Wiki | Entrées approuvées du Glossaire, pages de contenu de la Leçon et pages du Wiki accessibles au lecteur. |
| Base de données, Forum | Champs Texte ou Zone de texte des fiches et messages de Forum accessibles. Les réponses privées et les pièces jointes du Forum sont exclues. |
| URL | Page publique ou lien direct vers un PDF, un DOCX ou un PPTX. Le lecteur s’arrête à la ressource ciblée. |
| H5P | Texte pédagogique des unités prises en charge dans *Course Presentation*, *Interactive Book*, *Page/Column* et *Accordion*. |
| IMS Content, SCORM 1.2 | Unités locales prises en charge du paquetage. Les pistes WebVTT ou SRT explicitement associées à un lecteur du paquetage fournissent des extraits horodatés. La prise en charge des pistes de médias autonomes reste à développer. |

Dans une activité repliée, la case entre la flèche et le titre indique la sélection. Un tiret signale une sélection partielle. Cliquez sur la case pour sélectionner ou désélectionner tous les éléments du groupe, ou sur la flèche pour choisir les éléments un par un. Une activité **disponible mais non affichée sur la page de cours** peut servir de source si l’étudiant a le droit de la consulter. Le coach revérifie ses droits à la lecture.

## Conduire le dialogue et lire les résultats

Avec le compte étudiant, cliquez sur **Ouvrir le coach**, puis **Commencer une tentative**. Le mode **Constante** garde la difficulté choisie. Le mode **Du facile au difficile** augmente la difficulté au fil de la série. Le mode **Adaptative** tient compte des réponses précédentes. Si l’étudiant demande simplement de préciser la situation décrite dans la question, cette clarification ne consomme aucune relance.

Avec le compte enseignant, ouvrez **Résultats** pour consulter les tentatives autorisées ou les exporter en CSV. Le bilan distingue les questions réussies seul, réussies avec aide, à revoir ou non évaluées. Pour relire les échanges, activez la conservation complète **avant** l’essai. Le mode de conservation choisi dans l’activité s’applique à son historique. Le sous-système IA de Moodle et le fournisseur gèrent leurs propres journaux.

Si vous activez l’achèvement automatique, **Avoir terminé au moins une tentative** demande à l’étudiant d’aller au bout de la série. Les réponses peuvent comporter des erreurs.

## Restaurer un cours ou résoudre un problème

- **Sauvegarde et restauration.** Incluez le coach et ses activités sources dans la sauvegarde du cours. Après restauration, ouvrez la préparation, vérifiez les associations et enregistrez la sélection si Moodle signale une source manquante. Les tentatives et dialogues des étudiants sont exclus de la sauvegarde du coach.
- **Source grisée ou passage manquant.** Lisez l’étiquette, contrôlez le format et les droits avec le compte étudiant, puis vérifiez l’extrait dans la prévisualisation. Pour un PDF, essayez de sélectionner du texte sur la page concernée.
- **Question impossible à générer.** Si la prévisualisation du texte est vide, revoyez la sélection. Si le texte est lisible, relevez le message exact et faites vérifier l’action de génération de texte, le modèle et le crédit éventuel du fournisseur.
- **Fin de l’évaluation.** L’activité indique sa version et passe en lecture seule. La sélection et les tentatives sont figées. **Résultats** donne à l’étudiant accès à ses propres résultats et à l’enseignant aux rapports autorisés. Si EDUNOVER rouvre la période de test, quittez l’activité et ouvrez-la à nouveau depuis le cours.

## Transmettre un retour

Signalez un problème par ticket ou par formulaire. Indiquez la version exacte affichée par Moodle, votre rôle et les étapes qui permettent de reproduire le problème. Un essai réussi est également utile. Privilégiez GitHub Issues si vous avez accès au dépôt privé. Le Google Form permet aussi de répondre sans accès au dépôt.

[Formulaire de retour dans GitHub Issues](https://github.com/edunover/moodle-mod_aicoach/issues/new?template=retour-beta.yml) · [Google Form](https://forms.gle/5oyMxKaX6t372zxh9)

EDUNOVER et chaque testeur conviennent par e-mail des modalités, des dates et du site Moodle utilisé.

Les notes techniques et les comptes rendus des versions de développement sont conservés dans le [dossier Archive](Archive/).
