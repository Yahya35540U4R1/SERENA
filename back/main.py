from fastapi import FastAPI, HTTPException
from fastapi.middleware.cors import CORSMiddleware
import pymysql
import pymysql.cursors

app = FastAPI()

app.add_middleware(
    CORSMiddleware,
    allow_origins=["http://127.0.0.1:5000", "http://127.0.0.1:5001",
                   "http://localhost:5000", "http://localhost:5001"],
    allow_methods=["*"],
    allow_headers=["*"],
)

def get_connection():
    return pymysql.connect(
        host="127.0.0.1",
        port=8889,          # port MySQL affiché dans MAMP
        user="root",
        password="root",    # mot de passe par défaut de MAMP
        database="serena",
        cursorclass=pymysql.cursors.DictCursor,
    )

@app.get("/")
def accueil():
    return {"message": "API Serena"}

@app.get("/produits")
def liste_produits():
    conn = get_connection()
    try:
        with conn.cursor() as cur:
            cur.execute("SELECT * FROM produits")
            return cur.fetchall()
    finally:
        conn.close()

@app.get("/produits/{produit_id}")
def un_produit(produit_id: int):
    conn = get_connection()
    try:
        with conn.cursor() as cur:
            cur.execute("SELECT * FROM produits WHERE id = %s", (produit_id,))
            produit = cur.fetchone()
    finally:
        conn.close()
    if produit is None:
        raise HTTPException(status_code=404, detail="Produit introuvable")
    return produit  


@app.get("/commandes")
def liste_commandes():
    conn = get_connection()
    try:
        with conn.cursor() as cur:
            cur.execute("""
                SELECT c.id, p.nom, lc.quantite
                FROM commandes c
                JOIN lignes_commande lc ON c.id = lc.commande_id
                JOIN produits p ON lc.produit_id = p.id
                ORDER BY c.id
            """)
            return cur.fetchall()
    finally:
        conn.close()