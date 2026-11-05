<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Warranty Claim Slip: {{ $claim->claim_no }}</title>
  <link href="{{ asset('tabler/css/tabler.min.css') }}" rel="stylesheet">
  <style>
    body {
      background-color: #f5f7fb;
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
      color: #000;
      margin: 0;
      padding: 15px;
    }

    .slip-container {
      width: 80mm;
      max-width: 80mm;
      margin: 0 auto;
      background: #fff;
      padding: 12px 10px;
      box-shadow: 0 0 10px rgba(0,0,0,0.1);
      box-sizing: border-box;
      font-size: 11px;
      line-height: 1.35;
    }

    .store-header {
      text-align: center;
      margin-bottom: 6px;
    }

    .store-title {
      font-size: 15px;
      font-weight: 900;
      letter-spacing: 0.5px;
      margin-bottom: 2px;
    }

    .store-sub {
      font-size: 10px;
      color: #333;
    }

    .dashed-line {
      border-top: 1px dashed #333;
      margin: 6px 0;
    }

    .token-box {
      border: 1px solid #000;
      text-align: center;
      padding: 4px;
      font-weight: bold;
      font-size: 13px;
      margin: 4px 0;
    }

    .meta-table {
      width: 100%;
      border-collapse: collapse;
      font-size: 10.5px;
    }

    .meta-table td {
      padding: 1.5px 0;
      vertical-align: top;
    }

    .barcode-area {
      text-align: center;
      margin: 6px 0;
    }

    .barcode-area svg {
      max-width: 180px;
      height: 38px;
    }

    .terms-box {
      font-size: 8.5px;
      color: #444;
      line-height: 1.25;
      margin-top: 5px;
    }

    @media print {
      body {
        background: transparent;
        padding: 0;
        margin: 0;
      }
      .no-print {
        display: none !important;
      }
      .slip-container {
        box-shadow: none;
        padding: 4px;
        width: 100%;
        max-width: 100%;
      }
      @page {
        size: 80mm auto;
        margin: 0;
      }
    }
  </style>
</head>
<body>

  <!-- Screen Actions Bar -->
  <div class="text-center mb-3 no-print">
    <button class="btn btn-primary btn-sm px-4 fw-bold" onclick="window.print()">
      Print Claim Slip (80mm Thermal)
    </button>
    <button class="btn btn-secondary btn-sm" onclick="window.close()">
      Close Window
    </button>
  </div>

  <div class="slip-container">

    <!-- Store Header -->
    <div class="store-header">
      <div class="store-title">{{ \App\Models\Setting::get('company_name', 'REZA POS & SUPER STORE') }}</div>
      <div class="store-sub">{{ \App\Models\Setting::get('company_address', 'Dhanmondi, Dhaka - 1209, Bangladesh') }}</div>
      <div class="store-sub">Phone: {{ \App\Models\Setting::get('company_phone', '+880 1700-000000') }}</div>
    </div>

    <div class="token-box">
      WARRANTY INTAKE SLIP (CUSTOMER COPY)
    </div>

    <!-- Barcode -->
    <div class="barcode-area">
      {!! $barcodeSvg !!}
      <div style="font-size: 11px; font-weight: bold; letter-spacing: 1px;">{{ $claim->claim_no }}</div>
    </div>

    <table class="meta-table">
      <tr>
        <td style="width: 35%; font-weight: bold;">Date:</td>
        <td style="width: 65%; text-align: right;">{{ $claim->created_at->format('d/m/Y h:i A') }}</td>
      </tr>
      <tr>
        <td style="font-weight: bold;">Customer:</td>
        <td style="text-align: right; font-weight: bold;">{{ $claim->customer_name }}</td>
      </tr>
      <tr>
        <td style="font-weight: bold;">Mobile:</td>
        <td style="text-align: right;">{{ $claim->customer_phone }}</td>
      </tr>
      <tr>
        <td style="font-weight: bold;">Received By:</td>
        <td style="text-align: right;">{{ $claim->receiver?->name ?? 'Front Desk' }}</td>
      </tr>
    </table>

    <div class="dashed-line"></div>

    <!-- Hardware Item Info -->
    <table class="meta-table">
      <tr>
        <td colspan="2" style="font-weight: bold; font-size: 11px;">{{ $claim->product->name }}</td>
      </tr>
      <tr>
        <td style="width: 35%; font-weight: bold;">Serial No:</td>
        <td style="width: 65%; text-align: right; font-weight: bold;">{{ $claim->serial_number }}</td>
      </tr>
      @if($claim->physical_condition)
      <tr>
        <td style="font-weight: bold;">Condition:</td>
        <td style="text-align: right;">{{ $claim->physical_condition }}</td>
      </tr>
      @endif
      @if($claim->accessories_included)
      <tr>
        <td style="font-weight: bold;">Accessories:</td>
        <td style="text-align: right;">{{ $claim->accessories_included }}</td>
      </tr>
      @endif
      <tr>
        <td style="font-weight: bold; vertical-align: top;">Defect:</td>
        <td style="text-align: right;">{{ $claim->problem_description }}</td>
      </tr>
    </table>

    <div class="dashed-line"></div>

    <!-- Terms & Conditions -->
    <div class="terms-box">
      <strong>Terms & Instructions:</strong><br>
      1. This claim slip must be presented during device collection.<br>
      2. Standard service turnaround: 7 to 15 working days (subject to distributor parts availability).<br>
      3. Physical damage, burnt PCB, track break, liquid damage voids warranty.<br>
      4. Store is not responsible for any software or internal data loss.<br>
      5. Device not claimed within 30 days of resolution notification may incur holding fee.
    </div>

    <div class="dashed-line"></div>

    <div style="display: flex; justify-content: space-between; margin-top: 25px; padding: 0 5px; font-size: 9.5px;">
      <div style="border-top: 1px solid #444; width: 42%; text-align: center; padding-top: 2px;">
        Customer Sign
      </div>
      <div style="border-top: 1px solid #444; width: 42%; text-align: center; padding-top: 2px;">
        Received By
      </div>
    </div>

    <!-- Shop Cut Line -->
    <div style="border-top: 1px dashed #000; margin: 18px 0 10px 0; text-align: center; position: relative;">
      <span style="background: #fff; padding: 0 4px; font-size: 9px; position: relative; top: -7px;">✂ CUT HERE (SHOP COPY) ✂</span>
    </div>

    <!-- Shop Copy Section -->
    <div style="font-weight: bold; font-size: 11px; text-align: center; margin-bottom: 4px;">
      SERVICE CENTER / SHOP COPY — {{ $claim->claim_no }}
    </div>
    <table class="meta-table">
      <tr>
        <td style="width: 35%;">Item & SN:</td>
        <td style="width: 65%; text-align: right; font-weight: bold;">{{ $claim->product->name }} (SN: {{ $claim->serial_number }})</td>
      </tr>
      <tr>
        <td>Customer:</td>
        <td style="text-align: right;">{{ $claim->customer_name }} ({{ $claim->customer_phone }})</td>
      </tr>
      <tr>
        <td>Defect:</td>
        <td style="text-align: right;">{{ $claim->problem_description }}</td>
      </tr>
      <tr>
        <td>Intake Date:</td>
        <td style="text-align: right;">{{ $claim->created_at->format('d/m/Y') }}</td>
      </tr>
    </table>

  </div>

</body>
</html>

