<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice {{ $invoice_number }}</title>
    <style>
        body {
            font-family: DejaVu Sans, Helvetica, Arial, sans-serif;
            color: #1e293b;
            font-size: 12px;
            line-height: 1.5;
            margin: 0;
            padding: 36px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-table td {
            vertical-align: top;
        }
        .brand {
            font-size: 20px;
            font-weight: bold;
            color: #0f172a;
            letter-spacing: -0.5px;
        }
        .brand-sub {
            font-size: 11px;
            color: #64748b;
            margin-top: 2px;
        }
        .invoice-title {
            font-size: 22px;
            font-weight: bold;
            color: #2f4587;
            text-align: right;
            letter-spacing: 0.5px;
        }
        .status-pill {
            display: inline-block;
            margin-top: 6px;
            padding: 3px 10px;
            background-color: #fef3c7;
            color: #92400e;
            font-size: 10px;
            font-weight: bold;
            border-radius: 4px;
            text-transform: uppercase;
            letter-spacing: 0.6px;
        }
        .divider {
            border-top: 1px solid #e2e8f0;
            margin: 24px 0;
        }
        .label {
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #64748b;
            margin-bottom: 4px;
        }
        .value-strong {
            font-size: 13px;
            font-weight: bold;
            color: #0f172a;
        }
        .items-table {
            margin-top: 24px;
            border: 1px solid #e2e8f0;
        }
        .items-table th {
            background-color: #f8fafc;
            color: #475569;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            text-align: left;
            padding: 10px 14px;
            border-bottom: 1px solid #e2e8f0;
        }
        .items-table td {
            padding: 14px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: top;
        }
        .items-table .right {
            text-align: right;
        }
        .totals-table {
            width: 260px;
            margin-left: auto;
            margin-top: 16px;
        }
        .totals-table td {
            padding: 6px 0;
            font-size: 12px;
        }
        .totals-table .grand td {
            border-top: 2px solid #0f172a;
            padding-top: 10px;
            font-size: 15px;
            font-weight: bold;
            color: #0f172a;
        }
        .payment-box {
            margin-top: 32px;
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-left: 4px solid #2f4587;
            padding: 16px 18px;
        }
        .payment-box p {
            margin: 3px 0;
            font-size: 11px;
            color: #334155;
        }
        .footer {
            margin-top: 40px;
            padding-top: 14px;
            border-top: 1px solid #e2e8f0;
            font-size: 10px;
            color: #94a3b8;
            text-align: center;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td>
                <div class="brand">Pinpoint Launchpad</div>
                <div class="brand-sub">PARAGON Investment Assessment</div>
                <div class="brand-sub">Lagos, Nigeria &middot; {{ $support_email }}</div>
            </td>
            <td style="text-align: right;">
                <div class="invoice-title">INVOICE</div>
                <div class="status-pill">Due on receipt</div>
            </td>
        </tr>
    </table>

    <div class="divider"></div>

    <table>
        <tr>
            <td style="width: 55%; vertical-align: top;">
                <div class="label">Billed To</div>
                <div class="value-strong">{{ $company }}</div>
                <div>{{ $applicant_name }}</div>
                <div>{{ $email }}</div>
                @if($country)
                    <div>{{ $country }}</div>
                @endif
            </td>
            <td style="width: 45%; vertical-align: top;">
                <table>
                    <tr>
                        <td class="label" style="padding: 3px 0;">Invoice Number</td>
                        <td style="text-align: right; font-weight: bold; padding: 3px 0;">{{ $invoice_number }}</td>
                    </tr>
                    <tr>
                        <td class="label" style="padding: 3px 0;">Issue Date</td>
                        <td style="text-align: right; padding: 3px 0;">{{ $issue_date }}</td>
                    </tr>
                    <tr>
                        <td class="label" style="padding: 3px 0;">Due Date</td>
                        <td style="text-align: right; padding: 3px 0;">{{ $due_date }}</td>
                    </tr>
                    <tr>
                        <td class="label" style="padding: 3px 0;">Reference</td>
                        <td style="text-align: right; padding: 3px 0;">{{ $invoice_number }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 65%;">Description</th>
                <th class="right" style="width: 12%;">Qty</th>
                <th class="right" style="width: 23%;">Amount ({{ $currency }})</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <strong>PARAGON Investment Assessment — {{ $stage_name }}</strong>
                    <div style="font-size: 11px; color: #64748b; margin-top: 4px;">
                        {{ $stage_description }}
                    </div>
                </td>
                <td class="right">1</td>
                <td class="right"><strong>{{ $formatted_amount }}</strong></td>
            </tr>
        </tbody>
    </table>

    <table class="totals-table">
        <tr>
            <td style="color: #64748b;">Subtotal</td>
            <td style="text-align: right;">{{ $formatted_amount }}</td>
        </tr>
        <tr class="grand">
            <td>Total Due</td>
            <td style="text-align: right;">{{ $formatted_amount }}</td>
        </tr>
    </table>

    <div class="payment-box">
        <div class="label" style="color: #2f4587; margin-bottom: 6px;">Payment Instructions</div>
        @if(!empty($bank_name))
            <p><strong>Bank:</strong> {{ $bank_name }}</p>
        @endif
        @if(!empty($account_name))
            <p><strong>Account Name:</strong> {{ $account_name }}</p>
        @endif
        @if(!empty($account_number))
            <p><strong>Account Number:</strong> {{ $account_number }}</p>
        @endif
        @if(!empty($routing_or_swift))
            <p><strong>Routing / SWIFT:</strong> {{ $routing_or_swift }}</p>
        @endif
        <p style="margin-top: 6px;">{{ $instructions }}</p>
    </div>

    <div class="footer">
        Pinpoint Launchpad Ltd &middot; Invoice {{ $invoice_number }} &middot; Thank you for choosing PARAGON.
    </div>
</body>
</html>
