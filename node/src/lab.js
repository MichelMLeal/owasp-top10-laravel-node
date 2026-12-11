// Apoio do laboratório: não faz parte dos exemplos.

// Usuários e tokens fictícios, só para simular alguém autenticado.
const usuarios = { 'token-ana': { id: 1 }, 'token-bruno': { id: 2 } };

export function autenticar(req, res, next) {
  const token = req.get('authorization')?.replace('Bearer ', '') ?? '';
  if (!Object.hasOwn(usuarios, token)) {
    return res.status(401).json({ erro: 'Não autenticado' });
  }
  req.usuario = usuarios[token];
  next();
}

// Sobe o app em uma porta livre, somente em 127.0.0.1.
export async function subir(app) {
  const server = app.listen(0, '127.0.0.1');
  await new Promise((resolve, reject) => {
    server.once('listening', resolve);
    server.once('error', reject);
  });
  return {
    url: `http://127.0.0.1:${server.address().port}`,
    fechar: () =>
      new Promise((resolve) => {
        server.closeAllConnections();
        server.close(resolve);
      }),
  };
}

export const postJson = (url, corpo, headers = {}) =>
  fetch(url, {
    method: 'POST',
    headers: { 'content-type': 'application/json', ...headers },
    body: JSON.stringify(corpo),
  });
