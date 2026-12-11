// A06:2025 Insecure Design (regra de negócio ausente)
import express from 'express';
import { autenticar } from './lab.js';

const LIMITE_POR_USUARIO = 6;

export function vulneravel() {
  const app = express();
  let disponiveis = 100;

  app.post('/reservas', express.json(), autenticar, (req, res) => {
    // FALHA: sem limite nem validação; um pedido leva tudo (ou "devolve" negativo)
    disponiveis -= req.body.quantidade;
    res.status(201).json({ disponiveis });
  });

  return app;
}

export function seguro() {
  const app = express();
  let disponiveis = 100;
  const reservados = new Map();

  app.post('/reservas', express.json(), autenticar, (req, res) => {
    const quantidade = req.body?.quantidade;
    if (!Number.isInteger(quantidade) || quantidade < 1) {
      return res.status(422).json({ erro: 'Quantidade inválida' });
    }

    // Regra de negócio: o limite vale para a soma de todas as reservas
    const jaReservados = reservados.get(req.usuario.id) ?? 0;
    if (jaReservados + quantidade > LIMITE_POR_USUARIO) {
      return res.status(422).json({ erro: `Limite de ${LIMITE_POR_USUARIO} por pessoa` });
    }
    if (quantidade > disponiveis) {
      return res.status(409).json({ erro: 'Sem lugares suficientes' });
    }

    // Em banco de dados, faça isso dentro de uma transação com lock
    reservados.set(req.usuario.id, jaReservados + quantidade);
    disponiveis -= quantidade;
    res.status(201).json({ disponiveis });
  });

  return app;
}
