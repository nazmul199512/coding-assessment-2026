<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * PDFGenerator - Generate PDF invoices
 *
 * Uses Dompdf library to convert HTML invoices to PDF
 */
class PDFGenerator {

    private $dompdf;

    public function __construct() {
        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);
        $this->dompdf = new Dompdf($options);
    }

    /**
     * Generate PDF from invoice
     *
     * @param Invoice $invoice
     * @param string|null $outputPath Optional file path to save PDF
     * @return string PDF content or file path if outputPath is provided
     */
    public function generatePDF($invoice, $outputPath = null) {
        $html = $this->generateHTML($invoice);

        $this->dompdf->loadHtml($html);
        $this->dompdf->setPaper('A4', 'portrait');
        $this->dompdf->render();

        if ($outputPath) {
            file_put_contents($outputPath, $this->dompdf->output());
            return $outputPath;
        }

        return $this->dompdf->output();
    }

    /**
     * Generate styled HTML version of invoice
     *
     * @param Invoice $invoice
     * @return string HTML content
     */
    private function generateHTML($invoice) {
        $items = $invoice->getItems();
        $subtotal = $invoice->getTotal();
        $tax = InvoiceCalculator::calculateTax($subtotal);
        $grandTotal = $subtotal + $tax;

        $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Invoice #' . $invoice->getId() . '</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 40px;
            color: #333;
        }
        .header {
            border-bottom: 2px solid #3498db;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .header h1 {
            color: #3498db;
            margin: 0;
        }
        .invoice-info {
            margin-bottom: 30px;
        }
        .invoice-info p {
            margin: 5px 0;
        }
        .label {
            font-weight: bold;
            color: #666;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        th {
            background-color: #3498db;
            color: white;
            padding: 12px;
            text-align: left;
        }
        td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
        }
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .totals {
            width: 300px;
            margin-left: auto;
        }
        .totals td {
            padding: 8px 12px;
        }
        .totals .label {
            text-align: right;
        }
        .totals .grand-total {
            font-size: 1.2em;
            font-weight: bold;
            background-color: #3498db;
            color: white;
        }
        .footer {
            margin-top: 50px;
            text-align: center;
            color: #999;
            font-size: 0.9em;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>INVOICE</h1>
    </div>

    <div class="invoice-info">
        <p><span class="label">Invoice #:</span> ' . $invoice->getId() . '</p>
        <p><span class="label">Customer:</span> ' . htmlspecialchars($invoice->getCustomer()) . '</p>
        <p><span class="label">Date:</span> ' . date('F j, Y') . '</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>Item</th>
                <th>Price</th>
                <th>Quantity</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>';

        foreach ($items as $item) {
            $qty = isset($item['qty']) ? $item['qty'] : $item['quantity'];
            $lineTotal = $item['price'] * $qty;

            $html .= '
            <tr>
                <td>' . htmlspecialchars($item['name']) . '</td>
                <td>$' . number_format($item['price'], 2) . '</td>
                <td>' . $qty . '</td>
                <td>$' . number_format($lineTotal, 2) . '</td>
            </tr>';
        }

        $html .= '
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <td class="label">Subtotal:</td>
            <td>$' . number_format($subtotal, 2) . '</td>
        </tr>
        <tr>
            <td class="label">Tax:</td>
            <td>$' . number_format($tax, 2) . '</td>
        </tr>
        <tr class="grand-total">
            <td class="label">Grand Total:</td>
            <td>$' . number_format($grandTotal, 2) . '</td>
        </tr>
    </table>

    <div class="footer">
        <p>Thank you for your business!</p>
    </div>
</body>
</html>';

        return $html;
    }

    /**
     * Export invoice as HTML file
     *
     * @param Invoice $invoice
     * @return string HTML file path
     */
    public function exportHTML($invoice) {
        $html = $this->generateHTML($invoice);
        $filename = 'invoice_' . $invoice->getId() . '.html';
        file_put_contents($filename, $html);
        return $filename;
    }
}
