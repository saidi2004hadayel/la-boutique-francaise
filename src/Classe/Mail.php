<?php
namespace App\Classe;

use Mailjet\Client;
use Mailjet\Resources;

class Mail
{
    public static function send($to_email, $to_name, $subject, $template, $vars = null)
    {
        // Récupération du template
        $content = file_get_contents(dirname(__DIR__) . '/Mail/' . $template);

        // Remplacer les variables
        if ($vars !== null) {
            // If $vars is a string, convert to array
            if (is_string($vars)) {
                // Try to parse it as JSON or just use it as a single value
                $decoded = json_decode($vars, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $vars = $decoded;
                } else {
                    // Treat as a single variable
                    $vars = ['content' => $vars];
                }
            }

            // Now iterate if it's an array
            if (is_array($vars)) {
                foreach ($vars as $key => $var) {
                    $content = str_replace('{' . $key . '}', $var, $content);
                }
            }
        }

        $mj = new Client($_ENV['MJ_APIKEY_PUBLIC'], $_ENV['MJ_APIKEY_PRIVATE'], true, ['version' => 'v3.1']);

        $body = [
            'Messages' => [
                [
                    'From' => [
                        'Email' => 'hadilsaidii25@gmail.com',
                        'Name' => 'La Boutique Française'
                    ],
                    'To' => [
                        [
                            'Email' => $to_email,
                            'Name' => $to_name
                        ]
                    ],
                    'TemplateID' => 8149249,
                    'TemplateLanguage' => true,
                    'Subject' => $subject,
                    'Variables' => [
                        'Content' => $content,
                    ]
                ]
            ]
        ];

        $mj->post(Resources::$Email, ['body' => $body]);
    }
}
