from datetime import datetime

import requests
from flask import Flask, redirect, render_template, url_for
from werkzeug.middleware.proxy_fix import ProxyFix

API = "http://localhost:8000"

app = Flask(__name__)
app.wsgi_app = ProxyFix(app.wsgi_app, x_prefix=1)


def journal(message):
    print(datetime.now().strftime("%H:%M:%S"), "|", message, flush=True)


@app.route("/")
def accueil():
    tables = requests.get(API + "/cuisine").json()
    return render_template("cuisine.html", tables=tables)


@app.route("/pret/<int:numero>", methods=["POST"])
def pret(numero):
    plats = requests.get(API + "/cuisine").json().get(str(numero), [])
    reponse = requests.post(API + "/cuisine/" + str(numero) + "/pret").json()
    liste = ", ".join(str(plat["quantite"]) + " × " + plat["nom"] for plat in plats)
    journal(f"Table {numero} : PRÊT → {liste} → API : {reponse['message']}, « ! » envoyé à la page Commande")
    return redirect(url_for("accueil"))


app.run(host="0.0.0.0", port=5002, debug=True)
