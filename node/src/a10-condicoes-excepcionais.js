// A10:2025 Mishandling of Exceptional Conditions (transferência pela metade)
import { DatabaseSync } from 'node:sqlite';
import express from 'express';

function criarBanco() {
  const db = new DatabaseSync(':memory:');
  db.exec(`
    CREATE TABLE contas (id INTEGER PRIMARY KEY, saldo INTEGER NOT NULL CHECK (saldo >= 0));
    INSERT INTO contas (id, saldo) VALUES (1, 100), (2, 50);
  `);
  return db;
}

function criarApp(transferir, tratarErro) {
  const db = criarBanco();
  const app = express();

  app.get('/contas', (req, res) => res.json(db.prepare('SELECT * FROM contas ORDER BY id').all()));
  app.post('/transferencias', express.json(), (req, res) => {
    transferir(db, req.body);
    res.status(201).json({ ok: true });
  });
  app.use(tratarErro);
  return app;
}

const debitar = (db, id, valor) =>
  db.prepare('UPDATE contas SET saldo = saldo - ? WHERE id = ? AND saldo >= ?').run(valor, id, valor);
const creditar = (db, id, valor) =>
  db.prepare('UPDATE contas SET saldo = saldo + ? WHERE id = ?').run(valor, id);

export function vulneravel() {
  return criarApp(
    (db, { de, para, valor }) => {
      debitar(db, de, valor);
      // FALHA: se o crédito não acontecer, o débito já foi gravado
      if (creditar(db, para, valor).changes !== 1) throw new Error('Conta destino inexistente');
    },
    (err, req, res, next) => res.status(500).send(err.stack),
  );
}

export function seguro({ registrar = console.error } = {}) {
  return criarApp(
    (db, { de, para, valor } = {}) => {
      if (!Number.isInteger(valor) || valor <= 0 || de === para) {
        throw Object.assign(new Error('Transferência inválida'), { status: 422 });
      }
      // Tudo ou nada
      db.exec('BEGIN IMMEDIATE');
      try {
        if (debitar(db, de, valor).changes !== 1) throw new Error('Débito não realizado');
        if (creditar(db, para, valor).changes !== 1) throw new Error('Crédito não realizado');
        db.exec('COMMIT');
      } catch (erro) {
        db.exec('ROLLBACK');
        throw erro;
      }
    },
    (err, req, res, next) => {
      registrar(err);
      res.status(err.status ?? 500).json({ erro: 'Não foi possível concluir a transferência' });
    },
  );
}
