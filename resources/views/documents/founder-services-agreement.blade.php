<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
  body { font-family: 'DejaVu Serif', serif; font-size: 9pt; color: #1a1a2e; line-height: 1.5; padding: 40px 50px; }
  h1 { font-family: 'DejaVu Sans', sans-serif; font-size: 20pt; text-align: center; margin: 0 0 4px; color: #0F172A; }
  h2 { font-family: 'DejaVu Sans', sans-serif; font-size: 11pt; text-transform: uppercase; letter-spacing: 1px; color: #2563EB; border-bottom: 1px solid #E2E8F0; padding-bottom: 4px; margin-top: 26px; }
  h3 { font-family: 'DejaVu Sans', sans-serif; font-size: 10.5pt; color: #0F172A; margin: 18px 0 6px; }
  p, li { text-align: justify; margin: 0 0 7px; }
  table { width: 100%; border-collapse: collapse; margin: 10px 0 14px; }
  th, td { border: 1px solid #CBD5E1; padding: 5px 7px; vertical-align: top; font-size: 9pt; text-align: left; }
  th { background: #F1F5F9; }
  .brand { text-align: center; font-family: 'DejaVu Sans', sans-serif; font-weight: bold; letter-spacing: 2px; text-transform: uppercase; color: #2563EB; border-bottom: 3px solid #2563EB; padding-bottom: 14px; margin-bottom: 18px; }
  .ref { text-align: center; font-size: 8pt; color: #64748B; margin-bottom: 20px; }
</style>
</head>
<body>
  <div class="brand">Pinpoint Launchpad</div>
  <div class="ref">Version {{ $version }}</div>

  {!! $html !!}

</body>
</html>
