// A02:2025 Security Misconfiguration
import express from 'express';
import helmet from 'helmet';

function relatorioQueQuebra() {
  throw new Error('Falha ao conectar em db-interno:5432');
}

export function vulneravel() {
  const app = express();
  app.get('/', (req, res) => res.send('ok'));
  app.get('/relatorio', relatorioQueQuebra);

  // FALHA: devolve o stack trace para quem chamou
  app.use((err, req, res, next) => res.status(500).send(err.stack));
  return app;
}

export function seguro({ registrar = console.error } = {}) {
  const app = express();
  app.disable('x-powered-by');
  app.use(helmet()); // headers de segurança

  app.get('/', (req, res) => res.send('ok'));
  app.get('/relatorio', relatorioQueQuebra);

  app.use((req, res) => res.status(404).json({ erro: 'Não encontrado' }));
  // O detalhe vai para o log; o cliente recebe uma mensagem genérica
  app.use((err, req, res, next) => {
    registrar(err);
    res.status(500).json({ erro: 'Erro interno' });
  });
  return app;
}
