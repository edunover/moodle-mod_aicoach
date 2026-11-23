<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Language strings.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['aiaccessdenied'] = 'Le fournisseur IA refuse l’accès à cette génération. Demandez à l’administrateur de '
    . 'vérifier les autorisations du compte et du modèle configuré.';
$string['aiauthfailed'] = 'Le fournisseur IA refuse l’authentification. Demandez à l’administrateur de vérifier la '
    . 'clé API et les paramètres du compte fournisseur dans Moodle.';
$string['aicoach:addinstance'] = 'Ajouter une activité Coach IA';
$string['aicoach:attempt'] = 'Utiliser le Coach IA';
$string['aicoach:preview'] = 'Générer une question de prévisualisation pour l’enseignant';
$string['aicoach:receivealerts'] = 'Recevoir les alertes de génération du Coach IA';
$string['aicoach:view'] = 'Consulter une activité Coach IA';
$string['aicoach:viewreports'] = 'Consulter et exporter les résultats des apprenants';
$string['aicreditexhausted'] = 'Le fournisseur IA indique que le crédit API est épuisé. Demandez à l’administrateur '
    . 'de recharger le compte fournisseur, puis relancez la génération.';
$string['aidisabled'] = 'La génération de texte IA est désactivée dans ce contexte.';
$string['aiempty'] = 'Le service IA a renvoyé une réponse vide.';
$string['aiendpointunavailable'] = 'Le fournisseur IA ne trouve pas le modèle ou l’adresse de service demandé. '
    . 'Demandez à l’administrateur de vérifier les paramètres de génération de texte '
    . 'dans Moodle.';
$string['aifailed'] = 'La génération IA a échoué sans cause identifiable par le Coach. Demandez à l’administrateur de '
    . 'consulter le rapport d’utilisation IA de Moodle et, si nécessaire, les journaux du serveur.';
$string['ainogroundedquestion'] = 'L’IA n’a proposé aucune question fondée sur les sources sélectionnées. Vérifiez '
    . 'les sources et les objectifs pédagogiques avant de réessayer.';
$string['ainoprovider'] = 'Aucun fournisseur IA disponible ne prend en charge la génération de texte. Demandez à '
    . 'l’administrateur de vérifier le fournisseur, sa configuration et l’activation de l’action '
    . '« Générer texte ».';
$string['aipaymentrequired'] = 'Le fournisseur IA demande un paiement avant de poursuivre. Demandez à '
    . 'l’administrateur de vérifier la facturation du compte fournisseur, puis relancez la '
    . 'génération.';
$string['aipolicyrequired'] = 'Acceptez la politique IA de Moodle avant d’utiliser le coach.';
$string['aiquotaexhausted'] = 'Le fournisseur IA indique que le quota API est épuisé. Demandez à l’administrateur de '
    . 'vérifier la facturation et les limites du compte fournisseur, puis relancez la '
    . 'génération.';
$string['airatelimited'] = 'Trop de requêtes IA ont été envoyées sur une courte période. Patientez avant de relancer '
    . 'la génération. Si le blocage persiste, contactez l’administrateur.';
$string['airequestrejected'] = 'Le fournisseur IA a refusé la requête de génération. Demandez à l’administrateur de '
    . 'consulter le rapport d’utilisation IA et de vérifier le modèle et ses paramètres dans '
    . 'Moodle.';
$string['aiserviceunavailable'] = 'Le service IA rencontre une erreur côté fournisseur. Réessayez plus tard. Si le '
    . 'problème persiste, contactez l’administrateur.';
$string['aiusagelimit'] = 'Une limite d’utilisation du service IA est atteinte. Moodle ne précise pas s’il s’agit '
    . 'd’un crédit ou quota épuisé, ou d’une limite temporaire de requêtes. Demandez à '
    . 'l’administrateur de vérifier le rapport d’utilisation IA et le compte fournisseur.';
$string['answerpending'] = 'Votre réponse est enregistrée. Son analyse n’a pas abouti. Vous pouvez réessayer sans la '
    . 'retaper.';
$string['attemptlimit'] = 'Le nombre de tentatives autorisées est atteint.';
$string['attemptnumber'] = 'Tentative {$a}';
$string['attempts'] = 'Tentatives';
$string['attemptsummary'] = 'Bilan de la tentative';
$string['backtoactivity'] = 'Retour à l’activité';
$string['backupwithoutuserdata'] = 'Paramètres et sources uniquement (sans tentatives ni dialogues)';
$string['chatabout'] = 'Comment fonctionne le coach ?';
$string['chatanswerhelp'] = '4 000 caractères maximum.';
$string['chatanswerlabel'] = 'Votre réponse (obligatoire)';
$string['chatcoach'] = 'Coach IA';
$string['chatconversation'] = 'Conversation avec le coach';
$string['chatcss'] = 'CSS du chat';
$string['chatcss_desc'] = 'Le choix d’une palette remplit ce champ en lecture seule. Personnalisé permet de le '
    . 'modifier en conservant le CSS du dernier choix. Enregistrez pour appliquer les '
    . 'changements. Préfixez les sélecteurs par #aicoach-chat-root et vérifiez les contrastes de '
    . 'vos couleurs.';
$string['chatinvalidanalysis'] = 'Le coach a renvoyé une analyse inexploitable. Elle n’a pas été retenue.';
$string['chatinvalidanalysisquote'] = 'Le coach n’a pas pu vérifier dans les sources le passage utilisé pour analyser '
    . 'votre réponse. Cette analyse n’a pas été retenue.';
$string['chatinvalidquestion'] = 'Le coach n’a pas pu préparer une question exploitable. Vous pouvez réessayer.';
$string['chatinvalidquestionquote'] = 'Le coach n’a pas pu vérifier dans les sources le passage utilisé pour préparer '
    . 'la question. Elle n’a pas été retenue. Vous pouvez réessayer.';
$string['chatlearner'] = 'Vous';
$string['chatnetworkerror'] = 'La connexion a été interrompue. Votre texte reste dans le champ. Vous pouvez réessayer '
    . '; si la réponse avait déjà été enregistrée, le dialogue sera actualisé sans nouvelle '
    . 'analyse.';
$string['chatnextfailed'] = 'Le passage à la question suivante n’a pas abouti. Le compteur reste inchangé. {$a}';
$string['chatnogroundedquestion'] = 'Les sources disponibles n’ont pas permis au coach de préparer une question.';
$string['chatonestep'] = 'Une seule question à la fois, à votre rythme.';
$string['chatplaceholder'] = 'Écrivez votre réponse…';
$string['chatpreparing'] = 'Le coach prépare la question suivante…';
$string['chatrefresh'] = 'Actualiser le dialogue sans nouvel appel IA';
$string['chatresponseerror'] = 'Le serveur a répondu, mais le dialogue n’a pas pu être actualisé. Votre texte reste '
    . 'dans le champ. Copiez-le avant d’actualiser la page.';
$string['chatsaving'] = 'Enregistrement en cours…';
$string['chatsend'] = 'Envoyer';
$string['chatservererror'] = 'Le serveur n’a pas pu traiter la demande. Votre texte reste dans le champ. Réessayez ou '
    . 'copiez-le avant d’actualiser le dialogue.';
$string['chatsessionerror'] = 'La session Moodle a expiré ou l’accès a changé. Copiez votre réponse, puis actualisez '
    . 'la page pour vous reconnecter.';
$string['chatshortcuts'] = 'Entrée pour envoyer · Maj+Entrée pour changer de ligne.';
$string['chatstyle'] = 'Style du chat';
$string['chatstyle_blue'] = 'Bleu';
$string['chatstyle_burgundy'] = 'Bordeaux';
$string['chatstyle_custom'] = 'Personnalisé';
$string['chatstyle_desc'] = 'Choisissez une palette commune aux conversations du site, ou Personnalisé pour adapter '
    . 'son CSS.';
$string['chatstyle_green'] = 'Vert';
$string['chatstyle_purple'] = 'Violet';
$string['chatthinking'] = 'Le coach analyse votre réponse…';
$string['chatvalidationadminhelp'] = 'Consultez le détail de l’appel dans le rapport d’utilisation IA de Moodle : '
    . 'comparez le contenu généré au texte des sources transmis dans le prompt. Le '
    . 'mode de débogage développeur fournit aussi le motif du refus, à l’écran ou dans '
    . 'les journaux selon la configuration Moodle.';
$string['chatvalidationlearnerhelp'] = 'Si le problème se répète, signalez-le à votre enseignant.';
$string['coachname'] = 'Nom du coach';
$string['coachname_help'] = 'Nom affiché dans l’en-tête et les bulles du chat, indépendant du nom de l’activité. '
    . 'Laissez vide pour utiliser le nom par défaut de la langue de l’interface.';
$string['coachnotready'] = 'L’enseignant doit préparer les sources et les objectifs avant de démarrer le coach.';
$string['completionattempt'] = 'Avoir terminé au moins une tentative';
$string['completionattempt_help'] = 'La tentative doit avoir parcouru toutes les questions prévues. Les bonnes réponses ne sont pas exigées. Un arrêt volontaire, une expiration ou une interruption technique ne valide pas cette condition. Une tentative complète antérieure compte aussi. L’achèvement est conservé après la purge du dialogue.';
$string['corpusbytesexceeded'] = 'Le contenu préparé atteint {$a->used} octets, pour un plafond de {$a->limit} octets. '
    . 'Réduisez la sélection ou demandez à l’administrateur d’ajuster le volume maximal des sources '
    . 'préparées.';
$string['corpuspassagesexceeded'] = 'La préparation atteint {$a->used} passages, pour un plafond de {$a->limit}. Réduisez la '
    . 'sélection ou demandez à l’administrateur d’ajuster le nombre maximal de passages préparés.';
$string['corpusstats'] = 'Sources préparées : {$a->bytes} / {$a->bytelimit} octets ; {$a->passages} / '
    . '{$a->passagelimit} passages après découpage.';
$string['defaultlanguagelevel'] = 'Profil de langage par défaut';
$string['defaultlanguagelevel_desc'] = 'Profil proposé à la création d’une activité. L’enseignant peut le modifier. '
    . 'Changer ce défaut ne modifie pas les activités existantes. Le choix initial '
    . 'est Adulte.';
$string['difficulty'] = 'Difficulté initiale';
$string['difficulty_help'] = 'Facile : restituer ou expliquer. Moyen : appliquer. Difficile : justifier ou transférer. Ce réglage fixe le départ des modes constant et adaptatif. Le mode « Du facile au difficile » commence toujours au niveau facile, quel que soit ce réglage.';
$string['easy'] = 'Facile';
$string['emptysource'] = 'Une source sélectionnée ne contient aucun texte exploitable. Vérifiez les contenus vides, '
    . 'les chapitres masqués ou les ressources composées uniquement de médias.';
$string['expectedanswer'] = 'Éléments de réponse attendus';
$string['expiredpreview'] = 'Cette demande de génération a expiré ou a déjà été utilisée. Rechargez la page de '
    . 'préparation et vérifiez à nouveau le texte.';
$string['explanation'] = 'Pour comprendre';
$string['extractedtext'] = 'Prévisualiser la source d’information';
$string['extractionnotice'] = 'Vérifiez le texte ci-dessous avant la génération. Les chapitres masqués des Livres et '
    . 'leurs sous-chapitres sont exclus. Seule la couche de texte des PDF est extraite : les '
    . 'pages scannées, images, schémas et médias ne sont pas lus. Les fichiers externes ne '
    . 'sont pas téléchargés et les filtres dynamiques ne sont pas exécutés. Cette '
    . 'prévisualisation utilise vos propres droits d’accès.';
$string['finishattempt'] = 'Terminer cette tentative maintenant';
$string['foldernopdfs'] = 'Ce dossier ne contient aucun PDF local disponible pour la sélection.';
$string['folderpdfunavailable'] = 'Un PDF sélectionné dans un dossier est indisponible. Vérifiez la sélection dans la préparation.';
$string['generatedquestion'] = 'Question générée';
$string['generatequestion'] = 'Générer une question à partir du texte vérifié';
$string['generationnotice'] = 'La génération transmet les objectifs enregistrés et les extraits sélectionnés ci-dessous au '
    . 'fournisseur IA configuré dans Moodle. Les autres passages restent disponibles pour les '
    . 'questions suivantes.';
$string['generationunavailable'] = 'La séance ne peut pas démarrer pour le moment. Aucune tentative n’a été '
    . 'décomptée.';
$string['glossarynoentries'] = 'Aucune entrée approuvée n’est disponible dans ce glossaire.';
$string['glossaryunavailable'] = 'Une entrée sélectionnée du glossaire est indisponible. Vérifiez qu’elle existe encore et '
    . 'qu’elle est approuvée.';
$string['h5pblock'] = 'Bloc {$a}';
$string['h5ppage'] = 'Page {$a}';
$string['hard'] = 'Difficile';
$string['history_full'] = 'Dialogue complet et bilan dans l’activité';
$string['history_none'] = 'Sans dialogue ni bilan dans l’activité';
$string['history_summary'] = 'Bilan uniquement dans l’activité';
$string['historymode'] = 'Conservation du dialogue dans l’activité';
$string['historymode_help'] = 'Pendant la tentative, les données nécessaires à la reprise sont enregistrées '
    . 'temporairement. À la fin : aucune conservation supprime le dialogue et le bilan en '
    . 'base, bilan conserve le résumé seul, complète conserve les échanges. Sans '
    . 'conservation, le bilan reste consultable 15 minutes dans la session courante. Les '
    . 'compteurs restent conservés. Ce réglage ne désactive pas les journaux IA natifs ni '
    . 'ceux du fournisseur.';
$string['incidentbody'] = 'Activité : {$a->activity}. Date : {$a->time}. Étape : {$a->stage}. Générations refusées : '
    . '{$a->count}. Motif du dernier refus : {$a->reason}. Résultat : {$a->outcome}. Le contenu '
    . 'refusé n’a pas été affiché à l’apprenant. Vérifiez les sources et les paramètres du '
    . 'fournisseur si ces incidents se répètent. Le rapport d’utilisation IA de Moodle permet à '
    . 'un administrateur de consulter les appels correspondants.';
$string['incidentdeliveryfailed'] = 'La notification de l’incident IA n’a pas pu être remise.';
$string['incidentoutcome_exhausted'] = 'La limite de trois essais automatiques a été atteinte.';
$string['incidentoutcome_recovered'] = 'Une génération de remplacement valide a permis de continuer automatiquement.';
$string['incidentoutcome_stopped'] = 'La reprise a été arrêtée par une autre erreur ou un changement d’accès ou de '
    . 'configuration.';
$string['incidentstage_analysis'] = 'Analyse d’une réponse';
$string['incidentstage_question'] = 'Préparation d’une question';
$string['incidentsubject'] = 'Coach IA : génération refusée — {$a}';
$string['invalidactor'] = 'La demande IA doit appartenir à l’utilisateur connecté.';
$string['invalidaiquestioncontext'] = 'La question ne précise pas de quel sujet il s’agit. Générez une nouvelle question.';
$string['invalidaiquote'] = 'L’extrait cité par l’IA ne correspond pas au texte de la source annoncée, même après '
    . 'uniformisation des espaces. Il peut avoir été traduit ou reformulé. Aucune question n’a '
    . 'été acceptée. Consultez le détail de la réponse dans le rapport d’utilisation IA de '
    . 'Moodle.';
$string['invalidaiquoteshort'] = 'L’IA a renvoyé une citation trop courte pour être vérifiée. Aucune question n’a été '
    . 'acceptée. La citation doit contenir au moins cinq caractères.';
$string['invalidairesponse'] = 'La réponse IA ne respecte pas le format attendu. Aucune question n’a été acceptée. '
    . 'Demandez à l’administrateur de consulter le rapport d’utilisation IA de Moodle et les '
    . 'diagnostics développeur.';
$string['invalidaisource'] = 'L’IA a renvoyé une référence qui ne correspond à aucune source sélectionnée. Aucune '
    . 'question n’a été acceptée. Le détail de la réponse est consultable dans le rapport '
    . 'd’utilisation IA de Moodle.';
$string['invalidcoachname'] = 'Le nom du coach doit contenir au maximum 100 caractères.';
$string['invaliddifficulty'] = 'Choisissez une difficulté de 1 à 3.';
$string['invalidhistorymode'] = 'Choisissez un mode de conservation valide.';
$string['invalidlanguagelevel'] = 'Choisissez l’un des quatre profils de langage.';
$string['invalidlearneranswer'] = 'Saisissez une réponse de 1 à 4 000 caractères.';
$string['invalidmaxattempts'] = 'Saisissez un entier entre 0 et 100.';
$string['invalidmaxfollowups'] = 'Choisissez un nombre entier de relances entre 0 et 10.';
$string['invalidmaxquestions'] = 'Saisissez un entier entre 1 et 50.';
$string['invalidobjectives'] = 'Précisez les objectifs pédagogiques et raccourcissez le texte si nécessaire (4 000 '
    . 'octets maximum).';
$string['invalidprogression'] = 'Choisissez une progression valide.';
$string['invalidprompt'] = 'Le texte transmis doit contenir entre 1 et 60000 octets.';
$string['invalidretentiondays'] = 'Saisissez une durée de 1 à 3 650 jours.';
$string['invalidteachingmarkers'] = 'Activez ou désactivez les repères pédagogiques.';
$string['languagelevel'] = 'Profil de langage du coach';
$string['languagelevel_1'] = '1 — 6–10 ans';
$string['languagelevel_2'] = '2 — 10–15 ans';
$string['languagelevel_3'] = '3 — 15–18 ans';
$string['languagelevel_4'] = '4 — 18–23 ans';
$string['languagelevel_5'] = '5 — Adulte : langage courant';
$string['languagelevel_6'] = '6 — Adulte : langage académique';
$string['languagelevel_help'] = 'Adapte la formulation des questions, relances, indices et explications, sans changer '
    . 'les objectifs ni la difficulté. Très accessible s’inspire du FALC mais ne constitue '
    . 'pas une validation FALC. Enfant privilégie le concret ; Adulte le langage courant ; '
    . 'Académique la précision disciplinaire. Le choix ne suppose ni âge, ni diplôme, ni '
    . 'handicap. Un changement s’applique aux prochains messages et ne réécrit pas les '
    . 'échanges précédents.';
$string['languageprofile_academic'] = 'Académique';
$string['languageprofile_accessible'] = 'Très accessible — inspiré du FALC';
$string['languageprofile_adult'] = 'Adulte';
$string['languageprofile_child'] = 'Enfant';
$string['learnercoach'] = 'Ouvrir le coach';
$string['maxattempts'] = 'Nombre maximal de tentatives';
$string['maxattempts_help'] = '0 signifie illimité ; sinon, de 1 à 100. Une tentative commencée compte même si elle '
    . 'est arrêtée volontairement. Une erreur avant la première question ou une interruption '
    . 'après épuisement des générations automatiques ne consomme pas de tentative.';
$string['maxcorpusbytes'] = 'Volume maximal des sources préparées';
$string['maxcorpusbytes_desc'] = 'Plafond du corpus complet, texte et métadonnées compris, en octets UTF-8. Les sources sont '
    . 'conservées intégralement : seuls des extraits sont envoyés pour chaque question. Diminuer ce '
    . 'plafond peut bloquer une sélection existante.';
$string['maxfollowups'] = 'Nombre maximal de relances par question';
$string['maxfollowups_help'] = 'De 0 à 10 relances après chaque question initiale. La valeur par défaut est 3. Une '
    . 'relance approfondit, reformule ou donne un indice. Avec 0, le coach analyse la '
    . 'réponse puis clôture la question. Augmenter ce nombre permet un accompagnement plus '
    . 'long et peut augmenter le nombre d’appels IA. Modifier ce réglage interrompt la '
    . 'poursuite des tentatives en cours.'
    . ' Une précision sur le contexte ou un exemple de la situation ne consomme pas de relance et ne constitue pas une évaluation. Une aide sur la notion à comprendre reste une relance.';
$string['maxquestions'] = 'Questions par session';
$string['maxquestions_help'] = 'Nombre de questions initiales. Chaque question peut être suivie de relances, dans la '
    . 'limite réglée ci-dessus. Le tuteur pose une seule question à la fois et attend la '
    . 'réponse avant de choisir la suite.';
$string['maxsourcepassages'] = 'Nombre maximal de passages préparés';
$string['maxsourcepassages_desc'] = 'Nombre maximal d’extraits obtenus à partir de l’ensemble des ressources sélectionnées.';
$string['medium'] = 'Intermédiaire';
$string['messageprovider:generationincident'] = 'Incidents de génération du Coach IA';
$string['missingsources'] = 'Certaines sources enregistrées ne sont plus disponibles. L’enregistrement d’une nouvelle '
    . 'sélection supprime leurs références.';
$string['modulename'] = 'Coach IA';
$string['modulename_help'] = 'Activité de coaching formatif. L’enseignant sélectionne les ressources du cours, vérifie le texte extrait '
    . 'et définit les objectifs. Le coach pose ensuite une question socratique à la fois à l’apprenant.';
$string['modulenameplural'] = 'Coachs IA';
$string['newattempt'] = 'Nouvelle tentative';
$string['newattempthelp'] = 'Cette action clôture la tentative en cours et utilise une nouvelle tentative. Si la '
    . 'première question ne peut pas être générée, la tentative en cours est conservée.';
$string['nextquestion'] = 'Passer à la question suivante';
$string['nodatasources'] = 'Aucun champ texte disponible dans les fiches accessibles.';
$string['noforumsources'] = 'Aucun message public accessible dans ce forum.';
$string['noh5pactivitysources'] = 'Aucun texte pédagogique pris en charge dans cette activité H5P.';
$string['noimscpsources'] = 'Ce paquetage IMS ne contient aucune page locale exploitable.';
$string['nolessonsources'] = 'Aucune page de contenu accessible dans cette leçon.';
$string['nosavedsummary'] = 'Aucun bilan n’est conservé pour cette tentative, selon le mode de conservation ou la '
    . 'durée écoulée.';
$string['noscormsources'] = 'Aucune unité pédagogique locale exploitable dans ce paquetage SCORM.';
$string['nourlsources'] = 'Choisissez une URL HTTP ou HTTPS publique et statique.';
$string['nowikisources'] = 'Aucune page de wiki accessible.';
$string['objectives'] = 'Objectifs pédagogiques';
$string['officeemptyslides'] = 'Diapositives écartées faute de texte lisible : {$a}.';
$string['officenotext'] = 'Ce fichier ne contient aucun texte lisible. Ajoutez du texte au document ou à une diapositive '
    . 'visible.';
$string['officeslide'] = 'diapositive {$a}';
$string['officetoolarge'] = 'Ce fichier Office dépasse une limite de lecture (20 Mio par fichier, 4 Mio par partie XML, 16 '
    . 'Mio de XML au total ou 10 000 éléments dans l’archive).';
$string['officeunreadable'] = 'Ce fichier Word ou PowerPoint est illisible. Enregistrez une copie non chiffrée au format '
    . 'DOCX ou PPTX, puis déposez-la à nouveau.';
$string['opensource'] = 'Ouvrir la source';
$string['outcome_assisted'] = 'Compréhension démontrée avec l’aide du coach.';
$string['outcome_independent'] = 'Compréhension démontrée sans relance.';
$string['outcome_notassessed'] = 'Compréhension non évaluée.';
$string['outcome_review'] = 'Notion à retravailler.';
$string['packagebudget'] = 'Ce paquetage dépasse la limite de lecture des pages et des pistes de texte.';
$string['packagecaptions'] = 'Sous-titres — {$a}';
$string['packagenocaptions'] = 'Aucune piste de sous-titres exploitable pour ce média.';
$string['packagescormrestricted'] = 'Les conditions d’accès de ce paquetage SCORM ne permettent pas de l’utiliser comme source.';
$string['packagescormtype'] = 'Seuls les paquetages SCORM 1.2 locaux sont pris en charge.';
$string['packageunitunavailable'] = 'Aucun texte pédagogique exploitable dans cette unité.';
$string['pdfencrypted'] = 'Ce PDF est protégé ou chiffré. Déposez une copie non chiffrée que vous êtes autorisé à '
    . 'utiliser.';
$string['pdfnotext'] = 'Aucun texte exploitable n’a été trouvé dans ce PDF. Si le document est scanné, appliquez une '
    . 'reconnaissance de texte (OCR), puis remplacez le fichier dans le cours.';
$string['pdfpage'] = 'page {$a}';
$string['pdfpagerepaired'] = 'Cette page contient quelques caractères non reconnus. Ils sont signalés par � ; les '
    . 'caractères de contrôle ont été remplacés par des espaces. Vérifiez le texte avant de '
    . 'générer une question.';
$string['pdftextrepaired'] = 'Quelques caractères du PDF n’ont pas pu être décodés. Les pages concernées sont '
    . 'signalées ci-dessous. Les caractères illisibles sont marqués � et les caractères de '
    . 'contrôle remplacés par des espaces. Relisez ces pages avant la génération ; si la perte '
    . 'change le sens du texte, utilisez une autre version du document.';
$string['pdftoolarge'] = 'Ce PDF dépasse une limite de lecture : 5 Mio, 100 pages ou un volume interne trop '
    . 'important. Divisez ou simplifiez le document, puis réessayez. Aucun texte partiel n’a été '
    . 'accepté.';
$string['pdfunavailable'] = 'Choisissez un PDF, un DOCX ou un PPTX local comme fichier principal de cette ressource. Les '
    . 'alias de dépôts externes ne sont pas pris en charge.';
$string['pdfunreadable'] = 'Le texte de ce PDF n’a pas pu être extrait. Le fichier peut être endommagé ou utiliser un '
    . 'encodage non pris en charge. Essayez de le réexporter en PDF avec une couche de texte.';
$string['pluginadministration'] = 'Administration du Coach IA';
$string['pluginname'] = 'Coach IA';
$string['preparation'] = 'Préparer les sources et prévisualiser une question';
$string['preparationbusy'] = 'Une autre modification de la préparation est en cours d’enregistrement. Réessayez.';
$string['previewcontext'] = 'Extraits sélectionnés pour cette prévisualisation';
$string['previousexchanges'] = 'Échanges précédents pour cette question';
$string['primarysource'] = 'Source principale de la question';
$string['privacy:metadata:attempts'] = 'Tentatives, compteurs, paramètres de reprise et bilans éventuels.';
$string['privacy:metadata:attempts:state'] = 'Propriétaire, configuration, état, horodatage, contrôle de reprise ou '
    . 'bilan de la tentative. Les compteurs sont conservés après la purge du '
    . 'contenu.';
$string['privacy:metadata:core_ai'] = 'Les prévisualisations et dialogues transmettent l’utilisateur et le contexte '
    . 'courants, les objectifs, le texte sélectionné et les réponses apprenantes au '
    . 'sous-système IA natif. Celui-ci conserve la politique acceptée et ses '
    . 'journaux, dont il gère l’export et la suppression. La conservation du '
    . 'fournisseur configuré reste indépendante.';
$string['privacy:metadata:core_ai:contextid'] = 'L’identifiant du contexte de l’activité.';
$string['privacy:metadata:core_ai:generatedcontent'] = 'La réponse générée par le fournisseur IA configuré.';
$string['privacy:metadata:core_ai:prompt'] = 'La consigne, les objectifs, les sources et, pendant une session, les '
    . 'réponses de l’apprenant.';
$string['privacy:metadata:core_ai:userid'] = 'L’identifiant de l’utilisateur qui demande la génération.';
$string['privacy:metadata:core_message'] = 'Les notifications d’incident sont confiées à la messagerie Moodle. Elles '
    . 'contiennent l’activité, l’étape, le nombre de refus et leur motif, sans '
    . 'identité d’apprenant, réponse, citation ni source.';
$string['privacy:metadata:core_message:fullmessage'] = 'Avertissement destiné à l’équipe pédagogique et aux '
    . 'administrateurs.';
$string['privacy:metadata:core_message:userto'] = 'Destinataire autorisé de la notification.';
$string['privacy:metadata:turns'] = 'Questions et échanges de travail, conservés selon le mode et la durée choisis.';
$string['privacy:metadata:turns:content'] = 'Référence de tentative, question, réponse attendue interne, réponse '
    . 'apprenant, retour du coach, évaluation, aide reçue ou état de '
    . 'traitement.';
$string['progression'] = 'Progression des questions';
$string['progression_adaptive'] = 'Adaptative';
$string['progression_constant'] = 'Constante';
$string['progression_help'] = 'Constante : toutes les questions initiales gardent la difficulté choisie. Du facile au difficile : la difficulté augmente selon la position dans la série, jusqu’au niveau difficile pour la dernière question ; une série d’une question reste facile. Adaptative : deux questions consécutives réussies sans relance au même niveau font monter d’un niveau ; une question non résolue après les relances fait baisser d’un niveau. Une réussite avec aide conserve le niveau. Une question non évaluée conserve le niveau et remet le compteur de réussites à zéro. La difficulté change seulement entre les questions initiales, jamais pendant leurs relances.';
$string['progression_progressive'] = 'Du facile au difficile';
$string['purgehistory'] = 'Supprimer les dialogues et bilans arrivés à expiration';
$string['questioncontextbytes'] = 'Volume de sources envoyé par question';
$string['questioncontextbytes_desc'] = 'Plafond des extraits et de leurs titres envoyés pour générer une question, en octets UTF-8. '
    . 'Les consignes utilisent un budget supplémentaire. Ce réglage ne représente pas la limite de '
    . 'tokens du modèle.';
$string['questionposition'] = 'Question {$a->current} sur {$a->total}';
$string['questionpreview'] = 'Prévisualisation d’une question';
$string['repeatedquestion'] = 'L’IA a répété une question déjà posée. Réessayez pour obtenir une nouvelle question.';
$string['reportcol_attemptno'] = 'Tentative';
$string['reportcol_dialogue'] = 'Dialogue conservé';
$string['reportcol_difficulty'] = 'Difficulté initiale';
$string['reportcol_explanation'] = 'Explication';
$string['reportcol_finished'] = 'Fin';
$string['reportcol_historymode'] = 'Conservation';
$string['reportcol_languagelevels'] = 'Profil de langage du coach';
$string['reportcol_outcome'] = 'Bilan';
$string['reportcol_participant'] = 'Apprenant';
$string['reportcol_position'] = 'Numéro de question';
$string['reportcol_progress'] = 'Questions terminées / prévues';
$string['reportcol_progression'] = 'Progression des questions';
$string['reportcol_question'] = 'Question';
$string['reportcol_questiondifficulty'] = 'Difficulté de la question';
$string['reportcol_reflection'] = 'Retour du coach';
$string['reportcol_started'] = 'Début';
$string['reportcol_status'] = 'État';
$string['reportcol_userid'] = 'Identifiant utilisateur';
$string['reportdetails'] = 'Consulter le bilan';
$string['reportempty'] = 'Aucune tentative accessible dans cette activité.';
$string['reportexport'] = 'Exporter en CSV';
$string['reportnocontent'] = 'Le contenu de cette tentative n’est pas conservé ou sa durée de conservation est '
    . 'dépassée. Seules les informations générales restent disponibles.';
$string['reportnotice'] = 'Résultats formatifs des tentatives autorisées. Les paramètres sont ceux enregistrés '
    . 'pendant la tentative. Plusieurs profils ou anciens niveaux peuvent apparaître si le '
    . 'réglage a changé en cours de dialogue. Les niveaux historiques conservent leur libellé ; '
    . 'les valeurs non enregistrées restent inconnues.';
$string['reportoverview'] = 'Retour aux résultats';
$string['reportunknown'] = 'Non enregistré';
$string['restorenotready'] = 'Ce coach est en cours de préparation. Votre enseignant doit vérifier ses sources avant que vous puissiez l’utiliser.';
$string['restoresourcesreview'] = 'Certaines sources n’ont pas pu être réassociées après la restauration. Vérifiez la sélection ci-dessous, choisissez des sources de remplacement si nécessaire, puis enregistrez-la pour rouvrir le coach. Les sources manquantes sont indiquées ci-dessous.';
$string['restoreunknownsource'] = 'Source indisponible (nom inconnu)';
$string['results'] = 'Résultats';
$string['resumeattempt'] = 'Reprendre ma tentative';
$string['retentiondays'] = 'Conservation des données de session (jours)';
$string['retentiondays_help'] = 'Les données de travail permettent de reprendre une tentative. Elles expirent après '
    . 'cette durée sans échange. Après la fin, le mode choisi conserve aucun dialogue, le '
    . 'bilan seul ou le dialogue complet pendant cette durée. Les compteurs de tentatives '
    . 'restent conservés pour appliquer la limite. Les journaux IA natifs ont leurs propres '
    . 'règles.';
$string['retrycoaching'] = 'Réessayer l’analyse de ma réponse';
$string['savedobjectives'] = 'Objectifs enregistrés :';
$string['savesources'] = 'Enregistrer et prévisualiser la source d’information';
$string['scaffoldnotice'] = 'Préparez les sources et les objectifs, puis ouvrez le dialogue socratique. La progression peut être constante, du facile au difficile ou adaptative.';
$string['selectionhelp'] = 'Sélectionnez jusqu’à 20 sources. Les champs cochés dans une même Base de données comptent '
    . 'ensemble pour une source. Chaque autre élément coché compte individuellement. Les '
    . 'ressources Fichier acceptent les PDF, DOCX et PPTX. Un PDF est limité à 5 Mio et 100 '
    . 'pages. Un PDF scanné nécessite un traitement OCR.';
$string['selectsources'] = 'Sélectionnez au moins une source de cours disponible.';
$string['sendanswer'] = 'Envoyer ma réponse';
$string['sessionbusy'] = 'Une opération est déjà en cours pour votre coach. Patientez, puis rechargez la page.';
$string['sessionchanged'] = 'Les sources, leurs accès ou les paramètres ont changé. Terminez cette tentative puis '
    . 'recommencez avec la nouvelle préparation.';
$string['sessioninterrupted'] = 'La séance s’arrête ici pour le moment. Le bilan reprend uniquement les questions '
    . 'abordées. Cette interruption ne réduit pas le nombre de tentatives autorisées.';
$string['socraticnotice'] = 'Le coach vous aide à construire votre réponse : une question à la fois, puis une analyse '
    . 'de votre raisonnement. Selon votre réponse, il approfondit, reformule, propose un indice '
    . 'ou passe à la suite. Nombre maximal de relances par question initiale : {$a}.'
    . ' Vous pouvez demander une précision ou un exemple du contexte sans consommer de relance.';
$string['sourcebytesoption'] = '{$a} octets';
$string['sourcecontextnotice'] = 'Les sources restent complètes. Pour chaque question, le coach sélectionne un extrait '
    . 'principal et du contexte, jusqu’à {$a} octets. Il privilégie les documents et passages peu '
    . 'utilisés, en tenant compte des objectifs. Une tentative courte ne couvre pas nécessairement '
    . 'toutes les notions.';
$string['sourcecontexttoolarge'] = 'Un extrait ne tient pas dans le volume autorisé pour une question. Demandez à '
    . 'l’administrateur de vérifier les réglages des sources.';
$string['sourceexcerpt'] = 'Extrait {$a}';
$string['sourcehtmltoolarge'] = 'Cette source dépasse la limite de lecture de {$a} octets de HTML. Répartissez son texte entre plusieurs ressources.';
$string['sourceinventory'] = 'Inventaire des sources du cours';
$string['sourcequotation'] = 'Citation vérifiée dans la source';
$string['sourcerecord'] = 'Fiche {$a}';
$string['sourcestealth'] = 'Disponible mais non affiché sur la page de cours';
$string['sourcetoolarge'] = 'Le contenu dépasse un plafond de préparation des sources. Réduisez la sélection ou consultez '
    . 'les réglages du plugin.';
$string['sourceunavailable'] = 'Une source sélectionnée n’est pas prise en charge, est inaccessible ou n’appartient '
    . 'plus à ce cours. Vérifiez la sélection.';
$string['stalesession'] = 'Cette action a déjà été traitée ou la session a changé. Rechargez la page pour reprendre à '
    . 'l’étape actuelle.';
$string['stalesources'] = 'Les sources ou les paramètres ont changé depuis votre vérification. Vérifiez le texte '
    . 'actualisé avant de générer une question.';
$string['startattempt'] = 'Commencer une tentative';
$string['status'] = 'État';
$string['status_abandoned'] = 'Arrêtée';
$string['status_active'] = 'en cours';
$string['status_completed'] = 'terminée';
$string['status_expired'] = 'expirée';
$string['status_interrupted'] = 'Interrompue';
$string['summarynotice'] = 'Ce bilan formatif concerne uniquement les questions abordées. Une réussite avec aide '
    . 'reste distinguée d’une réussite sans relance. Il ne constitue pas une certification.';
$string['teacherreview'] = 'Prévisualisation enseignant : relisez la question et les éléments de réponse. La présence '
    . 'de la citation confirme la source, pas la justesse pédagogique. Aucune évaluation '
    . 'd’apprenant n’a eu lieu.';
$string['teachingapplied'] = 'Question suivante : {$a->change} ({$a->current}/3 → {$a->next}/3) · Progression : {$a->mode}';
$string['teachingchangedown'] = 'niveau inférieur';
$string['teachingchangesame'] = 'maintien du niveau';
$string['teachingchangeup'] = 'niveau supérieur';
$string['teachingend'] = 'Fin de tentative : aucune question suivante.';
$string['teachingmarkers'] = 'Afficher les repères pédagogiques';
$string['teachingmarkers_help'] = 'Affiche la difficulté et le profil de langage utilisés pour chaque question, puis le niveau '
    . 'prévu ou appliqué à la question suivante. Visible uniquement par les enseignants et '
    . 'administrateurs disposant du droit de consulter les résultats. Ce réglage prend effet dès le '
    . 'prochain affichage et ne modifie ni le dialogue ni son évaluation.';
$string['teachingplanned'] = 'Prochaine question prévue : {$a->change} ({$a->current}/3 → {$a->next}/3) · Progression : '
    . '{$a->mode}';
$string['teachingquestion'] = 'Difficulté : {$a->difficulty} · Langage : {$a->language}';
$string['toomanysources'] = 'Sélectionnez au maximum 20 sources.';
$string['type'] = 'Type';
$string['unsupported'] = 'Ce contenu n’est pas pris en charge';
$string['urlauthrequired'] = 'Cette page limite l’accès ou demande une connexion.';
$string['urltoolarge'] = 'Le téléchargement de cette URL dépasse 5 Mio.';
$string['urlunavailable'] = 'AI Coach ne peut pas lire de page HTML ou de document public PDF, DOCX ou PPTX à cette adresse.';
$string['workingretention'] = 'Les échanges nécessaires à la reprise sont conservés temporairement, au maximum {$a} '
    . 'jours sans échange. Après la fin, la conservation suit le réglage de l’activité. Les '
    . 'appels au fournisseur et ses journaux suivent la politique IA Moodle.';
$string['youranswer'] = 'Votre réponse';
$string['betareadonly'] = 'La bêta {$a} d’AI Coach est en lecture seule car le délai alloué à son test est écoulé. Seuls les résultats restent accessibles.';
$string['resultsviewnotice'] = 'Consultation des résultats en lecture seule.';
$string['cachedef_betamarker'] = 'Disponibilité de la bêta EDUNOVER';
$string['betacheckcurl'] = 'Vérification du fichier de contrôle par Moodle : {$a->method} — erreur cURL {$a->code}.';
$string['betacheckhttp'] = 'Vérification du fichier de contrôle par Moodle : {$a->method} — HTTP {$a->code}.';
$string['betacheckunconfirmed'] = 'Moodle n’a pas pu confirmer le statut HTTP du fichier de contrôle.';
$string['betacheckblocked'] = 'Moodle a interrompu la vérification avant de recevoir une réponse HTTP. Consultez les journaux du site et ses paramètres de sécurité HTTP.';
