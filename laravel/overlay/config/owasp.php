<?php

return [
    // A08: segredo compartilhado com quem envia o webhook (nunca no código)
    'webhook_secret' => env('OWASP_WEBHOOK_SECRET'),
];
