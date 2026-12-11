// A05:2025 Injection (SQL Injection)
import { DatabaseSync } from 'node:sqlite';
import express from 'express';

function criarBanco() {
  const db = new DatabaseSync(':memory:');
  db.exec(`
    CREATE TABLE usuarios (id INTEGER PRIMARY KEY, nome TEXT, email TEXT);
    INSERT INTO usuarios (nome, email) VALUES
      ('Ana', 'ana@exemplo.test'),
      ('Bruno', 'bruno@exemplo.test');
  `);
  return db;
}

export function vulneravel() {
  const db = criarBanco();
  const app = express();

  app.get('/usuarios', (req, res) => {
    // FALHA: a entrada do usuário vira parte do SQL
    const sql = `SELECT nome, email FROM usuarios WHERE email = '${req.query.email}'`;
    res.json(db.prepare(sql).all());
  });

  return app;
}

export function seguro() {
  const db = criarBanco();
  const app = express();
  const consulta = db.prepare('SELECT nome, email FROM usuarios WHERE email = ?');

  app.get('/usuarios', (req, res) => {
    const { email } = req.query;
    if (typeof email !== 'string') {
      return res.status(400).json({ erro: 'Informe um e-mail' });
    }
    // O valor vai separado do SQL: é sempre dado, nunca comando
    res.json(consulta.all(email));
  });

  return app;
}
