@php($mc = app(\App\Services\ThemeService::class)->mailColors())
{{-- E-Mail-Shell: Header + Inhalt + Footer (Outlook-/Gmail-taugliche Tabellen) --}}
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>{{ \App\Support\Branding::clubName() }}</title>
  <!-- vw-mail-shell -->
  <style type="text/css">
  img { max-width: 600px; outline: none; text-decoration: none; -ms-interpolation-mode: bicubic; }
  a { border: 0; outline: none; color: {{ $mc['deep'] }}; }
  a img { border: none; }
  td, h1, h2, h3 { font-family: Helvetica, Arial, sans-serif; font-weight: 400; }
  td { font-size: 13px; line-height: 19px; text-align: left; }
  body { -webkit-font-smoothing: antialiased; -webkit-text-size-adjust: none; width: 100%; height: 100%; color: #37302d; background: #ffffff; }
  table { border-collapse: collapse !important; }
  h1, h2, h3, h4 { padding: 0; margin: 0; color: {{ $mc['ink'] }}; font-weight: 400; line-height: 110%; }
  h1 { font-size: 28px; }
  h2 { font-size: 22px; }
  h3 { font-size: 18px; }
  h4 { font-size: 16px; font-weight: normal; }
  </style>
  <style type="text/css" media="only screen and (max-width: 600px)">
    @media only screen and (max-width: 600px) {
      table[class="w320"] { width: 320px !important; }
      td[class~="mobile-padding"] { padding-left: 14px !important; padding-right: 14px !important; }
      td[class*="mobile-block"] { display: block !important; width: 100% !important; text-align: left !important; padding-left: 0 !important; padding-right: 0 !important; padding-bottom: 15px !important; }
      td[class~="mobile-center"] { text-align: center !important; }
    }
  </style>
</head>
<body class="body" style="padding:0; margin:0; display:block; background:#ffffff; -webkit-text-size-adjust:none" bgcolor="#ffffff">
<table width="100%" cellspacing="0" cellpadding="0" align="center">
<tbody>
<tr>
<td align="center" valign="top" bgcolor="#ffffff" width="100%">
<table width="100%" cellspacing="0" cellpadding="0">
<tbody>
<tr>
<td style="background:#ffffff; padding-left:24px; padding-right:24px;" width="100%">
{!! $headerHtml !!}
</td>
</tr>
<tr>
<td style="border-bottom:3px solid {{ $mc['deep'] }}; height:19px;">&nbsp;</td>
</tr>
<tr>
<td class="mobile-padding" style="background-color:#ffffff; padding:24px;" valign="top">
<div style="display:block; margin:0 auto; width:auto; max-width:600px; color:#37302d; font-family:Helvetica,Arial,sans-serif; font-size:14px; line-height:1.5;">
{!! $bodyHtml !!}
</div>
</td>
</tr>
<tr>
<td style="border-bottom:1px solid {{ $mc['line'] }}; height:20px;"></td>
</tr>
<tr>
<td style="background-color:#ffffff; padding-left:24px; padding-right:24px;">
{!! $footerHtml !!}
</td>
</tr>
</tbody>
</table>
</td>
</tr>
</tbody>
</table>
</body>
</html>
