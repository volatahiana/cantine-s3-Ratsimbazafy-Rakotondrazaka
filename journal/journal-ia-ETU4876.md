# Journal IA : ETU4876

> Brouillon basé sur cette séance du 2026-12-18. Relire et compléter le nom ainsi que le hash après commit.

- **Nom et prénom** : À compléter
- **Numéro d'étudiant** : ETU4876

## Usages de l'IA

| N° | Date | Outil | Demande (résumé) | Réponse : gardée, modifiée ou rejetée (pourquoi) | Vérification faite | Hash du commit |
|---|---|---|---|---|---|---|
| 1 | 2026-12-18 | Copilot, assistant IA dans VS Code | Explications sur R1 à R4, les dates PHP, `COALESCE`, et les contrôles des formulaires | Explications utilisées; les propositions ont été simplifiées au fil des questions pour mieux comprendre le code | Comparaison avec `ENONCE.md` et lecture du code de la route | Sans commit |
| 2 | 2026-12-18 | Copilot, assistant IA dans VS Code | Compléter et corriger le chemin de succès de `POST /reserver` | Correction appliquée : insertion préparée avec montant 0 et rendu de confirmation; le code reste à relire et committer | `php -l public/index.php`; tests HTTP N1-01 à N1-24 sur une copie isolée : 24/24 conformes; vérification qu'un succès insère une ligne et qu'un refus n'en insère pas | À renseigner après commit |
| 3 | 2026-12-18 | Copilot, assistant IA dans VS Code | Exécuter les jeux d'essai du niveau 2 et vérifier les résultats | Résultat utilisé pour distinguer le calcul tarifaire seul de son intégration à la route; aucune modification R5-R8 faite dans cette étape | N2-01 à N2-09 : calculs unitaires corrects, mais montants enregistrés à 0 dans la route; N2-10 à N2-19 : route d'annulation sans traitement R8 | Sans commit |

## Bilan personnel

- **Réponse de l'IA incomplète** : les demandes valides échouaient d'abord en HTTP 500, car le chemin de succès n'était pas terminé. Les essais N1 ont révélé l'incomplétude; l'insertion et le rendu ont ensuite été ajoutés.
- **Partie du code à expliquer sans aide** : à valider personnellement avant la remise, notamment le calcul de disponibilité R4 et la requête SQL qui exclut les réservations annulées.
