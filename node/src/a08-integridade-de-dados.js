// A08:2025 Software or Data Integrity Failures (webhook sem assinatura)
import { createHmac, timingSafeEqual } from 'node:crypto';
import express from 'express';

const TOLERANCIA_SEGUNDOS = 300;

export function assinar(corpo, segredo, timestamp) {
  return createHmac('sha256', segredo).update(`${timestamp}.`).update(corpo).digest('hex');
}

export function vulneravel() {
  const app = express();
  const pedidos = new Map([[1, 'pendente']]);

  app.post('/webhook', express.json(), (req, res) => {
    // FALHA: qualquer pessoa consegue marcar um pedido como pago
    pedidos.set(req.body.pedidoId, req.body.status);
    res.json({ status: pedidos.get(req.body.pedidoId) });
  });

  return app;
}

export function seguro({ segredo = process.env.WEBHOOK_SECRET } = {}) {
  // Sem segredo configurado, a aplicação nem sobe
  if (!segredo) throw new Error('WEBHOOK_SECRET não configurado');

  const app = express();
  const pedidos = new Map([[1, 'pendente']]);
  const eventosProcessados = new Set();

  // express.raw: a assinatura é calculada sobre os bytes originais
  app.post('/webhook', express.raw({ type: 'application/json' }), (req, res) => {
    const timestamp = Number(req.get('x-timestamp'));
    const recente = Math.abs(Date.now() / 1000 - timestamp) <= TOLERANCIA_SEGUNDOS;
    if (!recente || !Buffer.isBuffer(req.body)) {
      return res.status(401).json({ erro: 'Requisição recusada' });
    }

    const esperada = Buffer.from(assinar(req.body, segredo, timestamp));
    const recebida = Buffer.from(req.get('x-assinatura') ?? '');
    if (recebida.length !== esperada.length || !timingSafeEqual(recebida, esperada)) {
      return res.status(401).json({ erro: 'Assinatura inválida' });
    }

    const evento = JSON.parse(req.body.toString('utf8'));
    if (eventosProcessados.has(evento.id)) {
      return res.json({ duplicado: true }); // evita reprocessar (replay)
    }
    eventosProcessados.add(evento.id);
    pedidos.set(evento.pedidoId, evento.status);
    res.json({ status: pedidos.get(evento.pedidoId) });
  });

  return app;
}
