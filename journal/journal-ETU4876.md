# Journal de travail : ETU4876

> Les tâches et hashes ci-dessous sont relevés dans l'historique Git. Les tests de la suite N1 ont été exécutés avec l'assistant sur le worktree actuel, qui contient une correction non commitée du chemin de succès. Rejouer les cas soi-même avant la remise.

- **Nom et prénom** : À compléter
- **Numéro d'étudiant** : ETU4876
- **Rôle dans le binôme** : A (à confirmer)
- **Dépôt** : https://github.com/volatahiana/cantine-s3-Ratsimbazafy-Rakotondrazaka
- **Binôme** : ETU4706 (nom complet à confirmer)

## Journal des tâches

| Date | Tâche | Hash du commit | Jeux d'essai vérifiés (numéros) | Relecture croisée (qui a relu, remarque) |
|---|---|---|---|---|
| 2026-12-18 | Initialisation : commit du projet de départ | `02755c4` | Mise en route à confirmer | À compléter par le binôme |
| 2026-12-18 | R1 : premières validations de la réservation | `285cbb8` | N1-01 à N1-09 : conformes sur le worktree actuel | À compléter par le binôme |
| 2026-12-18 | R1 : modification/correction | `992ec72` | N1-01 à N1-09 : conformes sur le worktree actuel | À compléter par le binôme |
| 2026-12-18 | R2 : validation des dates et de la durée | `8298922` | N1-10 à N1-14 : conformes sur le worktree actuel | À compléter par le binôme |
| 2026-12-18 | R3 : délai minimal de préparation | `1124f6b` | N1-15 à N1-17 : conformes sur le worktree actuel | À compléter par le binôme |
| 2026-12-18 | R4 : disponibilité quotidienne | `b810db9` (local, non poussé) | N1-18 à N1-24 : conformes sur le worktree actuel | À compléter par le binôme |
| 2026-12-18 | Correction du chemin de succès : insertion avec montant 0 et rendu de confirmation | À committer | N1-01 à N1-24 : 24/24 conformes en copie isolée | Relecture croisée à faire |

## Vérification des jeux d'essai

- **N1-01 à N1-24** : 24/24 résultats conformes sur une copie isolée de la base de démonstration. Les réservations acceptées sont enregistrées avec `montant = 0`; les refusées ne sont pas insérées.
- Les tests ci-dessus ont été exécutés par l'assistant le 2026-12-18 sur le worktree courant. Le correctif du chemin de succès n'a pas encore de hash; les hashes R1 à R4 ci-dessus ne représentent donc pas exactement cette version testée.

## Difficultés rencontrées

Lors des premiers essais, les demandes valides finissaient en erreur HTTP 500 parce que le chemin de succès ne faisait ni insertion ni rendu complet. La route a ensuite été complétée avec une requête préparée et le rendu de confirmation.

## Apprentissages

À reformuler avec tes propres mots avant la remise : R2 contrôle l'existence et la durée inclusive des dates; R3 compare le début à la date du jour fournie; R4 additionne, pour chaque jour, les couverts des seules réservations confirmées.

## État de publication

Au moment de la vérification, `b810db9` et le commit de fusion local `c262f7d` n'étaient pas poussés sur GitHub. Le correctif du chemin de succès et ce journal sont également non commités. Le dépôt distant contient le commit R4 de ETU4706 (`c4158f6`).
