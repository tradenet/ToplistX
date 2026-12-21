<?php
// Copyright 2011 JMB Software, Inc.
//
// Licensed under the Apache License, Version 2.0 (the "License");
// you may not use this file except in compliance with the License.
// You may obtain a copy of the License at
//
//    http://www.apache.org/licenses/LICENSE-2.0
//
// Unless required by applicable law or agreed to in writing, software
// distributed under the License is distributed on an "AS IS" BASIS,
// WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
// See the License for the specific language governing permissions and
// limitations under the License.


use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

class Mailer
{
    // Set by SendMail() in includes/common.php
    public string $to = '';
    public string $from = '';
    public string $from_name = '';
    public string $subject = '';
    public string $text_body = '';
    public string $html_body = '';
    public int $mailer = 0; // MT_PHP
    public string $host = '';     // SMTP server, optionally host:port
    public int $port = 587;
    public string $username = '';  // empty: no SMTP login
    public string $password = '';  // already decrypted by SendMail()
    public string $encryption = 'tls'; // 'tls' (STARTTLS), 'ssl' (SMTPS) or '' (none)
    public string $sendmail = '';

    private string $boundary = '';
    private array $headers = [];
    private string $type = 'plain';

    public function __construct()
    {
    }

    public function Send(): bool
    {
        // PHPMailer builds its own message
        if( $this->mailer === MT_SMTP )
        {
            return $this->SendSmtp();
        }

        $this->SetMessageType();
        $body = $this->GenerateBody();
        $headers = $this->GenerateHeaders();
        $result = FALSE;

        switch($this->mailer)
        {
            case MT_PHP:
                $result = @mail($this->to, $this->subject, $body, $headers);
                break;

            case MT_SENDMAIL:
                $result = $this->SendSendmail($body, $headers);
                break;
        }

        return $result;
    }

    function SendSendmail(&$body, &$headers)
    {
        if( ($pipe = popen(escapeshellarg($this->sendmail) . " -t", 'w')) == FALSE )
        {
            return FALSE;
        }

        fputs($pipe, $headers);
        fputs($pipe, "\r\n\r\n");
        fputs($pipe, $body);

        $result = pclose($pipe);

        return TRUE;
    }

    private function SendSmtp(): bool
    {
        require_once(__DIR__ . '/phpmailer/Exception.php');
        require_once(__DIR__ . '/phpmailer/PHPMailer.php');
        require_once(__DIR__ . '/phpmailer/SMTP.php');

        // The host field may also hold host:port
        $host = $this->host;
        $port = $this->port;
        if( preg_match('~^(.+):(\d{1,5})$~', $host, $m) )
        {
            $host = $m[1];
            $port = (int)$m[2];
        }

        $mail = new PHPMailer(TRUE);

        try
        {
            $mail->isSMTP();
            $mail->Host = $host;
            $mail->Port = $port;
            $mail->Timeout = 30;

            if( $this->username !== '' )
            {
                $mail->SMTPAuth = TRUE;
                $mail->Username = $this->username;
                $mail->Password = $this->password;
            }

            if( $this->encryption === 'ssl' )
            {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            }
            else if( $this->encryption === 'tls' )
            {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            }
            else
            {
                $mail->SMTPSecure = '';
                $mail->SMTPAutoTLS = FALSE;
            }

            $mail->setFrom($this->from, str_replace(array("\r", "\n"), ' ', $this->from_name));
            $mail->addAddress($this->to);
            $mail->Subject = str_replace(array("\r", "\n"), ' ', $this->subject);
            $mail->CharSet = PHPMailer::CHARSET_UTF8;

            if( !IsEmptyString($this->html_body) )
            {
                $mail->isHTML(TRUE);
                $mail->Body = $this->html_body;
                $mail->AltBody = $this->text_body;
            }
            else
            {
                $mail->isHTML(FALSE);
                $mail->Body = $this->text_body;
            }

            return $mail->send();
        }
        catch( PHPMailerException $e )
        {
            // The message never holds the password
            error_log('ToplistX SMTP error: ' . $e->getMessage());
            return FALSE;
        }
    }

    function GenerateBody()
    {
        $crlf = "\r\n";
        $lf = "\n";
        $content_type = 'text/plain';
        $this->boundary = md5(uniqid(rand(), TRUE));

        switch($this->type)
        {
            case 'alt':
            {
                $this->headers[] = "Mime-Version: 1.0";
                $this->headers[] = "Content-Type: multipart/alternative; boundary=\"{$this->boundary}\"";
                $this->headers[] = "Content-Transfer-Encoding: 7bit";

                $body = "--{$this->boundary}$lf" .
                        "Content-Type: text/plain; charset=\"iso-8859-1\"$lf" .
                        "Content-Transfer-Encoding: 7bit$lf$lf" .
                        trim($this->text_body) . "$lf$lf" .
                        "--{$this->boundary}$lf" .
                        "Content-Type: text/html; charset=\"iso-8859-1\"$lf" .
                        "Content-Transfer-Encoding: 7bit$lf$lf" .
                        trim($this->html_body) . "$lf$lf" .
                        "--{$this->boundary}--$lf$lf";

                return $body;

            }
            break;

            case 'plain':
            {
                return $this->text_body;
            }
            break;
        }
    }

    function GenerateHeaders()
    {
        $newline = "\n";

        // A line break in any of these would start a new header
        foreach( array('to', 'subject', 'from', 'from_name') as $field )
        {
            $this->$field = str_replace(array("\r", "\n"), ' ', $this->$field);
        }

        switch($this->mailer)
        {
            case MT_SENDMAIL:
            {
                array_unshift($this->headers, "Subject: {$this->subject}");
                array_unshift($this->headers, "To: {$this->to}");
            }
            break;
        }

        if( !IsEmptyString($this->from_name) )
        {
            $this->from_name = str_replace('"', '', $this->from_name);
            array_unshift($this->headers, "From: \"{$this->from_name}\" <{$this->from}>");
        }
        else
        {
            array_unshift($this->headers, "From: {$this->from}");
        }

        return join($newline, $this->headers);
    }

    function SetMessageType()
    {
        if( !IsEmptyString($this->html_body) )
        {
            $this->type = 'alt';
        }
        else
        {
            $this->type = 'plain';
        }
    }
}

?>