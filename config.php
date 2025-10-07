<?php
return [
  'smtp' => [
    'host'       => 'mail.nlsolutionsti.com',
    'port'       => 465,          // 465 -> SSL  |  587 -> STARTTLS
    'encryption' => 'ssl',        // 'ssl' o 'tls'
    'user'       => 'contacto@nlsolutionsti.com',
    'pass'       => 'vN5?5XLQCiE+QMG4',
    'from_email' => 'contacto@nlsolutionsti.com',
    'from_name'  => 'NoLimit Solutions TI',
    'admin_to'   => 'contacto@nlsolutionsti.com'  // opcional; deja "" si no quieres aviso interno
  ],
  // SOLO CORS
  'cors' => [
    // en prod deja únicamente tu dominio(s) real(es)
    'allowed_origins' => [
      'https://nlsolutionsti.com',
      'https://www.nlsolutionsti.com',
      // agrega localhost si pruebas
      'http://localhost:8000',
      'http://localhost:5173',
      'http://localhost:5500',
    ]
  ]
];
