from datetime import datetime

import requests
from flask import Flask, redirect, render_template, request, url_for
from werkzeug.middleware.proxy_fix import ProxyFix

API = "http://localhost:8000"

app = Flask(__name__)
app.wsgi_app = ProxyFix(app.wsgi_app, x_prefix=1)

paniers = {}


def journal(message):
    print(datetime.now().strftime("%H:%M:%S"), "|", message, flush=True)


@app.route("/")
def accueil():
    table = request.args.get("table", type=int)
    onglet = request.args.get("onglet", "menus")
    carte = requests.get(API + "/carte").json()

    panier = paniers.get(table, [])
    commandees = []
    if table:
        commandees = requests.get(API + "/tables/" + str(table)).json()

    total = 0
    for ligne in panier + commandees:
        total += float(ligne["prix"]) * ligne["quantite"]

    return render_template("commande.html", table=table, onglet=onglet, carte=carte,
                           panier=panier, commandees=commandees, total=total)


@app.route("/ajouter/<int:table>/<int:produit_id>", methods=["POST"])
def ajouter(table, produit_id):
    panier = paniers.setdefault(table, [])
    for ligne in panier:
        if ligne.get("produit_id") == produit_id:
            ligne["quantite"] += 1
            journal(f"Table {table} : +1 {ligne['nom']} (maintenant {ligne['quantite']}) dans « À envoyer »")
            return redirect(request.referrer)

    carte = requests.get(API + "/carte").json()
    for categorie in carte["categories"]:
        for produit in categorie["produits"]:
            if produit["id"] == produit_id:
                panier.append({"produit_id": produit_id, "nom": produit["nom"],
                               "prix": produit["prix"], "quantite": 1})
                journal(f"Table {table} : {produit['nom']} ({produit['prix']:.2f} €) ajouté dans « À envoyer »")
    return redirect(request.referrer)


@app.route("/menu/<int:table>/<int:menu_id>", methods=["GET", "POST"])
def menu(table, menu_id):
    carte = requests.get(API + "/carte").json()
    menu = [m for m in carte["menus"] if m["id"] == menu_id][0]

    categories = {}
    for produit in menu["produits"]:
        categories.setdefault(produit["categorie"], []).append(produit)

    if request.method == "GET":
        return render_template("menu.html", table=table, menu=menu, categories=categories)

    noms = []
    plat = False
    for categorie, produits in categories.items():
        for produit in produits:
            if request.form.get(categorie) == str(produit["id"]):
                noms.append(produit["nom"])
                if categorie != "Desserts" and categorie != "Boissons":
                    plat = True
    if not plat:
        journal(f"Table {table} : {menu['nom']} refusé, aucun plat choisi")
        return render_template("menu.html", table=table, menu=menu, categories=categories,
                               erreur="Choisissez un plat")

    paniers.setdefault(table, []).append({"menu_id": menu_id, "nom": menu["nom"] + " : " + ", ".join(noms),
                                          "prix": menu["prix"], "quantite": 1})
    journal(f"Table {table} : {menu['nom']} ({', '.join(noms)}) ajouté dans « À envoyer »")
    return redirect(url_for("accueil", table=table))


@app.route("/retirer/<int:table>/<int:i>", methods=["POST"])
def retirer(table, i):
    ligne = paniers[table].pop(i)
    journal(f"Table {table} : {ligne['nom']} retiré de « À envoyer »")
    return redirect(request.referrer)


@app.route("/valider/<int:table>", methods=["POST"])
def valider(table):
    lignes = paniers.pop(table, [])
    if lignes:
        reponse = requests.post(API + "/commandes", json={"table": table, "lignes": lignes}).json()
        plats = ", ".join(str(ligne["quantite"]) + " × " + ligne["nom"] for ligne in lignes)
        journal(f"Table {table} : VALIDER → {plats} → API : {reponse['message']}")
    else:
        journal(f"Table {table} : VALIDER → rien à envoyer")
    return redirect(url_for("accueil", table=table))


@app.route("/payer/<int:table>", methods=["POST"])
def payer(table):
    paniers.pop(table, None)
    commandees = requests.get(API + "/tables/" + str(table)).json()
    total = sum(float(ligne["prix"]) * ligne["quantite"] for ligne in commandees)
    reponse = requests.post(API + "/tables/" + str(table) + "/payer").json()
    journal(f"Table {table} : PAYER → total {total:.2f} € → API : {reponse['message']}, table libre")
    return redirect(url_for("accueil", table=table))


app.run(host="0.0.0.0", port=5001, debug=True)
