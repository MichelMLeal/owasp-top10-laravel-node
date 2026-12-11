// A07:2025 Authentication Failures (força bruta e enumeração)
import express from 'express';
import { ipKeyGenerator, rateLimit } from 'express-rate-limit';
import { seguro as senhas } from './a04-falhas-criptograficas.js';

// Conta fictícia do laboratório
const SENHA_DE_TESTE = 'senha-de-laboratorio';

async function criarContas() {
  return new Map([['ana@exemplo.test', await senhas.gerar(SENHA_DE_TESTE)]]);
}

export async function vulneravel() {
  const contas = await criarContas();
  const app = express();

  app.post('/login', express.json(), async (req, res) => {
    const hash = contas.get(req.body.email);
    // FALHA: tentativas ilimitadas e mensagens que revelam quem tem conta
    if (!hash) return res.status(404).json({ erro: 'Usuário não existe' });
    if (!(await senhas.conferir(req.body.senha, hash))) {
      return res.status(401).json({ erro: 'Senha incorreta' });
    }
    res.json({ ok: true });
  });

  return app;
}

export async function seguro() {
  const contas = await criarContas();
  const hashFalso = await senhas.gerar('conta-inexistente');
  const app = express();

  const opcoes = {
    windowMs: 60_000,
    skipSuccessfulRequests: true, // conta apenas as falhas
    standardHeaders: 'draft-8',
    legacyHeaders: false,
    message: { erro: 'Muitas tentativas. Aguarde um minuto.' },
  };
  // Por IP: segura quem testa vários e-mails
  const porIp = rateLimit({ ...opcoes, limit: 20 });
  // Por IP + e-mail: segura quem insiste em uma conta
  const porConta = rateLimit({
    ...opcoes,
    limit: 5,
    keyGenerator: (req) =>
      `${ipKeyGenerator(req.ip)}|${String(req.body?.email ?? '').toLowerCase()}`,
  });

  app.post('/login', express.json(), porIp, porConta, async (req, res) => {
    const { email, senha } = req.body ?? {};
    if (typeof email !== 'string' || typeof senha !== 'string') {
      return res.status(422).json({ erro: 'Dados inválidos' });
    }
    // Confere um hash mesmo sem conta, para o tempo de resposta ser parecido
    const hash = contas.get(email);
    const confere = await senhas.conferir(senha, hash ?? hashFalso);
    if (!hash || !confere) {
      return res.status(401).json({ erro: 'E-mail ou senha inválidos' });
    }
    res.json({ ok: true });
  });

  return app;
}
