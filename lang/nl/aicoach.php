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

$string['aiaccessdenied'] = 'De AI-provider heeft de toegang tot deze aanvraag geweigerd. Vraag de beheerder om de '
    . 'accountrechten en het ingestelde model te controleren.';
$string['aiauthfailed'] = 'De AI-provider heeft de authenticatie geweigerd. Vraag de beheerder om de API-sleutel en '
    . 'de accountinstellingen van de provider in Moodle te controleren.';
$string['aicoach:addinstance'] = 'Een AI Coach-activiteit toevoegen';
$string['aicoach:attempt'] = 'AI Coach gebruiken';
$string['aicoach:preview'] = 'Een vraagvoorbeeld voor de leraar genereren';
$string['aicoach:receivealerts'] = 'Meldingen over AI Coach-generatie ontvangen';
$string['aicoach:view'] = 'Een AI Coach-activiteit bekijken';
$string['aicoach:viewreports'] = 'Resultaten van deelnemers bekijken en exporteren';
$string['aicreditexhausted'] = 'Volgens de AI-provider is het API-tegoed opgebruikt. Vraag de beheerder om het '
    . 'provideraccount aan te vullen en start daarna de generatie opnieuw.';
$string['aidisabled'] = 'AI-tekstgeneratie is uitgeschakeld in deze context.';
$string['aiempty'] = 'De AI-dienst heeft een leeg antwoord teruggestuurd.';
$string['aiendpointunavailable'] = 'De AI-provider kan het gevraagde model of serviceadres niet vinden. Vraag de '
    . 'beheerder om de instellingen voor tekstgeneratie in Moodle te controleren.';
$string['aifailed'] = 'De AI-generatie is mislukt zonder dat de coach de oorzaak kon vaststellen. Vraag de beheerder '
    . 'om het rapport over AI-gebruik in Moodle en zo nodig de serverlogboeken te bekijken.';
$string['ainogroundedquestion'] = 'De AI heeft geen vraag opgesteld die op de geselecteerde bronnen berust. '
    . 'Controleer de bronnen en leerdoelen voordat u het opnieuw probeert.';
$string['ainoprovider'] = 'Geen beschikbare AI-provider ondersteunt tekstgeneratie. Vraag de beheerder om de '
    . 'provider, de configuratie en de activering van de actie Tekst genereren te controleren.';
$string['aipaymentrequired'] = 'De AI-provider vereist een betaling om verder te gaan. Vraag de beheerder om de '
    . 'facturatie van het provideraccount te controleren en start daarna de generatie '
    . 'opnieuw.';
$string['aipolicyrequired'] = 'Accepteer het AI-beleid van Moodle voordat u de coach gebruikt.';
$string['aiquotaexhausted'] = 'Volgens de AI-provider is het API-quotum bereikt. Vraag de beheerder om de facturatie '
    . 'en accountlimieten te controleren en start daarna de generatie opnieuw.';
$string['airatelimited'] = 'Er zijn te veel AI-aanvragen in korte tijd verstuurd. Wacht voordat u de generatie '
    . 'opnieuw start. Neem contact op met de beheerder als de beperking aanhoudt.';
$string['airequestrejected'] = 'De AI-provider heeft de generatieaanvraag geweigerd. Vraag de beheerder om het '
    . 'rapport over AI-gebruik en de modelinstellingen in Moodle te controleren.';
$string['aiserviceunavailable'] = 'Er is een fout opgetreden bij de AI-provider. Probeer het later opnieuw. Neem '
    . 'contact op met de beheerder als het probleem aanhoudt.';
$string['aiusagelimit'] = 'Een gebruikslimiet van de AI-dienst is bereikt. Moodle geeft niet aan of het tegoed of '
    . 'quotum is opgebruikt, of dat aanvragen tijdelijk worden beperkt. Vraag de beheerder om het '
    . 'rapport over AI-gebruik en het provideraccount te controleren.';
$string['answerpending'] = 'Uw antwoord is opgeslagen. De analyse is niet voltooid. U kunt de analyse opnieuw starten '
    . 'zonder uw antwoord opnieuw te typen.';
$string['attemptlimit'] = 'U hebt alle toegestane pogingen gebruikt.';
$string['attemptnumber'] = 'Poging {$a}';
$string['attempts'] = 'Pogingen';
$string['attemptsummary'] = 'Overzicht van de poging';
$string['backtoactivity'] = 'Terug naar de activiteit';
$string['backupwithoutuserdata'] = 'Alleen instellingen en bronnen (zonder pogingen of gesprekken)';
$string['betacheckblocked'] = 'Moodle heeft de controle beëindigd voordat er een HTTP-antwoord was. Raadpleeg de websitelogboeken en de HTTP-beveiligingsinstellingen.';
$string['betacheckcurl'] = 'Controle van het markeringsbestand door Moodle: {$a->method} — cURL-fout {$a->code}.';
$string['betacheckhttp'] = 'Controle van het markeringsbestand door Moodle: {$a->method} — HTTP {$a->code}.';
$string['betacheckunconfirmed'] = 'Moodle kon de HTTP-status van het markeringsbestand niet bevestigen.';
$string['betareadonly'] = 'Bètaversie {$a} van AI Coach is alleen-lezen omdat de testperiode is afgelopen. Alleen de resultaten zijn beschikbaar.';
$string['cachedef_betamarker'] = 'Beschikbaarheid van de EDUNOVER-bèta';
$string['chatabout'] = 'Hoe werkt de coach?';
$string['chatanswerhelp'] = 'Maximaal 4.000 tekens.';
$string['chatanswerlabel'] = 'Uw antwoord (verplicht)';
$string['chatcoach'] = 'AI Coach';
$string['chatconversation'] = 'Gesprek met de coach';
$string['chatcss'] = 'CSS van de chat';
$string['chatcss_desc'] = 'Als u een palet kiest, wordt dit veld ingevuld en alleen-lezen. Met Aangepast kunt u de '
    . 'CSS bewerken, met behoud van de laatste keuze. Sla op om wijzigingen toe te passen. Laat '
    . 'selectors beginnen met #aicoach-chat-root en controleer het contrast van uw kleuren.';
$string['chatinvalidanalysis'] = 'De coach heeft een onbruikbare analyse teruggestuurd. Deze is niet aanvaard.';
$string['chatinvalidanalysisquote'] = 'De coach kon de passage die voor de analyse van uw antwoord werd gebruikt niet '
    . 'in de bronnen verifiëren. Deze analyse is niet aanvaard.';
$string['chatinvalidquestion'] = 'De coach kon geen bruikbare vraag voorbereiden. U kunt het opnieuw proberen.';
$string['chatinvalidquestionquote'] = 'De coach kon de passage die voor de voorbereiding van de vraag werd gebruikt '
    . 'niet in de bronnen verifiëren. De vraag is niet aanvaard. U kunt het opnieuw '
    . 'proberen.';
$string['chatlearner'] = 'U';
$string['chatnetworkerror'] = 'De verbinding is onderbroken. Uw tekst blijft in het invoerveld staan. U kunt het '
    . 'opnieuw proberen. Als het antwoord al was opgeslagen, wordt het gesprek bijgewerkt '
    . 'zonder een nieuwe analyse.';
$string['chatnextfailed'] = 'De volgende vraag kon niet worden geopend. De vraagteller blijft ongewijzigd. {$a}';
$string['chatnogroundedquestion'] = 'Met de beschikbare bronnen kon de coach geen onderbouwde vraag voorbereiden.';
$string['chatonestep'] = 'Eén vraag tegelijk, op uw tempo.';
$string['chatplaceholder'] = 'Schrijf uw antwoord…';
$string['chatpreparing'] = 'De coach bereidt de volgende vraag voor…';
$string['chatrefresh'] = 'Het gesprek vernieuwen zonder een nieuwe AI-aanvraag';
$string['chatresponseerror'] = 'De server heeft geantwoord, maar het gesprek kon niet worden bijgewerkt. Uw tekst '
    . 'blijft in het invoerveld staan. Kopieer deze voordat u de pagina vernieuwt.';
$string['chatsaving'] = 'Bezig met opslaan…';
$string['chatsend'] = 'Verzenden';
$string['chatservererror'] = 'De server kon de aanvraag niet verwerken. Uw tekst blijft in het invoerveld staan. '
    . 'Probeer het opnieuw of kopieer uw tekst voordat u het gesprek vernieuwt.';
$string['chatsessionerror'] = 'Uw Moodle-sessie is verlopen of uw toegang is gewijzigd. Kopieer uw antwoord en '
    . 'vernieuw daarna de pagina om opnieuw in te loggen.';
$string['chatshortcuts'] = 'Enter om te verzenden · Shift+Enter voor een nieuwe regel.';
$string['chatstyle'] = 'Chatstijl';
$string['chatstyle_blue'] = 'Blauw';
$string['chatstyle_burgundy'] = 'Bordeaux';
$string['chatstyle_custom'] = 'Aangepast';
$string['chatstyle_desc'] = 'Kies een kleurenpalet voor alle gesprekken op de site, of Aangepast om de CSS te '
    . 'bewerken.';
$string['chatstyle_green'] = 'Groen';
$string['chatstyle_purple'] = 'Paars';
$string['chatthinking'] = 'De coach analyseert uw antwoord…';
$string['chatvalidationadminhelp'] = 'Open de details van de aanvraag in het rapport over AI-gebruik in Moodle. '
    . 'Vergelijk de gegenereerde inhoud met de brontekst in de prompt. Foutopsporing '
    . 'op ontwikkelaarsniveau toont ook de reden van de weigering op het scherm of in '
    . 'de logboeken, afhankelijk van de Moodle-configuratie.';
$string['chatvalidationlearnerhelp'] = 'Meld het aan uw leraar als het probleem zich herhaalt.';
$string['coachname'] = 'Naam van de coach';
$string['coachname_help'] = 'Naam in de chatkop en de berichten van de coach, los van de activiteitsnaam. Laat leeg '
    . 'voor de standaardnaam in de interfacetaal.';
$string['coachnotready'] = 'Uw leraar moet bronnen en leerdoelen voorbereiden voordat het coachen kan beginnen.';
$string['completionattempt'] = 'Minstens één poging voltooien';
$string['completionattempt_help'] = 'De poging moet alle geplande vragen doorlopen. Juiste antwoorden zijn niet vereist. Voortijdig stoppen, het verlopen van een poging of een technische onderbreking voldoet niet aan deze voorwaarde. Een eerder voltooide poging telt ook mee. De voltooiing blijft behouden nadat de dialoog is verwijderd.';
$string['corpusbytesexceeded'] = 'De voorbereide inhoud bereikt {$a->used} bytes; de limiet is {$a->limit} bytes. Selecteer '
    . 'minder bronnen of vraag de beheerder de maximale bronomvang aan te passen.';
$string['corpuspassagesexceeded'] = 'De voorbereiding bereikt {$a->used} passages; de limiet is {$a->limit}. Selecteer minder '
    . 'bronnen of vraag de beheerder het maximale aantal passages aan te passen.';
$string['corpusstats'] = 'Voorbereide bronnen: {$a->bytes} / {$a->bytelimit} bytes; {$a->passages} / '
    . '{$a->passagelimit} passages na opdeling.';
$string['defaultlanguagelevel'] = 'Standaardtaalprofiel';
$string['defaultlanguagelevel_desc'] = 'Voorgesteld profiel bij het aanmaken van een activiteit. De leraar kan dit '
    . 'wijzigen. Een nieuwe standaard wijzigt bestaande activiteiten niet. De eerste '
    . 'keuze is Volwassene.';
$string['difficulty'] = 'Aanvankelijke moeilijkheidsgraad';
$string['difficulty_help'] = 'Makkelijk: weergeven of uitleggen. Gemiddeld: toepassen. Moeilijk: onderbouwen of overdragen. Deze instelling bepaalt het beginniveau in de constante en adaptieve modus. Van makkelijk naar moeilijk begint altijd op het makkelijke niveau, ongeacht deze instelling.';
$string['easy'] = 'Makkelijk';
$string['emptysource'] = 'Een geselecteerde bron bevat geen extraheerbare tekst. Controleer op lege inhoud, verborgen '
    . 'hoofdstukken of inhoud die uitsluitend uit media bestaat.';
$string['expectedanswer'] = 'Verwachte antwoordelementen';
$string['expiredpreview'] = 'Deze generatieaanvraag is verlopen of al gebruikt. Laad de voorbereidingspagina opnieuw '
    . 'en controleer de tekst nogmaals.';
$string['explanation'] = 'De uitleg begrijpen';
$string['extractedtext'] = 'Voorbeeld van de informatiebron';
$string['extractionnotice'] = 'Controleer de onderstaande tekst voordat u een vraag genereert. Verborgen '
    . 'boekhoofdstukken en hun subhoofdstukken worden uitgesloten. Alleen de tekstlaag van '
    . 'PDF-bestanden wordt uitgelezen: gescande pagina’s, afbeeldingen, schema’s en media '
    . 'worden niet gelezen. Externe bestanden worden niet gedownload en dynamische filters '
    . 'worden niet uitgevoerd. Dit voorbeeld gebruikt uw eigen toegangsrechten.';
$string['finishattempt'] = 'Deze poging nu beëindigen';
$string['foldernopdfs'] = 'Deze map bevat geen lokale pdf-bestanden die u kunt selecteren.';
$string['folderpdfunavailable'] = 'Een geselecteerd pdf-bestand in een map is niet beschikbaar. Controleer de bronselectie.';
$string['generatedquestion'] = 'Gegenereerde vraag';
$string['generatequestion'] = 'Een vraag genereren op basis van de gecontroleerde tekst';
$string['generationnotice'] = 'Bij de generatie worden de opgeslagen leerdoelen en de hieronder geselecteerde fragmenten '
    . 'verstuurd naar de AI-provider die in Moodle is ingesteld. Andere passages blijven '
    . 'beschikbaar voor volgende vragen.';
$string['generationunavailable'] = 'De sessie kan momenteel niet starten. Er is geen poging van uw toegestane aantal '
    . 'afgetrokken.';
$string['glossarynoentries'] = 'Deze woordenlijst bevat geen beschikbare goedgekeurde items.';
$string['glossaryunavailable'] = 'Een geselecteerd woordenlijstitem is niet beschikbaar. Controleer of het nog bestaat en is '
    . 'goedgekeurd.';
$string['h5pblock'] = 'Blok {$a}';
$string['h5ppage'] = 'Pagina {$a}';
$string['hard'] = 'Moeilijk';
$string['history_full'] = 'Volledig gesprek en verslag in de activiteit';
$string['history_none'] = 'Geen gesprek of verslag in de activiteit';
$string['history_summary'] = 'Alleen het verslag in de activiteit';
$string['historymode'] = 'Gesprekken in de activiteit bewaren';
$string['historymode_help'] = 'Tijdens een poging worden werkgegevens tijdelijk opgeslagen om hervatten mogelijk te '
    . 'maken. Na afloop verwijdert Geen het gesprek en het overzicht uit de databank; Alleen '
    . 'verslag bewaart alleen het overzicht; Volledig bewaart alle uitwisselingen. Bij Geen '
    . 'blijft het overzicht 15 minuten beschikbaar in de huidige sessie. Pogingstellers '
    . 'blijven behouden. Deze instelling schakelt AI-logboeken van Moodle of de provider niet '
    . 'uit.';
$string['incidentbody'] = 'Activiteit: {$a->activity}. Tijdstip: {$a->time}. Stap: {$a->stage}. Geweigerde '
    . 'generaties: {$a->count}. Reden van de laatste weigering: {$a->reason}. Resultaat: '
    . '{$a->outcome}. De geweigerde inhoud is niet aan de lerende getoond. Controleer de bronnen '
    . 'en providerinstellingen als deze incidenten zich herhalen. Een sitebeheerder kan de '
    . 'bijbehorende aanvragen bekijken in het rapport over AI-gebruik in Moodle.';
$string['incidentdeliveryfailed'] = 'De melding van het AI-incident kon niet worden afgeleverd.';
$string['incidentoutcome_exhausted'] = 'De limiet van drie automatische generatiepogingen is bereikt.';
$string['incidentoutcome_recovered'] = 'Een geldige vervangende generatie maakte het mogelijk automatisch verder te '
    . 'gaan.';
$string['incidentoutcome_stopped'] = 'Het herstel is gestopt door een andere fout of een wijziging van de toegang of '
    . 'configuratie.';
$string['incidentstage_analysis'] = 'Analyse van een antwoord';
$string['incidentstage_question'] = 'Voorbereiding van een vraag';
$string['incidentsubject'] = 'AI Coach: geweigerde generatie — {$a}';
$string['invalidactor'] = 'De AI-aanvraag moet bij de ingelogde gebruiker horen.';
$string['invalidaiquestioncontext'] = 'De vraag maakt niet duidelijk over welk onderwerp het gaat. Genereer een nieuwe vraag.';
$string['invalidaiquote'] = 'Het AI-citaat komt niet overeen met de vermelde bron, ook niet na het normaliseren van '
    . 'witruimte. Het kan vertaald of geparafraseerd zijn. Er is geen vraag aanvaard. '
    . 'Controleer de antwoorddetails in het rapport over AI-gebruik in Moodle.';
$string['invalidaiquoteshort'] = 'De AI heeft een citaat teruggestuurd dat te kort is om te verifiëren. Er is geen '
    . 'vraag aanvaard. Het citaat moet minstens vijf tekens bevatten.';
$string['invalidairesponse'] = 'Het AI-antwoord voldoet niet aan het verwachte vraagformaat. Er is geen vraag '
    . 'aanvaard. Vraag de beheerder om het rapport over AI-gebruik en de '
    . 'ontwikkelaarsdiagnostiek in Moodle te bekijken.';
$string['invalidaisource'] = 'De AI heeft een verwijzing teruggestuurd die niet overeenkomt met een geselecteerde '
    . 'bron. Er is geen vraag aanvaard. De antwoorddetails zijn te bekijken in het rapport '
    . 'over AI-gebruik in Moodle.';
$string['invalidcoachname'] = 'De naam van de coach mag maximaal 100 tekens bevatten.';
$string['invaliddifficulty'] = 'Kies een moeilijkheidsgraad van 1 tot 3.';
$string['invalidhistorymode'] = 'Kies een geldige bewaarmodus voor de activiteit.';
$string['invalidlanguagelevel'] = 'Kies een van de vier taalprofielen.';
$string['invalidlearneranswer'] = 'Voer een antwoord van 1 tot 4.000 tekens in.';
$string['invalidmaxattempts'] = 'Voer een geheel getal tussen 0 en 100 in.';
$string['invalidmaxfollowups'] = 'Kies een geheel aantal vervolgvragen van 0 tot 10.';
$string['invalidmaxquestions'] = 'Voer een geheel getal tussen 1 en 50 in.';
$string['invalidobjectives'] = 'Voer de leerdoelen in. Gebruik zo nodig een kortere tekst (maximaal 4.000 bytes).';
$string['invalidprogression'] = 'Kies een geldige voortgangsmodus.';
$string['invalidprompt'] = 'De prompt moet tussen 1 en 60.000 bytes bevatten.';
$string['invalidretentiondays'] = 'Voer een duur van 1 tot 3.650 dagen in.';
$string['invalidteachingmarkers'] = 'Schakel de didactische indicatoren in of uit.';
$string['languagelevel'] = 'Taalprofiel van de coach';
$string['languagelevel_1'] = '1 — 6–10 jaar';
$string['languagelevel_2'] = '2 — 10–15 jaar';
$string['languagelevel_3'] = '3 — 15–18 jaar';
$string['languagelevel_4'] = '4 — 18–23 jaar';
$string['languagelevel_5'] = '5 — Volwassene: alledaags taalgebruik';
$string['languagelevel_6'] = '6 — Volwassene: academisch taalgebruik';
$string['languagelevel_help'] = 'Past vragen, vervolgvragen, hints en uitleg aan zonder leerdoelen of moeilijkheid te '
    . 'wijzigen. Zeer toegankelijk is geïnspireerd op de principes van makkelijk lezen, '
    . 'maar is geen gevalideerde makkelijk-lezen-tekst. Kind gebruikt concrete taal; '
    . 'Volwassene alledaagse taal; Academisch vaktaal met precisie. De keuze doet geen '
    . 'uitspraak over leeftijd, diploma of beperking. Wijzigingen gelden voor volgende '
    . 'berichten en herschrijven eerdere uitwisselingen niet.';
$string['languageprofile_academic'] = 'Academisch';
$string['languageprofile_accessible'] = 'Zeer toegankelijk — geïnspireerd op makkelijk lezen';
$string['languageprofile_adult'] = 'Volwassene';
$string['languageprofile_child'] = 'Kind';
$string['learnercoach'] = 'De coach openen';
$string['maxattempts'] = 'Maximaal aantal pogingen';
$string['maxattempts_help'] = '0 betekent onbeperkt; anders 1 tot 100. Een begonnen poging telt mee, ook bij '
    . 'vrijwillig stoppen. Een fout vóór de eerste vraag of een onderbreking na het '
    . 'opgebruiken van de automatische generaties verbruikt geen poging.';
$string['maxcorpusbytes'] = 'Maximale omvang van voorbereide bronnen';
$string['maxcorpusbytes_desc'] = 'Limiet voor het volledige corpus, inclusief tekst en metadata, in UTF-8-bytes. De bronnen '
    . 'blijven volledig; per vraag worden alleen fragmenten verstuurd. Een lagere limiet kan een '
    . 'bestaande selectie blokkeren.';
$string['maxfollowups'] = 'Maximaal aantal vervolgvragen per vraag';
$string['maxfollowups_help'] = 'Van 0 tot 10 vervolgvragen na elke beginvraag. De standaardwaarde is 3. Een '
    . 'vervolgvraag verdiept, herformuleert of biedt een hint. Bij 0 analyseert de coach het '
    . 'antwoord en sluit daarna de vraag af. Een hogere limiet biedt meer begeleiding en kan '
    . 'het aantal AI-aanvragen verhogen. Als u deze instelling wijzigt, kunnen lopende '
    . 'pogingen niet worden voortgezet.'
    . ' Een verduidelijking van de context of een voorbeeld van de situatie verbruikt geen vervolgvraag en beoordeelt het begrip niet. Hulp bij het te begrijpen concept telt wel als vervolgvraag.';
$string['maxquestions'] = 'Vragen per sessie';
$string['maxquestions_help'] = 'Aantal beginvragen. Elke vraag kan vervolgvragen krijgen, tot de ingestelde limiet '
    . 'hierboven. De coach stelt telkens één vraag en wacht op een antwoord voordat de '
    . 'volgende stap wordt bepaald.';
$string['maxsourcepassages'] = 'Maximaal aantal voorbereide passages';
$string['maxsourcepassages_desc'] = 'Maximumaantal fragmenten uit alle geselecteerde cursusbronnen samen.';
$string['medium'] = 'Gemiddeld';
$string['messageprovider:generationincident'] = 'Generatie-incidenten van AI Coach';
$string['missingsources'] = 'Sommige opgeslagen bronnen zijn niet meer beschikbaar. Als u een nieuwe selectie '
    . 'opslaat, worden de verwijzingen ernaar verwijderd.';
$string['modulename'] = 'AI Coach';
$string['modulename_help'] = 'Activiteit voor formatieve coaching. De leraar selecteert cursusbronnen, controleert de uitgelezen tekst en '
    . 'bepaalt de leerdoelen. De coach stelt de lerende telkens één socratische vraag.';
$string['modulenameplural'] = 'AI Coaches';
$string['newattempt'] = 'Nieuwe poging';
$string['newattempthelp'] = 'Dit sluit uw huidige poging af en gebruikt een nieuwe poging. Als de eerste vraag niet '
    . 'kan worden gegenereerd, blijft uw huidige poging behouden.';
$string['nextquestion'] = 'Naar de volgende vraag';
$string['nodatasources'] = 'Er zijn geen tekstvelden beschikbaar in de records die je kunt lezen.';
$string['noforumsources'] = 'Dit forum heeft geen toegankelijke openbare berichten.';
$string['noh5pactivitysources'] = 'Deze H5P-activiteit bevat geen ondersteunde leertekst.';
$string['noimscpsources'] = 'Dit IMS-pakket bevat geen leesbare lokale pagina’s.';
$string['nolessonsources'] = 'Deze les heeft geen toegankelijke inhoudspagina’s.';
$string['nosavedsummary'] = 'Voor deze poging wordt geen overzicht bewaard, vanwege de bewaarmodus of de verstreken '
    . 'tijd.';
$string['noscormsources'] = 'Dit SCORM-pakket bevat geen leesbare lokale leereenheid.';
$string['nourlsources'] = 'Kies een statische, openbare HTTP- of HTTPS-URL.';
$string['nowikisources'] = 'Deze wiki heeft geen toegankelijke pagina’s.';
$string['objectives'] = 'Leerdoelen';
$string['officeemptyslides'] = 'Overgeslagen dia’s zonder leesbare tekst: {$a}.';
$string['officenotext'] = 'Dit bestand bevat geen leesbare tekst. Voeg tekst toe aan het document of aan een zichtbare '
    . 'dia.';
$string['officeslide'] = 'dia {$a}';
$string['officetoolarge'] = 'Dit Office-bestand overschrijdt een leeslimiet (20 MiB per bestand, 4 MiB per XML-onderdeel, '
    . '16 MiB XML in totaal of 10.000 archiefitems).';
$string['officeunreadable'] = 'Dit Word- of PowerPoint-bestand kan niet worden gelezen. Sla een onversleutelde kopie op als '
    . 'DOCX of PPTX en upload die opnieuw.';
$string['opensource'] = 'De bron openen';
$string['outcome_assisted'] = 'Begrip aangetoond met begeleiding van de coach.';
$string['outcome_independent'] = 'Begrip aangetoond zonder vervolgvraag.';
$string['outcome_notassessed'] = 'Begrip niet beoordeeld.';
$string['outcome_review'] = 'Begrip om verder te oefenen.';
$string['packagebudget'] = 'Dit pakket overschrijdt de leeslimiet voor pagina’s en tekstsporen.';
$string['packagecaptions'] = 'Ondertitels — {$a}';
$string['packagenocaptions'] = 'Dit medium heeft geen bruikbaar ondertitelspoor.';
$string['packagescormrestricted'] = 'De toegangsvoorwaarden van dit SCORM-pakket laten gebruik als bron niet toe.';
$string['packagescormtype'] = 'Alleen lokale SCORM 1.2-pakketten worden ondersteund.';
$string['packageunitunavailable'] = 'Deze eenheid bevat geen leesbare leertekst.';
$string['pdfencrypted'] = 'Dit PDF-bestand is beveiligd of versleuteld. Upload een niet-versleutelde kopie die u mag '
    . 'gebruiken.';
$string['pdfnotext'] = 'Er is geen bruikbare tekst gevonden in dit PDF-bestand. Pas bij een gescand document eerst '
    . 'optische tekenherkenning (OCR) toe en vervang daarna het bestand in de cursus.';
$string['pdfpage'] = 'pagina {$a}';
$string['pdfpagerepaired'] = 'Deze pagina bevat enkele niet-herkende tekens, aangeduid met �. Stuurtekens zijn '
    . 'vervangen door spaties. Controleer de tekst voordat u een vraag genereert.';
$string['pdftextrepaired'] = 'Enkele PDF-tekens konden niet worden gedecodeerd. De betrokken pagina’s zijn hieronder '
    . 'aangeduid. Onleesbare tekens zijn gemarkeerd met � en stuurtekens vervangen door '
    . 'spaties. Controleer deze pagina’s vóór de generatie. Gebruik een andere versie van het '
    . 'document als het verlies de betekenis verandert.';
$string['pdftoolarge'] = 'Dit PDF-bestand overschrijdt een leeslimiet: 5 MiB, 100 pagina’s of een te grote interne '
    . 'complexiteit. Splits of vereenvoudig het document en probeer het opnieuw. Er is geen '
    . 'gedeeltelijke tekst aanvaard.';
$string['pdfunavailable'] = 'Kies een lokaal PDF-, DOCX- of PPTX-bestand als hoofdbestand van deze bron. Externe '
    . 'bestandsaliassen worden niet ondersteund.';
$string['pdfunreadable'] = 'De tekst kon niet uit dit PDF-bestand worden gehaald. Het bestand is mogelijk beschadigd '
    . 'of gebruikt een niet-ondersteunde codering. Probeer het opnieuw te exporteren als PDF met '
    . 'een tekstlaag.';
$string['pluginadministration'] = 'AI Coach beheren';
$string['pluginname'] = 'AI Coach';
$string['preparation'] = 'Bronnen voorbereiden en een vraagvoorbeeld bekijken';
$string['preparationbusy'] = 'Er wordt al een andere wijziging in de voorbereiding opgeslagen. Probeer het opnieuw.';
$string['previewcontext'] = 'Geselecteerde fragmenten voor dit voorbeeld';
$string['previousexchanges'] = 'Eerdere uitwisselingen voor deze vraag';
$string['primarysource'] = 'Hoofdbron van de vraag';
$string['privacy:metadata:attempts'] = 'Pogingen, tellers, instellingen voor hervatten en optionele overzichten.';
$string['privacy:metadata:attempts:state'] = 'Eigenaar, configuratie, status, tijdstip, hervattingscontrole of '
    . 'overzicht van een poging. Tellers blijven bewaard nadat inhoud is '
    . 'gewist.';
$string['privacy:metadata:core_ai'] = 'Vraagvoorbeelden en gesprekken sturen de huidige gebruiker en context, '
    . 'leerdoelen, geselecteerde tekst en antwoorden van de lerende naar het '
    . 'ingebouwde AI-subsysteem. Dat bewaart de aanvaarding van het beleid en eigen '
    . 'logboeken, en beheert de export en verwijdering daarvan. De ingestelde '
    . 'provider hanteert eigen bewaartermijnen.';
$string['privacy:metadata:core_ai:contextid'] = 'De context-ID van de activiteit.';
$string['privacy:metadata:core_ai:generatedcontent'] = 'Het antwoord dat door de ingestelde AI-provider is '
    . 'gegenereerd.';
$string['privacy:metadata:core_ai:prompt'] = 'De instructie, leerdoelen, bronnen en, tijdens een sessie, de '
    . 'antwoorden van de lerende.';
$string['privacy:metadata:core_ai:userid'] = 'De ID van de gebruiker die de generatie aanvraagt.';
$string['privacy:metadata:core_message'] = 'Incidentmeldingen worden verwerkt door het berichtensysteem van Moodle. '
    . 'Ze bevatten de activiteit, stap, het aantal weigeringen en de reden, '
    . 'zonder identiteit van de lerende, antwoorden, citaten of brontekst.';
$string['privacy:metadata:core_message:fullmessage'] = 'Waarschuwing voor het onderwijsteam en de beheerders.';
$string['privacy:metadata:core_message:userto'] = 'Bevoegde ontvanger van de melding.';
$string['privacy:metadata:turns'] = 'Vragen en werkuitwisselingen, bewaard volgens de gekozen modus en duur.';
$string['privacy:metadata:turns:content'] = 'Verwijzing naar de poging, vraag, intern verwacht antwoord, antwoord van '
    . 'de lerende, coachfeedback, beoordeling, ondersteuning of '
    . 'verwerkingsstatus.';
$string['progression'] = 'Voortgang van de vragen';
$string['progression_adaptive'] = 'Adaptief';
$string['progression_constant'] = 'Constant';
$string['progression_help'] = 'Constant: alle hoofdvragen behouden de gekozen moeilijkheidsgraad. Van makkelijk naar moeilijk: de moeilijkheid neemt toe volgens de positie in de reeks, tot moeilijk bij de laatste vraag; een reeks van één vraag blijft makkelijk. Adaptief: twee opeenvolgende hoofdvragen die zonder vervolgvragen correct zijn beantwoord op hetzelfde niveau verhogen de moeilijkheid met één niveau; een onopgeloste vraag na de vervolgvragen verlaagt ze met één niveau. Een correct antwoord met hulp behoudt het niveau. Een niet-beoordeelde vraag behoudt het niveau en zet de reeks successen op nul. De moeilijkheid verandert alleen tussen hoofdvragen, nooit tijdens vervolgvragen.';
$string['progression_progressive'] = 'Van makkelijk naar moeilijk';
$string['purgehistory'] = 'Verlopen coachgesprekken en overzichten wissen';
$string['questioncontextbytes'] = 'Bronomvang per vraag';
$string['questioncontextbytes_desc'] = 'Limiet in UTF-8-bytes voor fragmenten en titels die worden verstuurd om een vraag te '
    . 'genereren. Instructies gebruiken een aanvullend budget. Dit is niet de tokenlimiet van het '
    . 'model.';
$string['questionposition'] = 'Vraag {$a->current} van {$a->total}';
$string['questionpreview'] = 'Vraagvoorbeeld';
$string['repeatedquestion'] = 'De AI heeft een eerdere vraag herhaald. Probeer het opnieuw om een nieuwe vraag aan te '
    . 'vragen.';
$string['reportcol_attemptno'] = 'Poging';
$string['reportcol_dialogue'] = 'Bewaard gesprek';
$string['reportcol_difficulty'] = 'Beginniveau';
$string['reportcol_explanation'] = 'Uitleg';
$string['reportcol_finished'] = 'Beëindigd';
$string['reportcol_historymode'] = 'Bewaring';
$string['reportcol_languagelevels'] = 'Taalprofiel van de coach';
$string['reportcol_outcome'] = 'Resultaat';
$string['reportcol_participant'] = 'Deelnemer';
$string['reportcol_position'] = 'Vraagnummer';
$string['reportcol_progress'] = 'Afgeronde / geplande vragen';
$string['reportcol_progression'] = 'Vraagprogressie';
$string['reportcol_question'] = 'Vraag';
$string['reportcol_questiondifficulty'] = 'Moeilijkheidsgraad van de vraag';
$string['reportcol_reflection'] = 'Feedback van de coach';
$string['reportcol_started'] = 'Gestart';
$string['reportcol_status'] = 'Status';
$string['reportcol_userid'] = 'Gebruikers-ID';
$string['reportdetails'] = 'Resultaten bekijken';
$string['reportempty'] = 'Geen toegankelijke pogingen in deze activiteit.';
$string['reportexport'] = 'Exporteren als CSV';
$string['reportnocontent'] = 'De inhoud van deze poging is niet bewaard of de bewaartermijn is verstreken. Alleen '
    . 'algemene informatie blijft beschikbaar.';
$string['reportnotice'] = 'Formatieve resultaten van toegankelijke pogingen. De instellingen zijn tijdens de poging '
    . 'vastgelegd. Meerdere profielen of oude niveaus kunnen verschijnen als de instelling '
    . 'tijdens het gesprek veranderde. Historische niveaus behouden hun oorspronkelijke naam; '
    . 'niet-geregistreerde waarden blijven onbekend.';
$string['reportoverview'] = 'Terug naar de resultaten';
$string['reportunknown'] = 'Niet geregistreerd';
$string['restorenotready'] = 'Deze coach wordt voorbereid. Uw docent moet de bronnen controleren voordat u de coach kunt gebruiken.';
$string['restoresourcesreview'] = 'Sommige bronnen konden na het terugzetten niet opnieuw worden gekoppeld. Controleer de selectie hieronder, kies zo nodig vervangende bronnen en sla de selectie op om de coach opnieuw beschikbaar te maken. De ontbrekende bronnen staan hieronder.';
$string['restoreunknownsource'] = 'Niet-beschikbare bron (naam onbekend)';
$string['results'] = 'Resultaten';
$string['resultsviewnotice'] = 'Je bekijkt de resultaten in de alleen-lezenmodus.';
$string['resumeattempt'] = 'Mijn poging hervatten';
$string['retentiondays'] = 'Bewaartermijn voor sessiegegevens (dagen)';
$string['retentiondays_help'] = 'Werkgegevens maken het hervatten van een poging mogelijk en vervallen na dit aantal '
    . 'dagen zonder uitwisseling. Na afloop bewaart de gekozen modus geen gesprek, alleen '
    . 'het overzicht of het volledige gesprek gedurende deze termijn. Pogingstellers '
    . 'blijven bewaard om de limieten te handhaven. Voor de ingebouwde AI-logboeken gelden '
    . 'eigen bewaartermijnen.';
$string['retrycoaching'] = 'Mijn antwoord opnieuw laten analyseren';
$string['savedobjectives'] = 'Opgeslagen leerdoelen:';
$string['savesources'] = 'Opslaan en de informatiebron bekijken';
$string['scaffoldnotice'] = 'Bereid bronnen en doelen voor en open daarna het socratische gesprek. De voortgang kan constant, van makkelijk naar moeilijk of adaptief zijn.';
$string['selectionhelp'] = 'Selecteer maximaal 20 bronnen. Geselecteerde velden uit dezelfde databank tellen samen als één bron. '
    . 'Elk ander geselecteerd item telt afzonderlijk. Bestandsbronnen '
    . 'ondersteunen PDF, DOCX en PPTX. Een PDF mag maximaal 5 MiB en 100 pagina’s tellen. Voor '
    . 'gescande PDF’s is OCR nodig.';
$string['selectsources'] = 'Selecteer ten minste één beschikbare cursusbron.';
$string['sendanswer'] = 'Mijn antwoord verzenden';
$string['sessionbusy'] = 'Er loopt al een bewerking voor uw coach. Wacht en laad daarna de pagina opnieuw.';
$string['sessionchanged'] = 'Bronnen, toegang of instellingen zijn gewijzigd. Beëindig deze poging en begin daarna '
    . 'opnieuw met de bijgewerkte voorbereiding.';
$string['sessioninterrupted'] = 'De sessie eindigt hier voorlopig. Het overzicht behandelt alleen de besproken '
    . 'vragen. Deze onderbreking vermindert uw toegestane aantal pogingen niet.';
$string['socraticnotice'] = 'De coach helpt u uw antwoord op te bouwen: telkens één vraag, gevolgd door een analyse '
    . 'van uw redenering. Op basis van uw antwoord kiest de coach voor verdieping, '
    . 'herformulering, een hint of de volgende stap. Maximaal aantal vervolgvragen per '
    . 'beginvraag: {$a}.'
    . ' U kunt om verduidelijking of een voorbeeld van de context vragen zonder een vervolgvraag te verbruiken.';
$string['sourcebytesoption'] = '{$a} bytes';
$string['sourcecontextnotice'] = 'De bronnen blijven volledig. Per vraag kiest de coach een hoofdfragment en context, tot {$a} '
    . 'bytes. Minder gebruikte documenten en fragmenten krijgen voorrang, rekening houdend met de '
    . 'leerdoelen. Een korte poging behandelt niet noodzakelijk elk begrip.';
$string['sourcecontexttoolarge'] = 'Een fragment past niet binnen de toegestane vraagcontext. Vraag de beheerder de '
    . 'broninstellingen te controleren.';
$string['sourceexcerpt'] = 'Fragment {$a}';
$string['sourcehtmltoolarge'] = 'Deze bron overschrijdt de leeslimiet van {$a} bytes HTML. Verdeel de tekst over meerdere cursusbronnen.';
$string['sourceinventory'] = 'Overzicht van cursusbronnen';
$string['sourcequotation'] = 'Geverifieerd citaat uit de bron';
$string['sourcerecord'] = 'Record {$a}';
$string['sourcestealth'] = 'Beschikbaar maar niet getoond op de cursuspagina';
$string['sourcetoolarge'] = 'De inhoud overschrijdt een limiet voor bronvoorbereiding. Selecteer minder bronnen of '
    . 'controleer de plugininstellingen.';
$string['sourceunavailable'] = 'Een geselecteerde bron wordt niet ondersteund, is ontoegankelijk of behoort niet meer '
    . 'tot deze cursus. Controleer de selectie.';
$string['stalesession'] = 'Deze actie is al verwerkt of de sessie is gewijzigd. Laad de pagina opnieuw om de huidige '
    . 'stap te hervatten.';
$string['stalesources'] = 'De bronnen of instellingen zijn gewijzigd sinds uw controle. Controleer de bijgewerkte '
    . 'tekst voordat u een vraag genereert.';
$string['startattempt'] = 'Een poging starten';
$string['status'] = 'Status';
$string['status_abandoned'] = 'Gestopt';
$string['status_active'] = 'Bezig';
$string['status_completed'] = 'Voltooid';
$string['status_expired'] = 'Verlopen';
$string['status_interrupted'] = 'Onderbroken';
$string['summarynotice'] = 'Dit formatieve overzicht behandelt alleen de besproken vragen. Slagen met hulp blijft '
    . 'onderscheiden van slagen zonder vervolgvragen. Het is geen certificering.';
$string['teacherreview'] = 'Voorbeeld voor de leraar: controleer de vraag en het verwachte antwoord. Een '
    . 'overeenkomend citaat bevestigt de bron, niet de didactische juistheid. Er heeft geen '
    . 'beoordeling van een lerende plaatsgevonden.';
$string['teachingapplied'] = 'Volgende vraag: {$a->change} ({$a->current}/3 → {$a->next}/3) · Opbouw: {$a->mode}';
$string['teachingchangedown'] = 'lager niveau';
$string['teachingchangesame'] = 'zelfde niveau';
$string['teachingchangeup'] = 'hoger niveau';
$string['teachingend'] = 'Poging beëindigd: geen volgende vraag.';
$string['teachingmarkers'] = 'Didactische indicatoren tonen';
$string['teachingmarkers_help'] = 'Toont de moeilijkheid en het taalprofiel van elke vraag, gevolgd door het geplande of '
    . 'toegepaste niveau van de volgende vraag. Alleen leraren en beheerders met het recht om '
    . 'resultaten te bekijken zien deze indicatoren. De instelling geldt vanaf de volgende weergave en '
    . 'verandert de dialoog of beoordeling niet.';
$string['teachingplanned'] = 'Volgende vraag gepland: {$a->change} ({$a->current}/3 → {$a->next}/3) · Opbouw: {$a->mode}';
$string['teachingquestion'] = 'Moeilijkheid: {$a->difficulty} · Taal: {$a->language}';
$string['toomanysources'] = 'Selecteer maximaal 20 bronnen.';
$string['type'] = 'Type';
$string['unsupported'] = 'Deze inhoud wordt niet ondersteund';
$string['urlauthrequired'] = 'Deze pagina beperkt de toegang of vereist aanmelding.';
$string['urltoolarge'] = 'De download via deze URL is groter dan 5 MiB.';
$string['urlunavailable'] = 'AI Coach kan op dit adres geen openbare HTML-pagina of PDF-, DOCX- of PPTX-document lezen.';
$string['workingretention'] = 'Uitwisselingen die nodig zijn om te hervatten worden tijdelijk bewaard, tot maximaal '
    . '{$a} dagen zonder uitwisseling. Na afloop geldt de bewaarmodus van de activiteit. '
    . 'Aanvragen aan de provider en logboeken vallen onder het AI-beleid van Moodle.';
$string['youranswer'] = 'Uw antwoord';
