# Sources volumineuses — préparation 0.4.4-dev

Le plafond de 40 000 octets de corpus et de 100 passages était un choix du plugin. Cette version sépare le volume du cours préparé du contexte envoyé au fournisseur IA. Aucune migration de données ni dépendance supplémentaire n’est nécessaire.

## Réglages administrateur

Administration du site → Plugins → Modules d’activité → Coach IA.

| Réglage | Valeur initiale | Choix disponibles |
| --- | ---: | --- |
| Volume maximal des sources préparées | 500 000 octets | 40 000, 100 000, 500 000, 1 000 000, 2 000 000 |
| Nombre maximal de passages indexés | 1 000 | 100, 500, 1 000, 2 000 |
| Volume des sources envoyé pour une question | 16 000 octets | 16 000, 24 000, 32 000 |

Ces valeurs comptent des **octets JSON UTF-8**, pas des caractères ni des jetons. Le premier volume inclut les métadonnées conservées dans le corpus ; le troisième inclut seulement les identifiants, titres et textes transmis au fournisseur. Le prompt complet reste plafonné à 60 000 octets, instructions et dialogue compris. Cela ne garantit pas la compatibilité avec la fenêtre de contexte de tous les modèles possibles.

Les réglages s’appliquent aux prochaines requêtes, y compris dans les activités existantes. Diminuer le plafond du corpus ou des passages peut bloquer une sélection déjà enregistrée : vérifier les activités concernées avant de le faire. Changer seulement le budget par question ne change pas l’empreinte des sources et n’invalide pas une tentative en cours.

Les limites de lecture restent distinctes : 20 ressources sélectionnées, 5 Mio et 100 pages physiques par PDF, 1 000 000 octets de contenu HTML brut par Page ou chapitre de Livre. Le bornage de décompression PDF reste actif. Un PDF scanné nécessite toujours un OCR préalable.

## Ce que voit l’enseignant

La préparation affiche le volume total et le nombre de passages indexés, avec leurs plafonds. Elle conserve l’accès au texte complet de chaque source. Une zone repliable montre les extraits retenus pour la prévisualisation et identifie la source principale de la question.

En cas de dépassement, le message indique la mesure observée et la limite du site. Le texte n’est pas tronqué silencieusement. Le nombre indiqué lors d’un rejet correspond au cumul au moment où le plafond est franchi ; le traitement s’arrête alors, sans parcourir les documents restants.

## Sélection pour chaque question

Le plugin découpe localement les longs passages en extraits de 4 000 octets maximum. Il privilégie une fin de paragraphe ou un espace lorsqu’il en trouve dans la seconde moitié de l’extrait. Il conserve chaque octet du texte, sans reformulation ni chevauchement. Les textes qui grossissent fortement à l’encodage JSON peuvent être découpés plus finement.

Pour choisir la source principale, il privilégie successivement les documents les moins utilisés dans la tentative, leurs extraits les moins utilisés, puis les mots des objectifs présents dans le titre et le texte. Les chapitres d’un Livre et les pages d’un PDF sont regroupés par ressource Moodle. Cette recherche lexicale reconnaît les mots en FR/NL/EN ; elle ne traduit pas les objectifs et n’effectue pas de recherche sémantique.

Le contexte inclut ensuite des extraits proches, dans la limite du budget. La question et son corrigé doivent être fondés sur l’extrait principal. Le serveur refuse une autre référence, même si elle est présente comme contexte. La citation doit toujours correspondre au texte effectivement transmis. Le contrôle d’une citation ne prouve pas, à lui seul, la qualité pédagogique de la question.

La rotation s’appuie uniquement sur les questions acceptées. Les remplacements automatiques existants essaient d’autres candidats, au maximum trois appels au total. L’analyse d’une réponse conserve l’extrait principal de sa question. Le découpage et la recherche ne déclenchent aucun appel IA supplémentaire.

Cette répartition favorise la diversité des documents. Une tentative courte ne couvre pas nécessairement toutes les notions ni tous les passages d’un cours volumineux. Le modèle reste responsable de formuler une question pertinente pour les objectifs.

## Reprise et droits

Le corpus original, son ordre et ses empreintes sont conservés. Les anciens identifiants de sources continuent à fonctionner dans les tentatives déjà ouvertes ; leurs analyses gardent leur ancien contexte complet. Les nouvelles questions utilisent des identifiants d’extraits stables et versionnés.

Les sources et permissions sont relues pour l’utilisateur courant, sans index partagé entre utilisateurs. Les changements de contenu ou d’accès pendant un appel IA invalident son résultat. La prévisualisation enseignant vérifie désormais aussi son empreinte au retour du fournisseur. Les URL Moodle sont fournies par le serveur et ne figurent pas dans les données des sources envoyées au modèle.

## Tests ajoutés et adaptés

Les appels IA des tests sont simulés. Ces tests vérifient les contrats et les transitions ; ils ne mesurent pas la pertinence pédagogique d’un modèle réel.

| Test | Entrées principales | Résultat attendu |
| --- | --- | --- |
| `test_limits_and_invalid_settings` | Chaque valeur autorisée ; valeurs invalides ; 500 000/500 001 octets ; 1 000/1 001 passages | Choix respectés, repli vers la valeur initiale si invalide, dépassements explicités |
| `test_chunks_preserve_all_bytes_and_links` | Texte accentué avec emoji et retours à la ligne ; long mot ; URL et révision | Reconstruction identique, UTF-8 valide, extraits ≤ 4 000 octets, références stables, anciennes références résolues |
| `test_bounded_payload_and_complete_corpus` | Corpus d’environ 150 ko ; budgets 16/24/32 ko | Texte original intact, JSON transmis sous le budget, absence d’URL privée |
| `test_objective_relevance_and_document_rotation` | Deux documents, trois passages, objectif « cron » | Ordre `cm1ch2`, `cm2`, `cm1ch1` ; remplacement sur un autre candidat |
| `test_json_expansion_and_index_count_limit` | Caractères de contrôle, titre accentué ; 400 001 caractères sans espace, plafond de 100 passages | JSON borné, aucun octet perdu ; rejet des 101 extraits |
| `test_large_page_and_exact_corpus_boundary` | Page de 60 000 caractères ; corpus JSON exactement à 40 000 puis 40 001 octets | Page acceptée au plafond initial ; seuil exact accepté, octet supplémentaire refusé avec décompte exact |
| `test_oversized_source` | Page de 500 001 caractères | Rejet au plafond initial avec volume mesuré, métadonnées comprises |
| `test_large_textual_pdf_is_not_truncated` | PDF textuel dépassant 40 000 octets | Texte complet extrait |
| `test_text_limit` | PDF contenant 500 001 caractères | Rejet explicite du volume excessif |
| `test_large_preview_sends_bounded_excerpts` | Page d’environ 100 ko ; réponse citant l’extrait principal | Préparation complète, contexte ≤ 16 ko, question acceptée, lien Moodle conservé |
| `test_preview_rechecks_sources_after_provider` | Modification de la Page pendant l’appel simulé | Résultat refusé avant affichage |
| `test_large_corpus_session_and_document_rotation` | Grande Page et seconde Page ; question, réponse, question suivante | Trois appels, contexte borné, compteur 2, rotation vers l’autre document, références persistées |
| `test_question_rejects_unsent_and_wrong_primary_sources` | Citation exacte dans une source non envoyée, puis dans un extrait secondaire | Deux réponses refusées malgré la citation exacte |
| `test_legacy_source_reference_survives_context_change` | Tentative portant un ancien identifiant ; budget passé à 32 ko | Empreinte identique, reprise, analyse dans le contexte historique, réussite sans assistance |

## Essai manuel conseillé

1. Installer le ZIP sur l’instance de test et purger les caches Moodle.
2. Sélectionner un PDF textuel dont le texte dépasse 40 000 octets, puis une autre ressource. Vérifier les volumes affichés, le texte complet et les extraits de prévisualisation.
3. Commencer une tentative et passer plusieurs questions. Vérifier la diversité des ressources citées, les liens et l’absence de changement de notion au milieu d’une question.
4. Reprendre une tentative ouverte avant la mise à jour. Vérifier qu’une réponse peut être envoyée et analysée.
5. Sur une activité de test, réduire le plafond administrateur à 40 000 octets : le rejet doit donner les mesures et le plafond. Rétablir ensuite 500 000 octets.
6. Essayer des objectifs dans une autre langue que les documents : contrôler manuellement la pertinence, car la sélection lexicale ne traduit pas les mots-clés.
