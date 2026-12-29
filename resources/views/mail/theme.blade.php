{{-- The colours of the interface: a mail cannot read variables. --}}
@php($color = App\Support\Tokens::light())
body, .wrapper, .content, .body { margin: 0; background-color: {{ $color['ground'] }}; }
body, td, th, p, a, h1, h2, h3, li { font-family: Figtree, -apple-system, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; }
body { width: 100%; color: {{ $color['ink'] }}; -webkit-text-size-adjust: none; }
.wrapper, .content { width: 100%; padding: 0; }
p, li, td { font-size: 16px; line-height: 1.5; color: {{ $color['ink'] }}; }
p { margin: 0 0 16px; text-align: left; }
h1 { margin: 0 0 16px; font-family: Fraunces, Georgia, 'Times New Roman', serif; font-size: 22px; line-height: 1.3; font-weight: 600; color: {{ $color['ink'] }}; }
h2 { margin: 0 0 8px; font-size: 18px; font-weight: 700; }
a { color: {{ $color['ink'] }}; }
img { max-width: 100%; border: 0; }
.header { padding: 24px 0 16px; text-align: center; }
.header a { color: {{ $color['ink'] }}; font-family: Fraunces, Georgia, 'Times New Roman', serif; font-size: 22px; font-weight: 600; text-decoration: none; }
.header img, .header span { vertical-align: middle; }
.header span { margin-left: 6px; }
.inner-body { width: 570px; margin: 0 auto 32px; background-color: {{ $color['surface'] }}; border: 1.5px solid {{ $color['line'] }}; border-radius: 8px; }
.content-cell { max-width: 100vw; padding: 28px; }
.item { margin: 0; }
.item-cell { padding: 12px 0; border-top: 1px solid {{ $color['soft'] }}; }
.action { margin: 20px 0 8px; padding: 0; }
.button { display: inline-block; padding: 12px 20px; border: 1.5px solid {{ $color['line'] }}; border-bottom-width: 3px; border-radius: 6px; background-color: {{ $color['green'] }}; color: {{ $color['on-green'] }}; font-weight: 600; text-decoration: none; }
.subcopy { margin-top: 20px; padding-top: 16px; border-top: 1px solid {{ $color['soft'] }}; }
.subcopy p, .subcopy a { margin: 0; font-size: 13px; color: {{ $color['muted'] }}; }
.break-all { word-break: break-all; }
