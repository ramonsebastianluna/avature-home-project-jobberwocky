<?php

declare(strict_types=1);

namespace App\Views;

use App\Domain\Job;
use App\Domain\Subscription;

class EmailTemplateRenderer
{
    /**
     * @return array{html: string, text: string}
     */
    public static function renderJobAlert(Job $job, Subscription $subscription): array
    {
        $jobTitle = htmlspecialchars($job->getTitle(), ENT_QUOTES, 'UTF-8');
        $company = htmlspecialchars($job->getCompany(), ENT_QUOTES, 'UTF-8');
        $location = htmlspecialchars($job->getLocation(), ENT_QUOTES, 'UTF-8');
        $description = nl2br(htmlspecialchars($job->getDescription(), ENT_QUOTES, 'UTF-8'));
        $searchTerm = $subscription->getSearchTerm() !== null
            ? htmlspecialchars($subscription->getSearchTerm(), ENT_QUOTES, 'UTF-8')
            : 'Todas las ofertas';

        $html = <<<HTML
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nueva Alerta de Empleo - Jobberwocky</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #334155;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #f1f5f9; padding: 30px 10px;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellspacing="0" cellpadding="0" style="background-color: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);">
                    <!-- Header -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); padding: 30px 40px; text-align: center;">
                            <h1 style="margin: 0; color: #38bdf8; font-size: 28px; font-weight: 800; tracking: -0.5px;">
                                Jobberwocky <span style="color: #94a3b8; font-weight: 400; font-size: 18px;">| Job Alert</span>
                            </h1>
                        </td>
                    </tr>

                    <!-- Body Content -->
                    <tr>
                        <td style="padding: 40px;">
                            <p style="font-size: 16px; line-height: 1.6; color: #475569; margin-top: 0;">
                                ¡Hola! Hemos encontrado una nueva oportunidad laboral que coincide con tu suscripción (<strong style="color: #0284c7;">{$searchTerm}</strong>):
                            </p>

                            <!-- Job Card -->
                            <div style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-left: 4px solid #0284c7; border-radius: 8px; padding: 24px; margin: 24px 0;">
                                <h2 style="margin: 0 0 8px 0; color: #0f172a; font-size: 20px; font-weight: 700;">
                                    {$jobTitle}
                                </h2>
                                <p style="margin: 0 0 16px 0; font-size: 15px; color: #64748b; font-weight: 500;">
                                    🏢 {$company} &nbsp;•&nbsp; <span style="display: inline-block; background-color: #e0f2fe; color: #0369a1; border-radius: 9999px; padding: 2px 10px; font-size: 13px; font-weight: 600;">📍 {$location}</span>
                                </p>
                                <hr style="border: none; border-top: 1px solid #e2e8f0; margin: 16px 0;">
                                <div style="font-size: 14px; line-height: 1.6; color: #334155;">
                                    {$description}
                                </div>
                            </div>

                            <!-- CTA Button -->
                            <div style="text-align: center; margin-top: 32px;">
                                <a href="http://localhost:8000/jobs" style="display: inline-block; background-color: #0284c7; color: #ffffff; text-decoration: none; font-size: 16px; font-weight: 600; padding: 14px 32px; border-radius: 8px; box-shadow: 0 4px 6px -1px rgba(2, 132, 199, 0.3);">
                                    Ver Ofertas en Jobberwocky
                                </a>
                            </div>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background-color: #f8fafc; border-top: 1px solid #e2e8f0; padding: 20px 40px; text-align: center; font-size: 12px; color: #94a3b8;">
                            Recibiste este correo porque estás suscrito a las alertas de empleo de <strong>Jobberwocky API</strong>.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
HTML;

        $text = <<<TEXT
==================================================
JOBBERWOCKY - NUEVA ALERTA DE EMPLEO
==================================================

Hola! Hemos encontrado una nueva oportunidad laboral coincidente con tu alerta:

Puesto:      {$job->getTitle()}
Empresa:     {$job->getCompany()}
Ubicación:   {$job->getLocation()}

Descripción:
{$job->getDescription()}

--------------------------------------------------
Para ver más empleos, ingresa a: http://localhost:8000/jobs
TEXT;

        return [
            'html' => $html,
            'text' => $text,
        ];
    }
}
