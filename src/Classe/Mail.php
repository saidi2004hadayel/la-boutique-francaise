<?php
namespace App\Classe;
use Mailjet\Client;
use Mailjet\Resources;

class Mail{

public static function send($to_email,$to_name,$subject,$template,$vars=null){
    //recurpation du templateontent
    $content =file_get_contents(dirname(__DIR__).'/mail/'.$template);
    //recupere de var facultatif
    if($vars){
        foreach($vars as $key=>$var){
            str_replace('{'.$key.'}',$var,$content);

        }
    }

    $mj = new Client($_ENV['MJ_APIKEY_PUBLIC'], $_ENV['MJ_APIKEY_PRIVATE'], true, ['version' => 'v3.1']);

    $body = [
        'Messages' => [
            [
                'From' => [
                    'Email' => 'hadilsaidii25@gmail.com',
                    'Name' => 'La boutique francaise '
                ],
                'To' => [
                    [
                        'Email' => $to_email,
                        'Name' => $to_name
                    ]
                ],
                'TemplateID'=>8149249,
                'TemplateLanguage'=>true,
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
