<?php

/**
 * InvoiceCalculator - Helper class for invoice calculations
 *
 * Static utility methods for business logic
 * Client keeps changing their mind on requirements...
 */
class InvoiceCalculator {

    private static $taxRates = null;
    private static $taxRatesFile = __DIR__ . '/../data/tax_rates.json';

    /**
     * Load tax rates from JSON file
     */
    private static function loadTaxRates() {
        if (self::$taxRates === null) {
            if (file_exists(self::$taxRatesFile)) {
                $contents = file_get_contents(self::$taxRatesFile);
                self::$taxRates = json_decode($contents, true);
            }
            if (!is_array(self::$taxRates)) {
                self::$taxRates = [];
            }
        }
        return self::$taxRates;
    }

    /**
     * Calculate tax for an invoice
     *
     * @param float $subtotal The subtotal before tax
     * @param string $region Region code (e.g., "US-CA", "CA-ON")
     * @return float Tax amount
     */
    public static function calculateTax($subtotal, $region = 'US-CA') {
        $taxRates = self::loadTaxRates();

        // Parse region code (e.g., "US-CA" -> country="US", state="CA")
        $parts = explode('-', $region);
        $country = $parts[0] ?? '';
        $state = $parts[1] ?? 'default';

        // Look up tax rate
        $taxRate = 0.10; // fallback default

        if (isset($taxRates[$country])) {
            if (isset($taxRates[$country][$state])) {
                $taxRate = $taxRates[$country][$state];
            } elseif (isset($taxRates[$country]['default'])) {
                $taxRate = $taxRates[$country]['default'];
            }
        }

        return $subtotal * $taxRate;
    }

    /**
     * Apply business rules to an invoice
     *
     * Rules from client (received via email last Thursday):
     * 1. Orders over $1000 get automatic 5% discount
     * 2. BUT discount should NOT apply to items marked as "sale" items
     * 3. How do we even track which items are on sale??
     * 4. Does the $1000 include tax or not?? (Waiting for response)
     *
     * Client keeps changing their mind on this feature
     * Started implementation 3 times, gave up
     *
     * @param Invoice $invoice
     * @return Invoice Modified invoice
     */
    public static function applyBusinessRules($invoice) {
        // Need to figure out requirements first

        // Pseudo-code for what they MIGHT want:
        // if (invoice total > 1000 && !has_sale_items) {
        //     apply 5% discount
        // }

        // Problems:
        // 1. How to identify sale items? Add a flag to item array?
        // 2. Does discount apply before or after tax?
        // 3. Can discounts stack with other discounts?
        // 4. What if they return items - does discount get recalculated?

        // For now, just return the invoice unchanged
        // Need meeting with client to clarify

        return $invoice;
    }

    /**
     * Calculate line item total
     * This one actually works correctly!
     *
     * @param array $item Item with price and quantity/qty
     * @return float Line item total
     */
    public static function calculateLineItem($item) {
        $price = $item['price'];

        // Handle both 'quantity' and 'qty' naming
        // (Someone was inconsistent with naming)
        $quantity = isset($item['quantity']) ? $item['quantity'] : $item['qty'];

        return $price * $quantity;
    }

    /**
     * Format currency for display
     * Quick helper I added
     *
     * @param float $amount
     * @return string Formatted currency
     */
    public static function formatCurrency($amount) {
        return '$' . number_format($amount, 2);
    }

    /**
     * Validate invoice data
     *
     * @param Invoice $invoice
     * @return array Array of error messages (empty if valid)
     */
    public static function validateInvoice($invoice) {
        $errors = [];

        // Check customer name
        if (empty($invoice->getCustomer())) {
            $errors[] = "Customer name is required";
        }

        // Check items
        $items = $invoice->getItems();
        if (empty($items)) {
            $errors[] = "Invoice must have at least one item";
        }

        foreach ($items as $index => $item) {
            $itemNum = $index + 1;
            if (empty($item['name'])) {
                $errors[] = "Item $itemNum: name is required";
            }
            if (!isset($item['price']) || $item['price'] < 0) {
                $errors[] = "Item $itemNum: price must be non-negative";
            }
            $qty = isset($item['qty']) ? $item['qty'] : (isset($item['quantity']) ? $item['quantity'] : 0);
            if ($qty < 1) {
                $errors[] = "Item $itemNum: quantity must be at least 1";
            }
        }

        return $errors;
    }
}
