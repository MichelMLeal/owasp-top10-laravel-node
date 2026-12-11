// A01:2025 Broken Access Control (IDOR)
import express from 'express';
import { autenticar } from './lab.js';

const pedidos = [
  { id: 10, donoId: 1, total: 150 },
  { id: 11, donoId: 2, total: 990 },
];

export function vulneravel() {
  const app = express();

  app.get('/pedidos/:id', autenticar, (req, res) => {
    // FALHA: exige login, mas não confere se o pedido é de quem pediu
    const pedido = pedidos.find((p) => p.id === Number(req.params.id));
    if (!pedido) return res.status(404).json({ erro: 'Não encontrado' });
    res.json(pedido);
  });

  return app;
}

export function seguro() {
  const app = express();

  app.get('/pedidos/:id', autenticar, (req, res) => {
    // A busca já filtra pelo dono
    const pedido = pedidos.find(
      (p) => p.id === Number(req.params.id) && p.donoId === req.usuario.id,
    );
    // 404 também para pedido alheio: não revela que ele existe
    if (!pedido) return res.status(404).json({ erro: 'Não encontrado' });
    res.json(pedido);
  });

  return app;
}
