# AI Coach — activité Moodle

AI Coach est une activité d’évaluation formative développée par Christophe Coussement (EDUNOVER). L’enseignant choisit les sources du cours et l’objectif à travailler. Le coach conduit un dialogue socratique et donne à l’étudiant un bilan de sa compréhension.

## Participer au test de la bêta

Installez le ZIP communiqué par EDUNOVER sur votre propre instance Moodle de test ou sur celle de votre établissement. Le guide propose un premier essai avec un compte enseignant et un compte étudiant.

- [Tester AI Coach dans Moodle](docs/GUIDE_TESTEUR_BETA.md)
- [Consulter la documentation de la première bêta](docs/README.md)
- [Transmettre un retour dans GitHub Issues](https://github.com/edunover/moodle-mod_aicoach/issues/new?template=retour-beta.yml) (de préférence) ou via le [Google Form](https://forms.gle/5oyMxKaX6t372zxh9). Signalez un problème par ticket ou par formulaire.

## Fin de la période d’évaluation

À la fin du test, l’activité affiche la version de la bêta et passe en lecture seule. Le bouton **Résultats** permet aux apprenants de consulter leurs propres tentatives. Les enseignants disposant des droits de rapport peuvent consulter et exporter les résultats auxquels ils ont accès.

La sélection des sources et les tentatives sont figées, y compris pour les pages déjà ouvertes. Si EDUNOVER rouvre la période d’évaluation, quittez l’activité puis ouvrez-la à nouveau depuis le cours pour retrouver les commandes habituelles.

Moodle vérifie la disponibilité de la bêta auprès d’EDUNOVER. Le serveur EDUNOVER reçoit l’adresse IP de la connexion et un agent utilisateur générique. La vérification ne transmet aucune donnée de cours, de tentative ou d’utilisateur.

## Branche d’évaluation

La version du plugin sur cette branche est indiquée dans [version.php](version.php).

Les notes de développement et les rapports de validation de cette branche figurent dans les [archives](docs/Archive/).

## Licence

L’édition bêta destinée aux testeurs invités est proposée sous la [licence d’évaluation EDUNOVER](LICENCE-BETA.md). La version testée, les sites autorisés et l’échéance sont convenus avec le testeur avant remise du ZIP. Les copies déjà distribuées sous GPL conservent cette licence. Les composants tiers conservent leurs licences respectives.
