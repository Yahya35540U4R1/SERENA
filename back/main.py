from datetime import datetime

import pymysql
from fastapi import FastAPI
from fastapi.middleware.cors import CORSMiddleware

app = FastAPI()

app.add_middleware(CORSMiddleware, allow_origins=["*"], allow_methods=["*"], allow_headers=["*"])


def journal(message):
    print(datetime.now().strftime("%H:%M:%S"), "|", message, flush=True)


def requete(sql, valeurs=()):
    connexion = pymysql.connect(host="localhost", port=8889, user="root", password="root",
                                database="serena", charset="utf8mb4",
                                cursorclass=pymysql.cursors.DictCursor)
    curseur = connexion.cursor()
    curseur.execute(sql, valeurs)
    connexion.commit()
    connexion.close()
    if sql.startswith("INSERT"):
        return curseur.lastrowid
    return curseur.fetchall()


@app.get("/")
def accueil():
    return {"message": "L'API Serena marche",
            "commande": "http://localhost:5001",
            "cuisine": "http://localhost:5002",
            "documentation": "http://localhost:8000/docs"}


@app.get("/carte")
def carte():
    categories = requete("SELECT * FROM categories")
    for categorie in categories:
        categorie["produits"] = requete("SELECT * FROM produits WHERE categorie_id = %s", (categorie["id"],))

    menus = requete("SELECT * FROM menus")
    for menu in menus:
        menu["produits"] = requete("""SELECT produits.id, produits.nom, categories.nom AS categorie
                                      FROM menu_produits
                                      JOIN produits ON produits.id = menu_produits.produit_id
                                      JOIN categories ON categories.id = produits.categorie_id
                                      WHERE menu_produits.menu_id = %s
                                      ORDER BY categories.id""", (menu["id"],))
    return {"categories": categories, "menus": menus}


@app.get("/tables/{numero}")
def plats_de_la_table(numero: int):
    return requete("""SELECT lignes_commande.* FROM lignes_commande
                      JOIN commandes ON commandes.id = lignes_commande.commande_id
                      WHERE commandes.numero_table = %s AND commandes.payee = 0""", (numero,))


@app.post("/commandes")
def commander(commande: dict):
    if len(commande["lignes"]) == 0:
        return {"message": "Rien à envoyer"}

    ouverte = requete("SELECT id FROM commandes WHERE numero_table = %s AND payee = 0", (commande["table"],))
    if ouverte:
        commande_id = ouverte[0]["id"]
    else:
        commande_id = requete("INSERT INTO commandes (numero_table) VALUES (%s)", (commande["table"],))

    for ligne in commande["lignes"]:
        if "menu_id" in ligne:
            prix = requete("SELECT prix FROM menus WHERE id = %s", (ligne["menu_id"],))[0]["prix"]
        else:
            prix = requete("SELECT prix FROM produits WHERE id = %s", (ligne["produit_id"],))[0]["prix"]
        requete("INSERT INTO lignes_commande (commande_id, nom, prix, quantite) VALUES (%s, %s, %s, %s)",
                (commande_id, ligne["nom"], prix, ligne["quantite"]))
        journal(f"Table {commande['table']} : {ligne['quantite']} × {ligne['nom']} à {prix} € enregistré (commande n°{commande_id}), statut en_cuisine")
    return {"message": "Commande envoyée en cuisine"}


@app.post("/tables/{numero}/payer")
def payer(numero: int):
    requete("""UPDATE commandes
               SET payee = 1,
                   total = (SELECT SUM(prix * quantite) FROM lignes_commande WHERE commande_id = commandes.id)
               WHERE numero_table = %s AND payee = 0""", (numero,))
    total = requete("SELECT total FROM commandes WHERE numero_table = %s AND payee = 1 ORDER BY id DESC LIMIT 1", (numero,))
    journal(f"Table {numero} : commande payée, total enregistré {total[0]['total'] if total else 0} €")
    return {"message": "Payé"}


@app.get("/cuisine")
def cuisine():
    plats = requete("""SELECT lignes_commande.nom, lignes_commande.quantite, commandes.numero_table
                       FROM lignes_commande
                       JOIN commandes ON commandes.id = lignes_commande.commande_id
                       WHERE lignes_commande.statut = 'en_cuisine' AND commandes.payee = 0""")
    tables = {}
    for plat in plats:
        tables.setdefault(plat["numero_table"], []).append(plat)
    return tables


@app.post("/cuisine/{numero}/pret")
def pret(numero: int):
    requete("""UPDATE lignes_commande
               JOIN commandes ON commandes.id = lignes_commande.commande_id
               SET lignes_commande.statut = 'pret'
               WHERE commandes.numero_table = %s AND commandes.payee = 0
                 AND lignes_commande.statut = 'en_cuisine'""", (numero,))
    journal(f"Table {numero} : plats passés au statut pret")
    return {"message": "Prêt"}
