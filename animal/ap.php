# app.py
from flask import Flask, request, jsonify
from flask_cors import CORS
from datetime import datetime
import pymysql
import os

app = Flask(__name__)
CORS(app)

# MySQL configuration
db_config = {
    'host': 'localhost',
    'user': 'your_username',
    'password': 'your_password',
    'database': 'livestock_guardian'
}

def get_db_connection():
    return pymysql.connect(**db_config)

# Market Intelligence Endpoints
@app.route('/api/market-prices', methods=['GET'])
def get_market_prices():
    animal_type = request.args.get('animal_type', 'goat')
    market = request.args.get('market', 'yabelo')
    
    conn = get_db_connection()
    c = conn.cursor(pymysql.cursors.DictCursor)
    c.execute('''SELECT market, animal_type, price, date, quality 
                 FROM market_prices 
                 WHERE animal_type=%s AND market=%s 
                 ORDER BY date DESC LIMIT 10''', 
              (animal_type, market))
    
    prices = c.fetchall()
    conn.close()
    return jsonify(prices)

@app.route('/api/market-prices', methods=['POST'])
def add_market_price():
    data = request.json
    conn = get_db_connection()
    c = conn.cursor()
    
    c.execute('''INSERT INTO market_prices 
                 (market, animal_type, price, date, quality) 
                 VALUES (%s, %s, %s, %s, %s)''',
              (data['market'], data['animal_type'], data['price'], 
               datetime.now(), data['quality']))
    
    conn.commit()
    conn.close()
    return jsonify({'status': 'success'})

# Animal Health Endpoints
@app.route('/api/symptom-checker', methods=['POST'])
def symptom_checker():
    symptoms = request.json.get('symptoms', [])
    animal_type = request.json.get('animal_type', 'goat')
    
    conn = get_db_connection()
    c = conn.cursor(pymysql.cursors.DictCursor)
    
    # We'll check for each symptom in the symptoms field (using LIKE for each symptom)
    matches = []
    for symptom in symptoms:
        query = '''SELECT name, symptoms, treatment, emergency_level 
                   FROM diseases 
                   WHERE symptoms LIKE %s AND animal_type=%s'''
        c.execute(query, (f'%{symptom}%', animal_type))
        matches.extend(c.fetchall())
    
    conn.close()
    return jsonify(matches)

# Digital Heritage Endpoints
@app.route('/api/livestock', methods=['POST'])
def register_livestock():
    data = request.json
    
    conn = get_db_connection()
    c = conn.cursor()
    
    c.execute('''INSERT INTO livestock 
                 (animal_id, breed, owner_phone, birth_date, parent_ids) 
                 VALUES (%s, %s, %s, %s, %s)''',
              (data['animal_id'], data['breed'], data['owner_phone'],
               data['birth_date'], data.get('parent_ids', '')))
    
    conn.commit()
    conn.close()
    
    return jsonify({'status': 'registered', 'animal_id': data['animal_id']})

@app.route('/api/livestock/<owner_phone>', methods=['GET'])
def get_livestock(owner_phone):
    conn = get_db_connection()
    c = conn.cursor(pymysql.cursors.DictCursor)
    
    c.execute('''SELECT animal_id, breed, birth_date, parent_ids 
                 FROM livestock WHERE owner_phone=%s''', (owner_phone,))
    
    animals = c.fetchall()
    conn.close()
    return jsonify(animals)

if __name__ == '__main__':
    app.run(debug=True)