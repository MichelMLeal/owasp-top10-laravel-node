// A09:2025 Security Logging and Alerting Failures
import express from 'express';

const LIMITE_PARA_ALERTA = 5;
const credenciaisValidas = (email, senha) =>
  email === 'ana@exemplo.test' && senha === 'senha-de-laboratorio';

export function vulneravel({ log = console.log } = {}) {
  const app = express();

  app.post('/login', express.json(), (req, res) => {
    const { email, senha } = req.body;
    if (!credenciaisValidas(email, senha)) {
      // FALHA: grava a senha, aceita quebra de linha forjada e não alerta ninguém
      log(`Falha de login: ${email} senha=${senha}`);
      return res.status(401).json({ erro: 'E-mail ou senha inválidos' });
    }
    res.json({ ok: true });
  });

  return app;
}

export function seguro({ log = console.log, alertar = console.error } = {}) {
  const app = express();
  const falhas = new Map(); // em produção: Redis ou o seu SIEM

  const registro = (dados) => JSON.stringify({ quando: new Date().toISOString(), ...dados });

  app.post('/login', express.json(), (req, res) => {
    const email = String(req.body?.email ?? '').slice(0, 254);
    if (!credenciaisValidas(email, req.body?.senha)) {
      // JSON escapa quebras de linha; a senha nunca entra no log
      log(registro({ evento: 'login_falhou', email, ip: req.ip }));

      const total = (falhas.get(email) ?? 0) + 1;
      falhas.set(email, total);
      if (total === LIMITE_PARA_ALERTA) {
        alertar(registro({ evento: 'possivel_forca_bruta', email, ip: req.ip, total }));
      }
      return res.status(401).json({ erro: 'E-mail ou senha inválidos' });
    }
    falhas.delete(email);
    log(registro({ evento: 'login_ok', email, ip: req.ip }));
    res.json({ ok: true });
  });

  return app;
}
