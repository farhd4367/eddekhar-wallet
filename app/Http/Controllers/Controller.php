<?php

namespace App\Http\Controllers;

use OpenApi\Annotations as OA;
use OpenApi\Attributes\Contact;
use OpenApi\Attributes\Info;
use OpenApi\Attributes\License;
use OpenApi\Attributes\SecurityScheme;
use OpenApi\Attributes\Server;

#[Info(
    version: '1.0.0',
    description: 'Production-grade Employee Wallet & Payroll Integration API. All monetary values use decimal(20,2) precision. All IDs are UUIDs.',
    title: 'Eddekhar Wallet Service API',
    contact: new Contact(email: 'api@eddekhar.com'),
    license: new License(name: 'MIT')
)]
#[Server(url: '/api', description: 'API Server')]
#[SecurityScheme(
    securityScheme: 'bearerAuth',
    type: 'http',
    scheme: 'bearer',
    bearerFormat: 'JWT'
)]
abstract class Controller
{
}
