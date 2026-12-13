# Planning du projet — Serena (partie tablettes)

À recopier dans Trello : une liste par colonne « À faire / En cours / Terminé »,
une carte par tâche. Remplacez A, B, C par les prénoms de l'équipe.

| # | Tâche | Qui | Estimation | Dépend de |
|---|---|---|---|---|
| 1 | Lire les consignes, découper le projet, créer le Trello | A + B + C | 1 h | — |
| 2 | Compléter la base : tables `commandes`, `bons_cuisine`, `lignes_commande`, `paiements` | A | 2 h | 1 |
| 3 | Données d'exemple (carte + historique fictif) | A | 1 h | 2 |
| 4 | API : connexion MySQL + CORS | B | 2 h | 2 |
| 5 | API : lecture de la carte et des menus (`/carte`) | B | 2 h | 4 |
| 6 | API : tables et commandes, ajout à une commande existante | B | 4 h | 5 |
| 7 | API : vérification des menus (produits autorisés, quantités) | B | 2 h | 6 |
| 8 | API : cuisine (bons, bouton prêt) et notifications | A | 2 h | 6 |
| 9 | API : addition et paiement | A | 2 h | 6 |
| 10 | Tablette serveur : tables + carte + panier | C | 5 h | 5 |
| 11 | Tablette serveur : composition des menus | C | 3 h | 10 |
| 12 | Tablette serveur : envoi en cuisine, « déjà commandé » | C | 2 h | 6, 10 |
| 13 | Tablette serveur : « ! » sur la table quand les plats sont prêts | C | 2 h | 8 |
| 14 | Tablette serveur : bouton Payer | C | 1 h | 9 |
| 15 | Relier l'administration (mêmes réglages MySQL, liens vers les applis) | A | 1 h | 4 |
| 15b | Écran cuisine : petit tableau par commande, bouton Prêt | A | 2 h | 8 |
| 16 | Tests complets (commande → cuisine → notification → paiement) | A + B + C | 3 h | 12–15 |
| 17 | Test sur de vraies tablettes en Wi-Fi | B | 1 h | 16 |
| 18 | README pour le client | A + B + C | 2 h | 16 |
| 19 | Nettoyage du dépôt git, rendu | B | 1 h | 18 |

**Total estimé : ≈ 46 h** (≈ 15 h par personne), plus une marge de 20 % pour la mise en commun.

Mise en commun du code : au minimum une fois par jour (`git pull` puis `git push`), pas seulement à la fin.
