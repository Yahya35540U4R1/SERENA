# 🏖️ Serena — Commandes

La commande est prise sur la tablette (page Commande), elle arrive tout de suite en cuisine,
le cuisinier prévient la page Commande quand c'est prêt, et l'addition se calcule toute seule.
La direction modifie la carte dans l'interface administrateur.

## Les applications

| Application | Dossier | Comment l'ouvrir |
|---|---|---|
| Administration (direction) | `admin/` | http://localhost:8888/SERENA/admin/public/ |
| Commande et paiement | `Front-Commande/` | http://localhost:8888/SERENA/commande/ (ou http://localhost:5001) |
| Cuisine | `Front-Cuisine/` | http://localhost:8888/SERENA/cuisine/ (ou http://localhost:5002) |
| API (le lien avec la base) | `back/` | http://localhost:8000/docs |

Toutes utilisent **la même base MySQL `serena`** : un plat ajouté dans l'administration
apparaît tout de suite sur la tablette.

## Prérequis

- MAMP (ou XAMPP) pour MySQL et PHP
- Python 3.10 ou plus récent

## Installation (une seule fois)

1. Démarrez MAMP, ouvrez phpMyAdmin et importez `BDD/serena.sql`.
   Il crée la base, les 5 catégories et le compte de la direction : **admin** / **Serena 2026**
2. Dans l'administration, ajoutez vos produits et vos menus.
3. Installez les outils Python :
   ```
   python3 -m pip install fastapi uvicorn pymysql cryptography flask requests
   ```
4. Avec XAMPP au lieu de MAMP : dans `back/main.py`, fonction `requete`, mettez `port=3306` et `password=""`.

## Lancement

Démarrez MAMP, puis ouvrez **3 terminaux** dans le dossier `Serena` (un par programme) :

```
cd back
uvicorn main:app --reload
```
```
cd Front-Commande
python3 app.py
```
```
cd Front-Cuisine
python3 app.py
```

Ensuite ouvrez **http://localhost:8888/SERENA/commande/** et **http://localhost:8888/SERENA/cuisine/**
(ou directement http://localhost:5001 et http://localhost:5002).

**Passer par MAMP (port 8888)** : `SERENA` est un raccourci dans `/Applications/MAMP/htdocs` vers ce dossier,
et la fin de `/Applications/MAMP/conf/apache/httpd.conf` transmet `/SERENA/commande/` et `/SERENA/cuisine/`
aux applications Flask (modules `proxy` et `proxy_http` activés). MAMP doit avoir l'accès complet au disque
(Réglages Système → Confidentialité et sécurité) pour lire ce dossier dans Documents.
Pour tout arrêter : **Ctrl + C** dans chaque terminal.

**Comment la commande et la cuisine communiquent** : elles ne se parlent pas directement.
Toutes les deux demandent tout à la même API (`back/main.py`), qui lit et écrit dans la base :

```
Commande (Flask) --Valider--> API FastAPI --> base MySQL <-- API FastAPI <--lire / Prêt-- Cuisine (Flask)
```

## Mode d'emploi

**Commande**
1. Touchez un numéro de table.
2. Touchez les plats ou un menu : ils s'ajoutent dans « À envoyer » (✕ pour en retirer un).
   Pour un menu, choisissez un plat (obligatoire), puis un dessert et une boisson si le client en veut.
3. **Valider** : les plats partent en cuisine et restent affichés dans « Commandé ».
   Tant que la table n'a pas payé, on peut ajouter d'autres plats.
4. Quand la cuisine a fini, un **!** orange apparaît en face des plats.
5. **Payer** : le total est enregistré, tout est effacé et la table est libre.

Les pages se mettent à jour toutes seules toutes les 5 secondes.

**Cuisinier** : chaque table a son tableau avec les plats à préparer.
**Prêt** les fait disparaître et met le **!** sur la page Commande.

## Outils utilisés

- **MySQL** : la base de données, partagée avec l'administration.
- **PHP** : l'administration (première partie du projet).
- **Python + FastAPI** : l'API. Très peu de code, et une documentation automatique (`/docs`).
- **Flask** (Python) : les deux applications, Commande et Cuisine, sans JavaScript. Elles demandent tout à l'API
  avec `requests` et affichent les pages en HTML. Rien à installer sur les tablettes, un navigateur suffit.

## Problèmes rencontrés

- **CORS** : le navigateur bloquait les appels des pages vers l'API. Réglé dans `back/main.py` (`app.add_middleware`).
- **Réglages MySQL** différents entre MAMP et XAMPP (port et mot de passe).
- **Accents mal affichés** (« PÃ¢tes ») : réglé avec `SET NAMES utf8mb4` dans `serena.sql` et `charset="utf8mb4"` dans l'API.

## Où se trouve quoi dans le code

| Fonctionnalité | Application | API (`back/main.py`) |
|---|---|---|
| Tables, carte, « Commandé », « ! » et total | `Front-Commande/app.py` → `accueil()` | `carte()` → `GET /carte`, `plats_de_la_table()` → `GET /tables/{numero}` |
| Ajouter / retirer un produit | `Front-Commande/app.py` → `ajouter()`, `retirer()` | — (le panier reste sur la tablette) |
| Composer un menu | `Front-Commande/app.py` → `menu()` | `carte()` → `GET /carte` |
| Valider | `Front-Commande/app.py` → `valider()` | `commander()` → `POST /commandes` |
| Payer | `Front-Commande/app.py` → `payer()` | `payer()` → `POST /tables/{numero}/payer` |
| Plats à préparer | `Front-Cuisine/app.py` → `accueil()` | `cuisine()` → `GET /cuisine` |
| Prêt | `Front-Cuisine/app.py` → `pret()` | `pret()` → `POST /cuisine/{numero}/pret` |

**Base de données** (`BDD/serena.sql`) :
- la carte : `categories`, `produits`, `menus`, `menu_produits`, `menu_categories`, `administrateurs`
- le service : `commandes` (une par table ; au paiement on y garde le total), `lignes_commande`
  (chaque plat commandé : en cuisine puis prêt).
