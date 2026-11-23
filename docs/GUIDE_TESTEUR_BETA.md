# Tester AI Coach dans Moodle

AI Coach est une activité d’évaluation formative qui utilise le **dialogue socratique**. Le coach pose une question tirée des ressources du cours. Il s’appuie sur la réponse de l’étudiant pour l’inviter, si nécessaire, à préciser ou à justifier son raisonnement. Le bilan distingue les notions comprises avec ou sans aide et celles à retravailler.

[Télécharger le plugin 0.4.13-beta.1 (ZIP)](https://github.com/edunover/moodle-mod_aicoach/releases/download/v0.4.13-beta.1/mod_aicoach-0.4.13-beta.1.zip) · [Guide testeur (PDF)](https://github.com/edunover/moodle-mod_aicoach/releases/download/v0.4.13-beta.1/Tester_AI_Coach_dans_Moodle_FR.pdf)

Avec un accès au dépôt privé, utilisez les liens ci-dessus. Si vous participez sans accès à GitHub, le ZIP et les deux PDF vous sont remis par e-mail.

## Mode d’emploi en bref

**Avec le compte enseignant**, ajoutez l’activité **Coach IA**, choisissez les ressources du cours, indiquez votre objectif pédagogique et prévisualisez une question. **Avec le compte étudiant**, cliquez sur **Ouvrir le coach**, puis sur **Commencer une tentative**, et répondez avec vos mots. Retrouvez ensuite le bilan dans **Résultats** avec le compte enseignant.

## Préparer le cours

**Les essais se déroulent exclusivement sur votre propre instance Moodle de test ou sur celle de votre établissement.** Prévoyez un cours et deux comptes distincts, l’un enseignant et l’autre étudiant.

- **Administrateur.** Sur cette instance, installez le ZIP fourni par EDUNOVER via *Administration du site → Plugins → Installer des plugins*, puis terminez la mise à niveau. Vérifiez qu’un fournisseur du sous-système IA de Moodle est activé et autorise la génération de texte. La génération peut consommer du crédit auprès de ce fournisseur.
- **Enseignant.** Dans un cours de test, préparez une ressource courte dont vous connaissez bien le contenu, par exemple une Page qui explique quand utiliser un Forum ou un Glossaire. Inscrivez un compte étudiant distinct. Utilisez des contenus que vous pouvez transmettre au fournisseur IA et des réponses d’apprenants fictives.

## Faire un premier essai

1. **Créer l’activité.** Avec le compte enseignant, ajoutez l’activité **Coach IA** au cours. Pour un premier essai, choisissez deux questions et autorisez au moins une relance.
2. **Préparer la source.** Ouvrez **Préparer les sources et prévisualiser une question**. Cochez la ressource et renseignez un objectif précis, par exemple « Choisir entre un Forum et un Glossaire selon la situation ». Enregistrez et vérifiez le texte extrait.
3. **Relire une question.** Acceptez la politique IA si Moodle vous le demande, puis générez une prévisualisation. La question est-elle compréhensible sans ouvrir le document ? L’extrait cité permet-il d’y répondre ?
4. **Essayer le coach.** Connectez-vous avec le compte étudiant. Ouvrez **Ouvrir le coach**, puis **Commencer une tentative**. Donnez une réponse correcte et brève à la première question, puis une réponse incomplète à la deuxième. Vérifiez si le coach reconnaît la première et si sa relance aide à compléter la seconde. Terminez la tentative.
5. **Consulter le bilan.** Avec le compte enseignant, ouvrez **Résultats**. Retrouvez la tentative de l’étudiant et comparez le bilan aux réponses données. Si vous testez l’export, utilisez **Exporter en CSV**.

## Exemple de dialogue socratique sur le Forum

**Coach** — Pourquoi choisiriez-vous un Forum pour organiser un débat entre étudiants ?

**Étudiant** — Parce que chacun peut y écrire.

**Coach** — Comment un étudiant peut-il répondre à un argument précis pour que les autres puissent suivre l’échange ?

**Étudiant** — Il répond directement au message concerné. Les autres peuvent ainsi suivre le fil de la discussion.

Pendant l’essai, vérifiez que la relance part de la réponse de l’étudiant et l’aide à approfondir la même question sans lui souffler la solution. Si sa réponse est déjà suffisante, même brève, le coach doit la reconnaître et passer à la suite.

## Approfondir selon votre usage

Pour choisir un type de source ou vérifier une limite avant votre essai, consultez la [documentation de la première bêta](README.md).

- **Combiner des sources.** Ajoutez un PDF contenant du texte, un DOCX ou un PPTX à votre première sélection. Relisez les extraits et vérifiez que les références correspondent aux documents utilisés.
- **Vérifier une sélection partielle.** Dans un Glossaire, un Forum ou un Wiki, sélectionnez tout le groupe, décochez une entrée, puis repliez l’activité. La case du groupe doit afficher un tiret. Rouvrez la préparation après enregistrement et vérifiez que votre sélection a été conservée.
- **Tester les droits.** Comparez une ressource cachée aux étudiants et une ressource *disponible mais non affichée sur la page de cours*. Donnez à chacune un contenu distinct. Vérifiez avec le compte étudiant que le coach utilise uniquement des contenus auxquels ce compte a accès.
- **Essayer un contenu interactif.** Dans un H5P *Course Presentation*, un paquet IMS ou un SCORM 1.2, sélectionnez une unité connue et contrôlez le texte et la citation. Pour les sous-titres, cet essai couvre les pistes locales associées à un lecteur dans un paquet IMS ou SCORM.

## Transmettre votre retour

Si vous avez accès au dépôt privé, envoyez de préférence votre retour via le formulaire **Retour de test bêta** dans GitHub Issues. Sans compte GitHub ou sans accès au dépôt, utilisez le **Google Form**. Signalez un problème par ticket ou par formulaire.

- [Ouvrir le formulaire de retour bêta dans GitHub Issues](https://github.com/edunover/moodle-mod_aicoach/issues/new?template=retour-beta.yml)
- [Google Form · forms.gle/5oyMxKaX6t372zxh9](https://forms.gle/5oyMxKaX6t372zxh9)

Un retour « test réussi » est bienvenu. Indiquez les versions d’AI Coach et de Moodle, votre rôle et les sources testées. Pour un incident, décrivez un problème par ticket avec les étapes, le résultat attendu, le résultat obtenu et le message exact. Pour une question pédagogique, joignez si possible la question, un court extrait autorisé et la réponse fictive qui a suscité la relance. Anonymisez les captures et les extraits.

## À la fin de la période d’essai

EDUNOVER et chaque testeur conviennent par e-mail des modalités, des dates et du site Moodle utilisé. Les dates convenues figurent dans votre invitation. À la fermeture de la bêta, l’activité affiche sa version et passe en lecture seule. Le bouton **Résultats** permet à l’apprenant de consulter ses propres résultats. L’enseignant conserve, selon ses droits, l’accès au rapport et à l’export. La sélection des sources et les tentatives sont alors figées.
