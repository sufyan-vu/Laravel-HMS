<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Asset Barcode - {{ $asset->barcode }}</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f3f4f6;
            margin: 0;
            padding: 25px;
            color: #111827;
        }

        .label {
            width: 100mm;
            min-height: 55mm;
            padding: 6mm;
            margin: 30px auto;
            background: white;
            border: 1px solid #d1d5db;
        }

        .hospital-name {
            font-size: 12px;
            font-weight: bold;
            text-align: center;
            margin-bottom: 5px;
            text-transform: uppercase;
        }

        .item-name {
            text-align: center;
            font-size: 15px;
            font-weight: bold;
            margin: 5px 0;
        }

        .barcode {
            text-align: center;
            margin: 8px 0 3px;
        }

        .barcode img {
            width: 90%;
            height: 22mm;
            object-fit: contain;
        }

        .barcode-number {
            text-align: center;
            font-family: monospace;
            font-size: 14px;
            font-weight: bold;
            letter-spacing: 1px;
        }

        .details {
            margin-top: 7px;
            padding-top: 5px;
            border-top: 1px solid #999;
            font-size: 10px;
        }

        .details div {
            margin: 3px 0;
        }

        .print-actions {
            text-align: center;
        }

        button {
            padding: 10px 22px;
            cursor: pointer;
        }

        @media print {
            @page {
                size: 100mm 55mm;
                margin: 0;
            }

            body {
                background: white;
                padding: 0;
                margin: 0;
            }

            .label {
                width: 100mm;
                min-height: 55mm;
                margin: 0;
                border: none;
            }

            .print-actions {
                display: none;
            }
        }
    </style>
</head>

<body>

    <div class="label">

        <div class="hospital-name">
            Hospital Operations System
        </div>

        <div class="item-name">
            {{ $asset->inventoryItem->name }}
        </div>

        <div class="barcode">
            <img
                src="{{ route('inventory.assets.barcode.image', $asset) }}"
                alt="Asset Barcode">
        </div>

        <div class="barcode-number">
            {{ $asset->barcode }}
        </div>

        <div class="details">

            @if($asset->serial_number)
                <div>
                    <strong>Serial No:</strong>
                    {{ $asset->serial_number }}
                </div>
            @endif

            <div>
                <strong>Location:</strong>
                {{ $asset->location?->name ?? 'Not assigned' }}
            </div>

            <div>
                <strong>Department:</strong>
                {{ $asset->department?->name ?? 'Not assigned' }}
            </div>

        </div>

    </div>

    <div class="print-actions">
        <button onclick="window.print()">Print Barcode Label</button>
    </div>

</body>
</html>
