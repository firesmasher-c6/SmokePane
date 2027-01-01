<?php

namespace Pterodactyl\Services\Smokepane;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Event;
use Illuminate\Mail\Events\MessageSending;
use TijsVerkoyen\CssToInlineStyles\CssToInlineStyles;

/** Replaces the HTML of the panel's notification emails with an admin-made template. */
class MailTheme
{
    private static function file(): string
    {
        return storage_path('app/smokepane-mail.json');
    }

    public static function config(): array
    {
        $saved = JsonFile::read(self::file());
        $preset = self::presets()['clean'];

        return (is_array($saved) ? $saved : []) + ['enabled' => false, 'html' => $preset['html'], 'css' => $preset['css']];
    }

    public static function save(array $config): void
    {
        File::replace(self::file(), json_encode($config), 0600);
    }

    public static function register(): void
    {
        Event::listen(MessageSending::class, function (MessageSending $event) {
            try {
                $config = self::config();
                // Only notification mails carry these; anything else is left alone.
                // The test mail always uses the saved template, so it can be tried before turning it on.
                $test = ($event->data['__laravel_notification'] ?? null) === \Pterodactyl\Notifications\SmokepaneTestMail::class;
                if (($config['enabled'] || $test) && isset($event->data['introLines'])) {
                    $event->message->html(self::render($config, $event->data, (string) $event->message->getSubject()));
                }
            } catch (\Throwable $e) {
                // A broken template must never stop a password reset from being sent.
                Log::warning('Smokepane email template failed: ' . $e->getMessage());
            }
        });
    }

    public static function render(array $config, array $data, string $subject): string
    {
        $lines = fn ($list) => implode('', array_map(fn ($line) => '<p>' . e($line) . '</p>', (array) $list));
        $url = (string) ($data['actionUrl'] ?? '');
        $html = $config['html'];
        $html = $url === ''
            ? preg_replace('~<!--button-->.*?<!--/button-->~s', '', $html)
            : $html;
        $html = strtr($html, [
            '{app_name}' => e(config('app.name')),
            '{app_url}' => e(config('app.url')),
            '{subject}' => e($subject),
            '{greeting}' => e($data['greeting'] ?? 'Hello!'),
            '{content}' => $lines($data['introLines'] ?? []),
            '{action_text}' => e($data['actionText'] ?? ''),
            '{action_url}' => e($url),
            '{outro}' => $lines($data['outroLines'] ?? []),
            '{salutation}' => empty($data['salutation']) ? e(__('Regards')) . ',<br>' . e(config('app.name')) : e($data['salutation']),
            '{year}' => date('Y'),
        ]);

        return (new CssToInlineStyles())->convert($html, $config['css']);
    }

    /** Why a template cannot be saved, or null. Reset links must not be able to leak to another site. */
    public static function problem(string $html, string $css): ?string
    {
        if (!str_contains($html, '{content}') || !str_contains($html, 'href="{action_url}"')) {
            return 'The HTML needs {content} and a link with href="{action_url}".';
        }
        if (preg_match('~<\s*(script|iframe|object|embed|form|base|meta[^>]+http-equiv\s*=\s*["\']?refresh)~i', $html) || str_contains($css, '<')) {
            return 'Scripts, frames, forms and redirects are not allowed.';
        }
        if (str_contains($css, '{action_url}')) {
            return '{action_url} cannot be used in CSS.';
        }
        $dom = new \DOMDocument();
        // Comments are dropped first, so they cannot split a link that an email app would join up.
        @$dom->loadHTML(str_replace(['{', '}'], ['__L__', '__R__'], preg_replace('~<!--.*?-->~s', '', $html)));
        foreach ((new \DOMXPath($dom))->query('//@* | //style') as $node) {
            $value = $node->nodeValue;
            if (str_contains($value, '__L__action_url__R__') && !($node->nodeName === 'href' && $value === '__L__action_url__R__')) {
                return '{action_url} may only be the whole href of a link, or plain text.';
            }
        }

        // As plain text it stands alone, so it cannot become part of another site's link.
        $alone = fn ($node) => $node === null || $node->nodeName === 'br';
        foreach ((new \DOMXPath($dom))->query('//text()[contains(., "__L__action_url__R__")]') as $text) {
            if (trim($text->nodeValue) !== '__L__action_url__R__' || !$alone($text->previousSibling) || !$alone($text->nextSibling)
                || !in_array($text->parentNode->nodeName, ['p', 'td', 'div', 'body', 'li'], true)) {
                return 'Plain {action_url} must be on its own line: alone in a paragraph or cell, or after <br>.';
            }
        }

        return null;
    }

    public static function presets(): array
    {
        $page = fn (string $head, string $image) => <<<HTML
<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body>
<table role="presentation" class="page" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center">
<table role="presentation" class="card" width="560" cellpadding="0" cellspacing="0">
<tr><td class="head">$head</td></tr>
<tr><td class="art"><img class="hero" src="{app_url}/themes/pterodactyl/smokepane-mail/$image.png" width="560" alt=""></td></tr>
<tr><td class="body">
<h1>{greeting}</h1>
{content}
<!--button--><table role="presentation" cellpadding="0" cellspacing="0"><tr><td class="btn"><a href="{action_url}">{action_text}</a></td></tr></table>
<p class="small">If the button does not work, copy this link:<br>{action_url}</p><!--/button-->
{outro}
<p>{salutation}</p>
</td></tr>
<tr><td class="foot">© {year} <a href="{app_url}">{app_name}</a></td></tr>
</table>
</td></tr></table>
</body>
</html>
HTML;
        $css = fn (array $c) => "body{margin:0;padding:0;background:{$c[0]};font-family:Arial,Helvetica,sans-serif}\n"
            . ".page{background:{$c[0]};padding:24px 12px}\n"
            . ".card{width:100%;max-width:560px;background:{$c[1]};border:1px solid {$c[2]};border-radius:{$c[6]};text-align:left}\n"
            . ".head{padding:20px 28px;font-size:18px;font-weight:bold;color:{$c[3]};border-bottom:1px solid {$c[2]}}\n"
            . ".art{font-size:0;line-height:0}\n.hero{display:block;width:100%;max-width:560px;height:auto;border:0}\n"
            . ".body{padding:32px 28px;color:{$c[3]};font-size:15px;line-height:1.6}\nh1{margin:0 0 16px;font-size:24px;line-height:1.25}\np{margin:0 0 16px}\n"
            . ".btn{background:{$c[4]};border-radius:8px;padding:13px 24px}\n.btn a{display:inline-block;color:{$c[5]};font-weight:bold;text-decoration:none}\n"
            . ".small{margin-top:16px;font-size:12px;word-break:break-all;opacity:.7}\n"
            . ".foot{padding:16px 28px;font-size:12px;color:{$c[3]};border-top:1px solid {$c[2]}}\n.foot a{color:{$c[3]}}";

        return [
            'clean' => ['name' => 'Clean', 'html' => $page('{app_name}', 'clean'), 'css' => $css(['#f4f4f5', '#ffffff', '#e4e4e7', '#18181b', '#18181b', '#ffffff', '12px'])],
            'midnight' => ['name' => 'Midnight', 'html' => $page('{app_name}', 'midnight'), 'css' => $css(['#09090b', '#111113', '#27272a', '#fafafa', '#fafafa', '#09090b', '16px'])],
            'accent' => ['name' => 'Accent', 'html' => $page('{subject}', 'accent'), 'css' => $css(['#eef2ff', '#ffffff', '#c7d2fe', '#1e1b4b', '#4f46e5', '#ffffff', '4px'])
                . "\n.head{background:#4f46e5;color:#ffffff}"],
            'paper' => ['name' => 'Paper', 'html' => $page('{app_name}', 'paper'), 'css' => $css(['#f3eee4', '#fffdf8', '#ddd3c0', '#2b261f', '#7c3f1d', '#ffffff', '4px'])
                . "\n.body,.head{font-family:Georgia,'Times New Roman',serif}"],
            'forest' => ['name' => 'Forest', 'html' => $page('{app_name}', 'forest'), 'css' => $css(['#0d1f17', '#ffffff', '#cfe3d8', '#10261c', '#166534', '#ffffff', '14px'])
                . "\n.head{background:#166534;color:#ffffff;text-align:center}"],
        ];
    }
}
