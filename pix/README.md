# Icône Coach IA

Robot souriant dans une bulle de dialogue, dérivé de la version simplifiée retenue dans le commit
[`15f301d9b51d44c27a420e8ad9f61015c8d486d5`](https://github.com/edunover/moodle-mod_aicoach/commit/15f301d9b51d44c27a420e8ad9f61015c8d486d5).

La 0.3.9 reprenait le SVG avec ses aplats blancs. Le filtre de couleur appliqué par Moodle aux icônes
recolorait aussi ces aplats : la bulle devenait pleine et les yeux et le sourire disparaissaient.
La 0.4.0 remplace ces aplats par de la transparence (contour sans fond et tracé composé à évidements).
La silhouette reste celle du logo sélectionné. Une purge des caches ne pouvait pas corriger ce défaut du dessin.

`icon.svg` et `monologo.svg` sont identiques pour les deux noms d’asset utilisés par Moodle.
La couleur dans le cours est choisie par le thème ; l’avatar du chat utilise une version blanche par filtre CSS.
Les détails restent transparents dans les deux cas. Aucun filtre global du thème n’est désactivé.

SVG autonome, grille 64 × 64, sans police, script, masque externe ou ressource distante.
Le test navigateur `icon.spec.cjs` vérifie que les yeux, le sourire et l’intérieur de la bulle restent transparents,
y compris après un filtre de recoloration de type Moodle.
